<?php

namespace App\Actions\Sistem;

use App\Models\Sistem\Akun;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Aturan isian akun yang dipakai di beberapa tempat: aktivasi, atur ulang kata sandi,
 * profil, portal wali, dan perintah telaga:buat-admin. Ditulis sekali agar tidak berbeda.
 */
class AturanIsianAkun
{
    /**
     * Aturan kata sandi (arsi 4): minimal 8 karakter, belum pernah bocor,
     * dan tidak sama dengan email atau username pemiliknya. Pemanggil menambahkan
     * 'required' atau 'nullable' sesuai keadaannya.
     *
     * @return list<mixed>
     */
    public static function kataSandi(?string $email, ?string $username): array
    {
        return [
            'string',
            'max:255',
            Password::min(8)->uncompromised(),
            function (string $attribute, mixed $nilai, Closure $gagal) use ($email, $username) {
                $nilai = mb_strtolower((string) $nilai);

                if (in_array($nilai, array_filter([mb_strtolower((string) $email), mb_strtolower((string) $username)]), true)) {
                    $gagal('Kata sandi tidak boleh sama dengan email atau username.');
                }
            },
        ];
    }

    /**
     * Aturan username (Keputusan 4 spec 1.3): boleh kosong, 3–50 karakter berupa huruf,
     * angka, titik, garis bawah, atau tanda minus (sehingga tidak dapat berisi @),
     * dan belum dipakai akun lain. Disimpan dalam huruf kecil oleh pemanggilnya.
     *
     * @return list<mixed>
     */
    public static function username(?Akun $pemilik = null): array
    {
        return [
            'nullable',
            'string',
            'min:3',
            'max:50',
            'regex:/^[A-Za-z0-9._-]+$/',
            Rule::unique('akun', 'username')->ignore($pemilik?->id),
        ];
    }

    /**
     * Pesan yang lebih jelas dari pesan bawaan untuk aturan username.
     *
     * @return array<string, string>
     */
    public static function pesanUsername(string $kolom = 'username'): array
    {
        return [
            "{$kolom}.regex" => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda minus.',
            "{$kolom}.unique" => 'Username sudah dipakai akun lain.',
        ];
    }
}
