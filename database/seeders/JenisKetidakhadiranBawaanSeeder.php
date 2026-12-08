<?php

namespace Database\Seeders;

use App\Models\Absensi\JenisKetidakhadiran;
use Illuminate\Database\Seeder;

/**
 * Jenis ketidakhadiran bawaan (alur 10). Hanya dipasang saat tabelnya masih kosong, agar jenis yang sudah diubah Admin
 * tidak muncul kembali.
 */
class JenisKetidakhadiranBawaanSeeder extends Seeder
{
    /**
     * Memasang Sakit, Izin, Cuti melahirkan, dan Cuti kematian.
     */
    public function run(): void
    {
        if (JenisKetidakhadiran::query()->exists()) {
            return;
        }

        $urutan = 0;

        foreach (['Sakit' => 3, 'Izin' => null, 'Cuti melahirkan' => null, 'Cuti kematian' => null] as $nama => $batas) {
            JenisKetidakhadiran::query()->create(['nama' => $nama, 'batas_hari_tanpa_bukti' => $batas, 'urutan' => ++$urutan]);
        }
    }
}
