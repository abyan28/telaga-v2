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
     * Permintaan yang melewati batas tetap mendapat pesan yang sama di layar,
     * tetapi emailnya tidak dikirim.
     */
    public function coba(string $email, ?string $ip): bool
    {
        $kunciEmail = 'formulir-email:'.sha1(mb_strtolower(trim($email)));
        $kunciIp = 'formulir-email-ip:'.sha1((string) $ip);

        if (RateLimiter::tooManyAttempts($kunciEmail, self::PER_EMAIL) || RateLimiter::tooManyAttempts($kunciIp, self::PER_IP)) {
            return false;
        }

        RateLimiter::hit($kunciEmail, 3600);
        RateLimiter::hit($kunciIp, 3600);

        return true;
    }
}
