<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Status pengembalian uang (db pengembalian): Sah atau Dibatalkan.
 */
enum StatusPengembalian: string implements PilihanIsian
{
    use DenganPilihan;

    case Sah = 'sah';
    case Dibatalkan = 'dibatalkan';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Sah => 'Sah',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Warna label status: hijau atau abu-abu.
     */
    public function warna(): string
    {
        return match ($this) {
            self::Sah => 'success',
            self::Dibatalkan => 'gray',
        };
    }
}
