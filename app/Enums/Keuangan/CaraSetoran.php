<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Cara mencatat setoran tabungan (alur 7, Setoran tabungan; db setoran_tabungan): lewat wali kelas atau langsung oleh
 * Bendahara.
 */
enum CaraSetoran: string implements PilihanIsian
{
    use DenganPilihan;

    case LewatWaliKelas = 'lewat_wali_kelas';
    case Langsung = 'langsung';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::LewatWaliKelas => 'Lewat wali kelas',
            self::Langsung => 'Setoran langsung',
        };
    }
}
