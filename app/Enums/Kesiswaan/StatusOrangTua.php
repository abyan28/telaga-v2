<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Keadaan ayah atau ibu kandung murid.
 */
enum StatusOrangTua: string implements PilihanIsian
{
    use DenganPilihan;

    case Hidup = 'hidup';
    case Meninggal = 'meninggal';
    case TidakDiketahui = 'tidak_diketahui';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Hidup => 'Masih hidup',
            self::Meninggal => 'Meninggal dunia',
            self::TidakDiketahui => 'Tidak diketahui',
        };
    }
}
