<?php

namespace App\Actions\Sistem;

use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Login dengan email atau username (alur 3) beserta batas percobaannya (arsi 4).
 * Event Login dan Failed bawaan Laravel tetap terpicu, untuk dicatat log aktivitas.
 */
class MasukAkun
{
    /** Pesan untuk semua kegagalan yang tidak boleh membocorkan keberadaan akun. */
    public const GAGAL = 'Email/username atau kata sandi salah.';

    /** Pesan untuk akun yang dinonaktifkan sekolah. Hanya tampil jika kata sandinya benar. */
    public const NONAKTIF_MANUAL = 'Akun Anda dinonaktifkan. Hubungi sekolah untuk mengaktifkannya kembali.';

    /**
     * Pesan untuk akun yang belum diaktifkan. Berbeda dengan akun nonaktif, tampil tanpa memeriksa kata sandi,
     * karena akun ini belum punya kata sandi (keputusan pemilik projek, 2026-12-15).
     */
    public const BELUM_AKTIF = 'Akun Anda belum diaktifkan. Buka tautan aktivasi di email Anda, atau pakai Lupa Kata Sandi untuk meminta tautan baru.';

    /** Login gagal paling banyak untuk satu akun dari satu IP dalam satu menit. */
    public const BATAS_PER_IP = 10;

    /** Login gagal paling banyak untuk satu akun dari IP mana pun dalam 15 menit. */
    public const BATAS_PER_AKUN = 20;

    /**
     * Akun nonaktif otomatis yang kata sandinya benar. Diisi saat login ditolak karena
     * status itu, agar halaman login dapat menawarkan tautan aktivasi ulang.
     */
    public ?Akun $perluAktivasiUlang = null;

    /**
     * Memeriksa isian dan memasukkan akun ke sesi. Melempar ValidationException
     * (kunci 'identitas') jika gagal, terkena batas, atau akun tidak aktif.
     * Mengembalikan false tanpa pesan galat jika akun nonaktif otomatis, lihat $perluAktivasiUlang.
     */
    public function handle(string $identitas, string $kataSandi, bool $ingat, ?string $ip): bool
    {
        $identitas = mb_strtolower(trim($identitas));
        $kunciIp = 'login:'.sha1($identitas).':'.sha1((string) $ip);
        $kunciAkun = 'login:'.sha1($identitas);

        // Jika kedua batas terlampaui, yang disebut adalah tunggu terlama, agar pengguna tidak
        // mencoba lagi setelah batas per IP habis lalu tertolak oleh batas per akun.
        $detik = 0;

        foreach ([[$kunciIp, self::BATAS_PER_IP], [$kunciAkun, self::BATAS_PER_AKUN]] as [$kunci, $batas]) {
            if (RateLimiter::tooManyAttempts($kunci, $batas)) {
                $detik = max($detik, RateLimiter::availableIn($kunci), 1);
            }
        }

        if ($detik > 0) {
            throw ValidationException::withMessages([
                'identitas' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.self::lamaTunggu($detik).'.',
            ]);
        }

        $kolom = str_contains($identitas, '@') ? 'email' : 'username';
        $alasanDitolak = null;

        // Akun belum aktif tidak punya kata sandi, jadi pesannya tidak dapat menunggu kata sandi yang benar.
        // Percobaan tetap dihitung agar daftar akun tidak dapat disisir.
        if (Akun::query()->where($kolom, $identitas)->where('status', Akun::STATUS_BELUM_AKTIF)->exists()) {
            RateLimiter::hit($kunciIp, 60);
            RateLimiter::hit($kunciAkun, 15 * 60);

            throw ValidationException::withMessages(['identitas' => self::BELUM_AKTIF]);
        }

        $berhasil = Auth::guard('web')->attemptWhen(
            [$kolom => $identitas, 'password' => $kataSandi],
            function (Akun $akun) use (&$alasanDitolak) {
                if ($akun->status !== Akun::STATUS_AKTIF) {
                    $alasanDitolak = $akun;

                    return false;
                }

                Auth::guard('web')->setRememberDuration($akun->lamaIngatSaya());

                return true;
            },
            $ingat,
        );

        if ($berhasil) {
            RateLimiter::clear($kunciIp);
            RateLimiter::clear($kunciAkun);

            /** @var Akun $akun */
            $akun = Auth::guard('web')->user();
            $akun->forceFill(['terakhir_login_pada' => now()])->saveQuietly();

            return true;
        }

        if ($alasanDitolak instanceof Akun && $alasanDitolak->nonaktifOtomatis()) {
            $this->perluAktivasiUlang = $alasanDitolak;

            return false;
        }

        if ($alasanDitolak instanceof Akun && $alasanDitolak->status === Akun::STATUS_NONAKTIF) {
            throw ValidationException::withMessages(['identitas' => self::NONAKTIF_MANUAL]);
        }

        RateLimiter::hit($kunciIp, 60);
        RateLimiter::hit($kunciAkun, 15 * 60);

        throw ValidationException::withMessages(['identitas' => self::GAGAL]);
    }

    /**
     * Mengubah detik menjadi kalimat seperti "45 detik" atau "12 menit".
     */
    public static function lamaTunggu(int $detik): string
    {
        return $detik < 60 ? max($detik, 1).' detik' : (int) ceil($detik / 60).' menit';
    }
}
