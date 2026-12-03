<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Data bawaan yang wajib ada di setiap pemasangan: peran dan izin bawaan, tingkat, jenis tagihan, dan kategori kas
 * otomatis. Aman diulang dan boleh dijalankan di produksi: php artisan db:seed --class=DataBawaanSeeder --force
 */
class DataBawaanSeeder extends Seeder
{
    /**
     * Memasang peran bawaan, tingkat bawaan, jenis tagihan bawaan, dan kategori kas otomatis.
     */
    public function run(): void
    {
        $this->call([
            PeranBawaanSeeder::class,
            TingkatBawaanSeeder::class,
            JenisTagihanBawaanSeeder::class,
            KategoriKasBawaanSeeder::class,
        ]);
    }
}
