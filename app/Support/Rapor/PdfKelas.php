<?php

namespace App\Support\Rapor;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Keadaan PDF rapor satu kelas pada satu semester (arsi 6, PDF rapor; spec 7.5): sedang antre, siap diunduh, atau
 * gagal. Keadaannya disimpan di cache selama 24 jam, berkasnya di disk privat dengan nama acak. Setiap permintaan punya
 * tanda pengenal (`token`) agar pekerjaan lama yang terlambat selesai tidak menimpa permintaan yang lebih baru.
 *
 * @phpstan-type Keadaan array{status: 'antre'|'siap'|'gagal', token: string, pada: string, berkas: string|null, jumlah: int, pratinjau: int}
 */
class PdfKelas
{
    /** Folder berkas di disk privat. */
    public const FOLDER = 'rapor-kelas';

    /** Lama berkas disimpan. */
    public const JAM_SIMPAN = 24;

    /** Permintaan yang masih antre lebih lama dari ini dianggap macet dan boleh diminta ulang. */
    public const MENIT_MACET = 15;

    /**
     * Keadaan saat ini, atau null jika belum pernah diminta, sudah kedaluwarsa, atau berkas siapnya sudah hilang.
     *
     * @return Keadaan|null
     */
    public function keadaan(int $kelasId, int $semesterId): ?array
    {
        $keadaan = Cache::get($this->kunci($kelasId, $semesterId));

        if (! is_array($keadaan)) {
            return null;
        }

        if ($keadaan['status'] === 'siap' && ! Storage::disk('local')->exists((string) $keadaan['berkas'])) {
            return null;
        }

        return $keadaan;
    }

    /**
     * Apakah PDF sedang dibuat dan belum dianggap macet.
     */
    public function sedangDibuat(int $kelasId, int $semesterId): bool
    {
        $keadaan = $this->keadaan($kelasId, $semesterId);

        return $keadaan !== null && $keadaan['status'] === 'antre'
            && CarbonImmutable::parse($keadaan['pada'])->addMinutes(self::MENIT_MACET)->isFuture();
    }

    /**
     * Mencatat permintaan baru. Berkas lama kelas itu dihapus karena akan diganti.
     */
    public function antre(int $kelasId, int $semesterId, string $token): void
    {
        $this->hapusBerkas($kelasId, $semesterId);
        $this->simpan($kelasId, $semesterId, ['status' => 'antre', 'token' => $token, 'pada' => now()->toIso8601String(), 'berkas' => null, 'jumlah' => 0, 'pratinjau' => 0]);
    }

    /**
     * Mencatat berkas yang sudah siap. Mengembalikan false tanpa menyimpan jika permintaannya sudah diganti yang baru.
     */
    public function selesai(int $kelasId, int $semesterId, string $token, string $berkas, int $jumlah, int $pratinjau): bool
    {
        if (! $this->milik($kelasId, $semesterId, $token)) {
            return false;
        }

        $this->simpan($kelasId, $semesterId, ['status' => 'siap', 'token' => $token, 'pada' => now()->toIso8601String(), 'berkas' => $berkas, 'jumlah' => $jumlah, 'pratinjau' => $pratinjau]);

        return true;
    }

    /**
     * Mencatat bahwa pembuatan PDF gagal.
     */
    public function gagal(int $kelasId, int $semesterId, string $token): void
    {
        if ($this->milik($kelasId, $semesterId, $token)) {
            $this->simpan($kelasId, $semesterId, ['status' => 'gagal', 'token' => $token, 'pada' => now()->toIso8601String(), 'berkas' => null, 'jumlah' => 0, 'pratinjau' => 0]);
        }
    }

    /**
     * Menghapus berkas yang lebih tua dari masa simpan, lalu mengembalikan jumlahnya.
     */
    public function hapusKedaluwarsa(): int
    {
        $disk = Storage::disk('local');
        $batas = now()->subHours(self::JAM_SIMPAN)->getTimestamp();
        $lama = array_values(array_filter($disk->files(self::FOLDER), fn (string $berkas): bool => $disk->lastModified($berkas) < $batas));

        $disk->delete($lama);

        return count($lama);
    }

    /**
     * Apakah permintaan dengan token itu masih yang terbaru.
     */
    private function milik(int $kelasId, int $semesterId, string $token): bool
    {
        $keadaan = Cache::get($this->kunci($kelasId, $semesterId));

        return is_array($keadaan) && $keadaan['token'] === $token;
    }

    /**
     * Menghapus berkas lama kelas itu dari disk, jika ada.
     */
    private function hapusBerkas(int $kelasId, int $semesterId): void
    {
        $berkas = Cache::get($this->kunci($kelasId, $semesterId))['berkas'] ?? null;

        if (is_string($berkas)) {
            Storage::disk('local')->delete($berkas);
        }
    }

    /**
     * Menyimpan keadaan selama masa simpan.
     *
     * @param  Keadaan  $keadaan
     */
    private function simpan(int $kelasId, int $semesterId, array $keadaan): void
    {
        Cache::put($this->kunci($kelasId, $semesterId), $keadaan, now()->addHours(self::JAM_SIMPAN));
    }

    /**
     * Kunci cache satu kelas dan semester.
     */
    private function kunci(int $kelasId, int $semesterId): string
    {
        return "rapor-kelas:{$kelasId}:{$semesterId}";
    }
}
