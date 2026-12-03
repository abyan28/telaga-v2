<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Status catatan setoran tabungan (alur 7, Setoran tabungan): Dicatat wali kelas, Diposting Bendahara, atau Dibatalkan.
 */
enum StatusSetoran: string implements PilihanIsian
{
    use DenganPilihan;

    case Dicatat = 'dicatat';
    case Diposting = 'diposting';
    case Dibatalkan = 'dibatalkan';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Dicatat => 'Dicatat',
            self::Diposting => 'Diposting',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Warna label status: kuning, hijau, atau abu-abu.
     */
    public function warna(): string
    {
        return match ($this) {
            self::Dicatat => 'warning',
            self::Diposting => 'success',
            self::Dibatalkan => 'gray',
        };
    }
}
