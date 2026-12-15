<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Data bawaan yang wajib ada di setiap pemasangan: peran dan izin bawaan, tingkat, jenis tagihan, kategori kas
 * otomatis, jenis dokumen PPDB, jenis ketidakhadiran pegawai, daftar bank, dan template rapor tahun ajaran yang sudah ada. Aman diulang dan boleh dijalankan di produksi: php artisan db:seed --class=DataBawaanSeeder --force
 */
class DataBawaanSeeder extends Seeder
{
    /**
     * Memasang peran bawaan, tingkat bawaan, jenis tagihan bawaan, kategori kas otomatis, dan jenis dokumen PPDB bawaan.
     */
    public function run(): void
    {
        $this->call([
            PeranBawaanSeeder::class,
            TingkatBawaanSeeder::class,
            JenisTagihanBawaanSeeder::class,
            KategoriKasBawaanSeeder::class,
            JenisDokumenBawaanSeeder::class,
            TemplateRaporBawaanSeeder::class,
            JenisKetidakhadiranBawaanSeeder::class,
            BankBawaanSeeder::class,
        ]);
    }
}
