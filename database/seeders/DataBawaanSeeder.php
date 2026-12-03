<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Data bawaan yang wajib ada di setiap pemasangan: peran dan izin bawaan, tingkat, dan jenis tagihan. Aman diulang dan
 * boleh dijalankan di produksi: php artisan db:seed --class=DataBawaanSeeder --force
 */
class DataBawaanSeeder extends Seeder
{
    /**
     * Memasang peran bawaan, tingkat bawaan, dan jenis tagihan bawaan.
     */
    public function run(): void
    {
        $this->call([
            PeranBawaanSeeder::class,
            TingkatBawaanSeeder::class,
            JenisTagihanBawaanSeeder::class,
        ]);
    }
}
