<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Memeriksa jawaban Cloudflare Turnstile pada formulir publik yang mengirim email,
 * agar bot tidak menghabiskan kuota email (arsi 4, Batas percobaan).
 * Jika kunci rahasia belum dipasang, formulir ditolak (gagal tertutup).
 */
class Turnstile implements ValidationRule
{
    /** Pesan yang tampil jika pemeriksaan gagal. */
    public const PESAN = 'Pemeriksaan keamanan gagal. Muat ulang halaman, lalu coba lagi.';

    /**
     * Alamat IP pengirim ikut dikirim ke Cloudflare sebagai bahan pemeriksaan tambahan.
     */
    public function __construct(private ?string $ip = null) {}

    /**
     * Menanyakan token ke Cloudflare. Gangguan jaringan dianggap gagal.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $rahasia = config('services.turnstile.secret_key');

        if (blank($rahasia) || blank($value) || ! is_string($value)) {
            $fail(self::PESAN);

            return;
        }

        try {
            $jawaban = Http::asForm()->timeout(10)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $rahasia,
                'response' => $value,
                'remoteip' => $this->ip,
            ]);
        } catch (ConnectionException) {
            $fail(self::PESAN);

            return;
        }

        if ($jawaban->json('success') !== true) {
            $fail(self::PESAN);
        }
    }
}
