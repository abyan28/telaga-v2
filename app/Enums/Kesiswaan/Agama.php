<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Pilihan agama murid dan orang tua. Daftar dan namanya sama dengan EMIS (6 pilihan).
 */
enum Agama: string implements PilihanIsian
{
    use DenganPilihan;

    case Islam = 'islam';
    case Kristen = 'kristen';
    case Katolik = 'katolik';
    case Hindu = 'hindu';
    case Buddha = 'buddha';
    case Konghucu = 'konghucu';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Islam => 'Islam',
            self::Kristen => 'Kristen Protestan',
            self::Katolik => 'Katolik',
            self::Hindu => 'Hindu',
            self::Buddha => 'Buddha',
            self::Konghucu => 'Kong hu cu',
        };
    }
}
