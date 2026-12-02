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
     * Seeder per modul (akun per peran, murid, wali, tagihan) dipanggil dari sini
     * saat tabelnya dibuat di tahap berikutnya.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Seeder data contoh tidak boleh dijalankan di produksi.');
        }

        // Belum ada data contoh: tabel peran baru dibuat di Task 1.1.
    }
}
