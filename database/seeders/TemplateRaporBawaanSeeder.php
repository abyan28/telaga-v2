<?php

namespace Database\Seeders;

use App\Actions\Rapor\SiapkanTemplateHafalan;
use App\Actions\Rapor\SiapkanTemplateRapor;
use App\Models\Kesiswaan\TahunAjaran;
use Illuminate\Database\Seeder;

/**
 * Menyiapkan template rapor dan butir hafalan untuk tahun ajaran yang sudah ada tetapi belum punya (alur 9). Tahun yang dibuat sesudah
 * Task 7.2 otomatis mendapatkannya dari `SimpanTahunAjaran`. Aman diulang.
 */
class TemplateRaporBawaanSeeder extends Seeder
{
    /**
     * Menyiapkan template dari tahun ajaran paling awal, sehingga tahun berikutnya menyalin dari tahun sebelumnya.
     */
    public function run(): void
    {
        $siapkan = app(SiapkanTemplateRapor::class);
        $hafalan = app(SiapkanTemplateHafalan::class);

        foreach (TahunAjaran::query()->orderBy('tanggal_mulai')->get() as $tahun) {
            $siapkan->handle($tahun);
            $hafalan->handle($tahun);
        }
    }
}
