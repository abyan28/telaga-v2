<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Ukuran baju seragam murid (Formulir PPDB, bagian C).
 */
enum UkuranBaju: string implements PilihanIsian
{
    use DenganPilihan;

    case S = 'S';
    case M = 'M';
    case L = 'L';
    case Xl = 'XL';
    case Xxl = 'XXL';
    case Jumbo = 'jumbo';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::S => 'S',
            self::M => 'M',
            self::L => 'L',
            self::Xl => 'XL',
            self::Xxl => 'XXL',
            self::Jumbo => 'Jumbo',
        };
    }
}
