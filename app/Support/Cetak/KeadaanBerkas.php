<?php

namespace App\Support\Cetak;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Keadaan berkas yang dibuat di antrean (arsi 6; spec 7.5 dan 7.9): antre, sedang diproses beserta kemajuannya, siap
 * diunduh, atau gagal. Disimpan di cache selama 24 jam, berkasnya di disk privat. Setiap permintaan punya tanda
 * pengenal (`token`) agar pekerjaan lama yang terlambat selesai tidak menimpa permintaan yang lebih baru.
 *
 * @phpstan-type Keadaan array{status: string, token: string, pada: string, berkas: string|null, kerjakan: int, total: int, tambahan: array<string, mixed>}
 */
abstract class KeadaanBerkas
{
    /** Lama berkas disimpan. */
    public const JAM_SIMPAN = 24;

    /** Permintaan yang tidak ada kemajuannya selama ini dianggap macet dan boleh diminta ulang. */
    public const MENIT_MACET = 15;

    /**
     * Folder berkas di disk privat.
     */
    abstract public function folder(): string;

    /**
     * Keadaan saat ini, atau null jika belum pernah diminta, sudah kedaluwarsa, atau berkas siapnya sudah hilang.
     *
     * @return Keadaan|null
     */
    public function baca(string $kunci): ?array
    {
        $keadaan = Cache::get($this->kunciCache($kunci));

        if (! is_array($keadaan) || ($keadaan['status'] === 'siap' && ! Storage::disk('local')->exists((string) $keadaan['berkas']))) {
            return null;
        }

        return $keadaan;
    }

    /**
     * Apakah berkas sedang menunggu atau dibuat, dan belum dianggap macet.
     */
    public function berjalan(string $kunci): bool
    {
        $keadaan = $this->baca($kunci);

        return $keadaan !== null && in_array($keadaan['status'], ['antre', 'proses'], true)
            && CarbonImmutable::parse($keadaan['pada'])->addMinutes(self::MENIT_MACET)->isFuture();
    }

    /**
     * Mencatat permintaan baru. Berkas lama dengan kunci yang sama dihapus karena akan diganti.
     *
     * @param  array<string, mixed>  $tambahan
     */
    public function mulai(string $kunci, string $token, int $total, array $tambahan = []): void
    {
        $lama = Cache::get($this->kunciCache($kunci))['berkas'] ?? null;

        if (is_string($lama)) {
            Storage::disk('local')->delete($lama);
        }

        $this->tulis($kunci, ['status' => 'antre', 'token' => $token, 'pada' => now()->toIso8601String(), 'berkas' => null, 'kerjakan' => 0, 'total' => $total, 'tambahan' => $tambahan]);
    }

    /**
     * Mencatat jumlah yang sudah dikerjakan. Mengembalikan false jika permintaannya sudah diganti yang baru.
     */
    public function maju(string $kunci, string $token, int $kerjakan): bool
    {
        return $this->ubah($kunci, $token, ['status' => 'proses', 'kerjakan' => $kerjakan]);
    }

    /**
     * Mencatat berkas yang sudah siap. Mengembalikan false tanpa menyimpan jika permintaannya sudah diganti yang baru.
     *
     * @param  array<string, mixed>  $tambahan
     */
    public function rampung(string $kunci, string $token, string $berkas, array $tambahan = []): bool
    {
        $keadaan = Cache::get($this->kunciCache($kunci));

        if (! is_array($keadaan) || $keadaan['token'] !== $token) {
            return false;
        }

        return $this->ubah($kunci, $token, ['status' => 'siap', 'berkas' => $berkas, 'kerjakan' => $keadaan['total'], 'tambahan' => [...$keadaan['tambahan'], ...$tambahan]]);
    }

    /**
     * Mencatat bahwa pembuatan berkas gagal.
     */
    public function batal(string $kunci, string $token): void
    {
        $this->ubah($kunci, $token, ['status' => 'gagal', 'berkas' => null]);
    }

    /**
     * Menghapus berkas (termasuk sisa berkas kerja) yang lebih tua dari masa simpan, lalu mengembalikan jumlahnya.
     */
    public function hapusKedaluwarsa(): int
    {
        $disk = Storage::disk('local');
        $batas = now()->subHours(self::JAM_SIMPAN)->getTimestamp();
        $lama = array_values(array_filter($disk->allFiles($this->folder()), fn (string $berkas): bool => $disk->lastModified($berkas) < $batas));

        $disk->delete($lama);

        return count($lama);
    }

    /**
     * Mengubah sebagian keadaan milik token itu dan memperbarui waktunya.
     *
     * @param  array<string, mixed>  $ubahan
     */
    private function ubah(string $kunci, string $token, array $ubahan): bool
    {
        $keadaan = Cache::get($this->kunciCache($kunci));

        if (! is_array($keadaan) || $keadaan['token'] !== $token) {
            return false;
        }

        $this->tulis($kunci, [...$keadaan, ...$ubahan, 'pada' => now()->toIso8601String()]);

        return true;
    }

    /**
     * Menyimpan keadaan selama masa simpan.
     *
     * @param  array<string, mixed>  $keadaan
     */
    private function tulis(string $kunci, array $keadaan): void
    {
        Cache::put($this->kunciCache($kunci), $keadaan, now()->addHours(self::JAM_SIMPAN));
    }

    /**
     * Kunci cache, dibedakan per folder.
     */
    private function kunciCache(string $kunci): string
    {
        return $this->folder().':'.$kunci;
    }
}
