<?php

namespace App\Support\Absensi;

use App\Models\Absensi\PerangkatAbsen;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Permintaan mendaftarkan kartu lewat HP absensi dan denyut perangkat (alur 10, Mendaftarkan kartu). Semuanya disimpan
 * di cache dengan masa berlaku pendek, tanpa tabel dan tanpa layanan WebSocket: laptop dan HP absensi memeriksanya
 * berkala. Satu perangkat hanya melayani satu permintaan, dan permintaan baru menggantikan yang lama.
 *
 * @phpstan-type Permintaan array{token: string, pegawai_id: int, pemohon_id: int, sampai: int}
 */
class PendaftaranKartu
{
    /** Lama permintaan berlaku, dalam detik. */
    public const LAMA_PERMINTAAN = 90;

    /** Lama hasil permintaan masih dapat dibaca laptop, dalam detik. */
    public const LAMA_HASIL = 120;

    /** Perangkat dianggap siap bila denyut terakhirnya tidak lebih lama dari ini, dalam detik. */
    public const LAMA_DENYUT = 120;

    /**
     * Membuat permintaan untuk satu perangkat dan mengembalikan tokennya. Permintaan lama perangkat itu dihapus.
     */
    public function minta(PerangkatAbsen $perangkat, int $pegawaiId, int $pemohonId): string
    {
        $this->hapus($perangkat);

        $token = (string) Str::uuid();
        $permintaan = ['token' => $token, 'pegawai_id' => $pegawaiId, 'pemohon_id' => $pemohonId, 'sampai' => now()->addSeconds(self::LAMA_PERMINTAAN)->getTimestamp()];

        Cache::put($this->kunci($perangkat), $permintaan, self::LAMA_PERMINTAAN);
        Cache::put("pendaftaran-kartu-token:{$token}", $perangkat->id, self::LAMA_PERMINTAAN);

        return $token;
    }

    /**
     * Permintaan yang masih berlaku untuk perangkat itu, atau null.
     *
     * @return Permintaan|null
     */
    public function aktifUntuk(PerangkatAbsen $perangkat): ?array
    {
        $permintaan = Cache::get($this->kunci($perangkat));

        return is_array($permintaan) && $permintaan['sampai'] > now()->getTimestamp() ? $permintaan : null;
    }

    /**
     * Menghapus permintaan perangkat, misalnya setelah selesai atau dibatalkan.
     */
    public function hapus(PerangkatAbsen $perangkat): void
    {
        $permintaan = Cache::get($this->kunci($perangkat));

        if (is_array($permintaan)) {
            Cache::forget("pendaftaran-kartu-token:{$permintaan['token']}");
        }

        Cache::forget($this->kunci($perangkat));
    }

    /**
     * Menyimpan hasil permintaan agar jendela di laptop dapat membacanya.
     *
     * @param  array{status: string, pesan: string, akhiran?: string}  $hasil
     */
    public function simpanHasil(string $token, array $hasil): void
    {
        Cache::put("pendaftaran-kartu-hasil:{$token}", $hasil, self::LAMA_HASIL);
    }

    /**
     * Keadaan permintaan menurut tokennya: `menunggu` (dengan sisa detik), `berhasil`, `gagal` (dengan pesan), atau
     * `habis` (tidak ada lagi, karena waktu habis atau dibatalkan).
     *
     * @return array{status: string, sisa?: int, pesan?: string, akhiran?: string}
     */
    public function status(string $token): array
    {
        $hasil = Cache::get("pendaftaran-kartu-hasil:{$token}");

        if (is_array($hasil)) {
            return $hasil;
        }

        $perangkatId = Cache::get("pendaftaran-kartu-token:{$token}");
        $permintaan = $perangkatId === null ? null : Cache::get("pendaftaran-kartu:{$perangkatId}");

        if (is_array($permintaan) && $permintaan['token'] === $token && $permintaan['sampai'] > now()->getTimestamp()) {
            return ['status' => 'menunggu', 'sisa' => $permintaan['sampai'] - now()->getTimestamp()];
        }

        return ['status' => 'habis'];
    }

    /**
     * Mencatat bahwa layar perangkat masih terbuka (denyut).
     */
    public function denyut(PerangkatAbsen $perangkat): void
    {
        Cache::put("perangkat-denyut:{$perangkat->id}", now()->getTimestamp(), self::LAMA_DENYUT);
    }

    /**
     * Apakah layar perangkat sedang terbuka, menurut denyut terakhirnya.
     */
    public function siap(PerangkatAbsen $perangkat): bool
    {
        return Cache::has("perangkat-denyut:{$perangkat->id}");
    }

    /**
     * Kunci cache permintaan milik satu perangkat.
     */
    private function kunci(PerangkatAbsen $perangkat): string
    {
        return "pendaftaran-kartu:{$perangkat->id}";
    }
}
