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
     * Aturan username (Keputusan 4 dan 6 spec 1.3): wajib, 3–50 karakter berupa huruf,
     * angka, titik, garis bawah, atau tanda minus (sehingga tidak dapat berisi @),
     * dan belum dipakai akun lain. Disimpan dalam huruf kecil oleh model Akun.
     *
     * @return list<mixed>
     */
    public static function username(?Akun $pemilik = null): array
    {
        return [
            'required',
            'string',
            'min:3',
            'max:50',
            'regex:/^[A-Za-z0-9._-]+$/',
            Rule::unique('akun', 'username')->ignore($pemilik?->id),
        ];
    }

    /**
     * Aturan nomor HP (docs/database.md, Tipe data): hanya angka sepanjang 9 sampai 14 digit, disimpan sebagai teks
     * agar angka 0 di depan tidak hilang. Bentuk yang boleh kosong ini hanya untuk data pegawai, yang kewajibannya
     * diperiksa `SimpanPegawai`. Isiannya di peramban memakai komponen x-isian.no-hp.
     *
     * @return list<mixed>
     */
    public static function noHp(): array
    {
        return ['nullable', 'string', 'regex:/^[0-9]{9,14}$/'];
    }

    /**
     * Nomor HP wajib untuk setiap akun, wali maupun staf (Task 12.24), agar sekolah dapat menghubunginya.
     *
     * @return list<mixed>
     */
    public static function noHpWajib(): array
    {
        return ['required', 'string', 'regex:/^[0-9]{9,14}$/'];
    }

    /**
     * Pesan untuk aturan nomor HP.
     *
     * @return array<string, string>
     */
    public static function pesanNoHp(string $kolom = 'no_hp'): array
    {
        return [
            "{$kolom}.required" => 'Nomor HP wajib diisi.',
            "{$kolom}.regex" => 'Nomor HP hanya boleh berisi angka, sepanjang 9 sampai 14 digit.',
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
            "{$kolom}.required" => 'Username tidak boleh kosong.',
            "{$kolom}.regex" => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda minus.',
            "{$kolom}.unique" => 'Username sudah dipakai akun lain.',
        ];
    }
}
