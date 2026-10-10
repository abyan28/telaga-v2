<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data awal produksi-aman: role/izin dan pengaturan bawaan. Tanpa akun atau data anak fiktif.
     */
    public function run(): void
    {
        $this->call([
            RbacSeeder::class,
            PengaturanSeeder::class,
            JenisPenugasanSeeder::class,
            JenisDokumenSeeder::class,
        ]);
    }
}
