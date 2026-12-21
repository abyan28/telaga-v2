<?php

namespace Database\Seeders;

use App\Actions\Sistem\AturWajibAbsen;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Models\Sistem\Peran;
use Illuminate\Database\Seeder;

/**
 * Data contoh: satu akun aktif untuk setiap peran bawaan, agar hak akses
 * antarperan dapat dicoba langsung. Kata sandi semuanya "password". Setiap akun guru dan staf
 * mendapat data pegawai, ditambah satu pegawai tanpa akun (penjaga). Tanpa data asli.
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
     * karena data anak baru ada di tahap 2. Akun guru dan staf dibuatkan data pegawainya.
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

            if ($kode !== PeranBawaan::Wali) {
                // Nomor HP milik data pegawai, bukan akun (Task 14.14).
                $noHp = '0812000010'.str_pad((string) array_search($username, array_keys(self::USERNAME), true), 2, '0', STR_PAD_LEFT);
                Pegawai::query()->firstOrCreate(['akun_id' => $akun->id], ['nama' => $akun->nama, 'jabatan' => $kode->nama(), 'no_hp' => $noHp]);
            }
        }

        Pegawai::query()->firstOrCreate(
            ['nama' => 'Penjaga Contoh', 'akun_id' => null],
            ['jabatan' => 'Penjaga Sekolah', 'status_kepegawaian' => 'lainnya', 'no_hp' => '081200000000'],
        );
    }
}
