<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Sasaran keringanan per murid (alur 6 Keringanan, spec 11.14): Biaya Masuk (keempat tagihan biaya penerimaan,
 * termasuk SPP Juli) atau SPP bulanan.
 */
enum SasaranKeringanan: string implements PilihanIsian
{
    use DenganPilihan;

    case BiayaMasuk = 'biaya_masuk';
    case Spp = 'spp';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::BiayaMasuk => 'Biaya Masuk',
            self::Spp => 'SPP',
        };
    }
}
