<?php

namespace App\Actions\Sistem;

use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Memeriksa kata sandi saat ini sebelum Ganti Kata Sandi, Ganti Email, dan Keluar dari Perangkat Lain, dengan batas
 * percobaan per akun yang dipakai bersama ketiganya (arsi 4, Batas percobaan; spec 10.1). Hanya kata sandi salah yang
 * dihitung. Akun tidak dikunci; selama batas berlaku, kata sandi yang benar pun ditolak sampai waktunya habis.
 */
class PeriksaKataSandiSaatIni
{
    /** Kata sandi salah paling banyak per akun dalam rentang waktu di bawah. */
    public const BATAS = 10;

    /** Rentang hitungan batas, dalam detik (15 menit). */
    public const RENTANG_DETIK = 15 * 60;

    /**
     * Pesan galat untuk isian kata sandi, atau null jika kata sandinya benar dan batas belum terlampaui.
     */
    public function periksa(Akun $akun, string $kataSandi, string $pesanSalah): ?string
    {
        $kunci = 'kata-sandi-saat-ini:'.$akun->id;

        if (RateLimiter::tooManyAttempts($kunci, self::BATAS)) {
            return 'Terlalu banyak percobaan kata sandi. Coba lagi dalam '.MasukAkun::lamaTunggu(RateLimiter::availableIn($kunci)).'.';
        }

        if (! Hash::check($kataSandi, (string) $akun->password)) {
            RateLimiter::hit($kunci, self::RENTANG_DETIK);

            return $pesanSalah;
        }

        RateLimiter::clear($kunci);

        return null;
    }
}
