<?php

namespace Database\Seeders;

use App\Enums\Ppdb\KodeJenisDokumen;
use App\Models\Ppdb\JenisDokumen;
use Illuminate\Database\Seeder;

/**
 * Memasang tiga jenis dokumen PPDB bawaan (alur 5, Periode PPDB). Aman diulang dan boleh dijalankan di produksi:
 * nama yang sudah diubah Operator tidak ditimpa.
 */
class JenisDokumenBawaanSeeder extends Seeder
{
    /**
     * Membuat jenis bawaan yang belum ada tanpa mengubah yang sudah ada.
     */
    public function run(): void
    {
        foreach (KodeJenisDokumen::cases() as $kode) {
            JenisDokumen::query()->firstOrCreate(['kode' => $kode->value], ['nama' => $kode->nama(), 'aktif' => true]);
        }
    }
}
