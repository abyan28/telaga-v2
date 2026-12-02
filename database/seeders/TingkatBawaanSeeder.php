<?php

namespace Database\Seeders;

use App\Models\Kesiswaan\Tingkat;
use Illuminate\Database\Seeder;

/**
 * Memasang tingkat bawaan: Kelompok A dan Kelompok B, dengan Kelompok B sebagai tingkat akhir (alur 4).
 * Aman dijalankan berulang dan boleh dijalankan di produksi:
 * php artisan db:seed --class=TingkatBawaanSeeder --force
 */
class TingkatBawaanSeeder extends Seeder
{
    /**
     * Membuat tingkat yang belum ada tanpa mengubah yang sudah ada.
     */
    public function run(): void
    {
        foreach ([['A', 'Kelompok A', 1], ['B', 'Kelompok B', 2]] as [$kode, $nama, $urutan]) {
            Tingkat::query()->firstOrCreate(['kode' => $kode], ['nama' => $nama, 'urutan' => $urutan]);
        }
    }
}
