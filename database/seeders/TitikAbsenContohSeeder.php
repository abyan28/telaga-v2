<?php

namespace Database\Seeders;

use App\Enums\Sistem\KunciPengaturan;
use App\Models\Absensi\TitikAbsen;
use Illuminate\Database\Seeder;

/**
 * Data contoh: satu titik lokasi absen di titik peta bawaan, agar absen dapat dicoba di lokal dengan lokasi tiruan.
 */
class TitikAbsenContohSeeder extends Seeder
{
    /**
     * Membuat titik contoh jika belum ada.
     */
    public function run(): void
    {
        $titik = KunciPengaturan::TitikPeta->bawaan();

        TitikAbsen::query()->firstOrCreate(
            ['nama' => 'Gedung Contoh'],
            ['lintang' => $titik['lintang'], 'bujur' => $titik['bujur'], 'radius' => TitikAbsen::RADIUS_BAWAAN],
        );
    }
}
