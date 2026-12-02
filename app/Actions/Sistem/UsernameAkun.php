<?php

namespace App\Actions\Sistem;

use App\Models\Sistem\Akun;
use Illuminate\Support\Str;

/**
 * Membuat saran username dari email dan memeriksa ketersediaan username (alur 3).
 * Dipakai saat akun dibuat, di formulir aktivasi, dan di profil.
 */
class UsernameAkun
{
    public const TERSEDIA = 'tersedia';

    public const DIPAKAI = 'dipakai';

    /** Username yang diketik sama dengan username akun itu sendiri. */
    public const MILIK_SENDIRI = 'milik_sendiri';

    public const TIDAK_VALID = 'tidak_valid';

    /**
     * Membuat username dari bagian depan email: huruf kecil, karakter di luar huruf, angka,
     * titik, garis bawah, dan tanda minus dibuang, dan kurang dari 3 karakter diisi angka 0.
     * Jika sudah dipakai akun lain, ditambah angka 2, 3, dan seterusnya.
     */
    public function saran(string $email, ?int $kecualiAkunId = null): string
    {
        $depan = Str::before(mb_strtolower(trim($email)), '@');
        $dasar = Str::substr((string) preg_replace('/[^a-z0-9._-]/', '', $depan), 0, 45);
        $dasar = str_pad($dasar === '' ? 'akun' : $dasar, 3, '0');

        $kandidat = $dasar;
        $urutan = 1;

        while ($this->dipakai($kandidat, $kecualiAkunId)) {
            $kandidat = $dasar.++$urutan;
        }

        return $kandidat;
    }

    /**
     * Menilai username yang sedang diketik: Tidak valid, Dipakai akun lain, Milik sendiri, atau Tersedia.
     * Pemeriksaan tidak membedakan huruf besar dan kecil.
     */
    public function status(?string $username, ?Akun $pemilik = null): string
    {
        $username = mb_strtolower(trim((string) $username));

        if (! preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            return self::TIDAK_VALID;
        }

        if ($pemilik !== null && mb_strtolower((string) $pemilik->username) === $username) {
            return self::MILIK_SENDIRI;
        }

        return $this->dipakai($username, $pemilik?->id) ? self::DIPAKAI : self::TERSEDIA;
    }

    /**
     * Kalimat untuk setiap status, ditampilkan di bawah isian username.
     */
    public static function pesan(string $status): string
    {
        return match ($status) {
            self::TERSEDIA => 'Username tersedia.',
            self::DIPAKAI => 'Username sudah dipakai akun lain.',
            self::MILIK_SENDIRI => 'Ini username Anda saat ini.',
            default => 'Pakai 3–50 karakter: huruf, angka, titik, garis bawah, atau tanda minus.',
        };
    }

    /**
     * Apakah username sudah dipakai akun lain (collation database tidak membedakan huruf besar dan kecil).
     */
    private function dipakai(string $username, ?int $kecualiAkunId): bool
    {
        return Akun::query()
            ->where('username', $username)
            ->when($kecualiAkunId, fn ($query) => $query->whereKeyNot($kecualiAkunId))
            ->exists();
    }
}
