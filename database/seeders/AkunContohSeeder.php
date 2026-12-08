<?php

namespace Database\Seeders;

use App\Actions\Sistem\AturWajibAbsen;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Database\Seeder;

/**
 * Data contoh: satu akun aktif untuk setiap peran bawaan, agar hak akses
 * antarperan dapat dicoba langsung. Kata sandi semuanya "password".
 */
class AkunContohSeeder extends Seeder
{
    /**
     * Username contoh untuk setiap peran. Email-nya <username>@contoh.test.
     */
    public const USERNAME = [
        'admin' => PeranBawaan::Admin,
        'operator' => PeranBawaan::Operator,
        'kepala' => PeranBawaan::KepalaRa,
        'bendahara' => PeranBawaan::Bendahara,
        'guru' => PeranBawaan::Guru,
        'wali' => PeranBawaan::Wali,
    ];

    /**
     * Membuat akun contoh yang belum ada. Akun wali contoh langsung diberi peran Wali,
     * karena data anak baru ada di tahap 2.
     */
    public function run(): void
    {
        foreach (self::USERNAME as $username => $kode) {
            $akun = Akun::query()->firstOrCreate(
                ['username' => $username],
                [
                    'nama' => "{$kode->nama()} Contoh",
                    'email' => "{$username}@contoh.test",
                    'password' => 'password',
                    'status' => Akun::STATUS_AKTIF,
                ],
            );

            $akun->peran()->syncWithoutDetaching([Peran::bawaan($kode)->id]);
            $akun->lupakanIzin();
            app(AturWajibAbsen::class)->sinkron($akun);
        }
    }
}
