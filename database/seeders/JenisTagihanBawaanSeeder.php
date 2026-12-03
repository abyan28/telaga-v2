<?php

namespace Database\Seeders;

use App\Enums\Keuangan\KodeJenisTagihan;
use App\Models\Keuangan\JenisTagihan;
use Illuminate\Database\Seeder;

/**
 * Memasang tujuh jenis tagihan bawaan (alur 6). Aman dijalankan berulang dan boleh dijalankan di produksi:
 * nama dan nominal yang sudah diubah Bendahara tidak ditimpa.
 */
class JenisTagihanBawaanSeeder extends Seeder
{
    /**
     * Membuat jenis bawaan yang belum ada tanpa mengubah yang sudah ada.
     */
    public function run(): void
    {
        foreach (KodeJenisTagihan::cases() as $kode) {
            JenisTagihan::query()->firstOrCreate(['kode' => $kode], [...$kode->bawaan(), 'aktif' => true]);
        }
    }
}
