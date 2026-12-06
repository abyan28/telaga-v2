<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Jenis imunisasi yang sudah diterima anak (data tambahan EMIS, kolom imunisasi). Sama dengan EMIS (6 jenis).
 */
enum JenisImunisasi: string implements PilihanIsian
{
    use DenganPilihan;

    case HepatitisB = 'hepatitis_b';
    case Polio = 'polio';
    case Bcg = 'bcg';
    case Campak = 'campak';
    case Dpt = 'dpt';
    case Covid = 'covid';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::HepatitisB => 'Hepatitis B',
            self::Polio => 'Polio',
            self::Bcg => 'BCG',
            self::Campak => 'Campak',
            self::Dpt => 'DPT',
            self::Covid => 'COVID-19',
        };
    }
}
