<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Mengisi database dengan data contoh fiktif. Menolak berjalan di produksi.
     * Seeder per modul (wali, tagihan) ditambahkan di sini saat tabelnya dibuat.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Seeder data contoh tidak boleh dijalankan di produksi.');
        }

        $this->call([
            DataBawaanSeeder::class,
            AkunContohSeeder::class,
            PengaturanContohSeeder::class,
            AkunKasContohSeeder::class,
            TahunAjaranContohSeeder::class,
            PeriodePpdbContohSeeder::class,
            MuridContohSeeder::class,
            TagihanContohSeeder::class,
            PembayaranContohSeeder::class,
            KasContohSeeder::class,
            TabunganContohSeeder::class,
            PendaftaranContohSeeder::class,
            KeringananContohSeeder::class,
            TitikAbsenContohSeeder::class,
        ]);
    }
}
