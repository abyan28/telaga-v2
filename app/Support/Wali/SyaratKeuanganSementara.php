<?php

namespace App\Support\Wali;

use App\Models\Sistem\Akun;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Isi sementara sebelum modul tagihan dan tabungan ada: syarat keuangan selalu terpenuhi sejak awal waktu.
 * Diganti Task 3.1 dan 3.7 dengan pembacaan tunggakan dan saldo tabungan yang sebenarnya.
 */
class SyaratKeuanganSementara implements SyaratKeuanganWali
{
    /**
     * Selalu terpenuhi sejak tanggal paling awal, sehingga hanya syarat anak yang berpengaruh.
     */
    public function terpenuhiSejak(Akun $wali): ?CarbonInterface
    {
        return Carbon::create(1970, 1, 1)->startOfDay();
    }
}
