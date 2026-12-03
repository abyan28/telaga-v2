<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Sifat jenis tagihan (alur 6): bulanan (satu tagihan per bulan, misalnya SPP) atau sekali.
 */
enum SifatTagihan: string implements PilihanIsian
{
    use DenganPilihan;

    case Bulanan = 'bulanan';
    case Sekali = 'sekali';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Bulanan => 'Bulanan',
            self::Sekali => 'Sekali',
        };
    }
}
