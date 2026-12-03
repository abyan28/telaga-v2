<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Kewarganegaraan murid, disamakan dengan EMIS (WNI atau WNA).
 */
enum Kewarganegaraan: string implements PilihanIsian
{
    use DenganPilihan;

    case Wni = 'wni';
    case Wna = 'wna';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Wni => 'WNI (Indonesia)',
            self::Wna => 'WNA (Asing)',
        };
    }
}
