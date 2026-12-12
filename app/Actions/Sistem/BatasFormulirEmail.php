<?php

namespace App\Actions\Sistem;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Batas formulir publik yang mengirim email (arsi 4, Batas percobaan): lupa kata sandi,
 * permintaan aktivasi ulang, dan pendaftaran akun PPDB (Task 4.2).
 * Tujuannya menjaga kuota email harian, bukan memberi tahu penyerang.
 */
class BatasFormulirEmail
{
    /** Permintaan paling banyak per alamat email dalam satu jam. */
    public const PER_EMAIL = 5;

    /** Permintaan paling banyak per alamat IP dalam satu jam. */
    public const PER_IP = 20;

    /**
     * Mencatat satu permintaan dan mengembalikan true jika masih di bawah batas.
     * Permintaan yang melewati batas tidak boleh mengirim email.
     */
    public function coba(string $email, ?string $ip): bool
    {
        [$kunciEmail, $kunciIp] = $this->kunci($email, $ip);

        if (RateLimiter::tooManyAttempts($kunciEmail, self::PER_EMAIL) || RateLimiter::tooManyAttempts($kunciIp, self::PER_IP)) {
            return false;
        }

        RateLimiter::hit($kunciEmail, 3600);
        RateLimiter::hit($kunciIp, 3600);

        return true;
    }

    /**
     * Pesan di layar untuk permintaan yang melewati batas, dengan sisa waktu tunggunya dalam menit.
     */
    public function pesanTerlampaui(string $email, ?string $ip): string
    {
        [$kunciEmail, $kunciIp] = $this->kunci($email, $ip);
        $detik = max(
            RateLimiter::tooManyAttempts($kunciEmail, self::PER_EMAIL) ? RateLimiter::availableIn($kunciEmail) : 0,
            RateLimiter::tooManyAttempts($kunciIp, self::PER_IP) ? RateLimiter::availableIn($kunciIp) : 0,
        );

        return 'Terlalu banyak permintaan. Coba lagi dalam '.max(1, (int) ceil($detik / 60)).' menit.';
    }

    /**
     * Kunci penghitung per email dan per IP.
     *
     * @return array{string, string}
     */
    private function kunci(string $email, ?string $ip): array
    {
        return ['formulir-email:'.sha1(mb_strtolower(trim($email))), 'formulir-email-ip:'.sha1((string) $ip)];
    }
}
