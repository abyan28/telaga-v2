<?php

namespace Database\Seeders;

use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\KategoriKas;
use Illuminate\Database\Seeder;

/**
 * Memasang kategori kas otomatis (spec 3.5): satu kategori uang masuk untuk setiap jenis tagihan yang belum punya,
 * dan kategori keluar "Pengembalian Uang". Aman diulang dan boleh dijalankan di produksi.
 */
class KategoriKasBawaanSeeder extends Seeder
{
    /**
     * Membuat kategori otomatis yang belum ada tanpa mengubah yang sudah ada.
     */
    public function run(): void
    {
        foreach (JenisTagihan::query()->orderBy('id')->get() as $jenis) {
            KategoriKas::untukJenis($jenis);
        }

        KategoriKas::pengembalian();
    }
}
