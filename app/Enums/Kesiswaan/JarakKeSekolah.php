<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Jarak rumah ke sekolah. Sama dengan EMIS (5 rentang).
 */
enum JarakKeSekolah: string implements PilihanIsian
{
    use DenganPilihan;

    case Kurang5Km = 'kurang_5km';
    case Antara5Dan10Km = '5_10km';
    case Antara11Dan20Km = '11_20km';
    case Antara21Dan30Km = '21_30km';
    case Lebih30Km = 'lebih_30km';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Kurang5Km => 'Kurang dari 5 km',
            self::Antara5Dan10Km => 'Antara 5 – 10 Km',
            self::Antara11Dan20Km => 'Antara 11 – 20 Km',
            self::Antara21Dan30Km => 'Antara 21 – 30 Km',
            self::Lebih30Km => 'Lebih dari 30 Km',
        };
    }
}
