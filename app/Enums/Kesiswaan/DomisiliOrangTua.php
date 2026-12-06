<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Domisili ayah atau ibu: dalam negeri (bawaan) atau luar negeri, untuk data tambahan EMIS.
 */
enum DomisiliOrangTua: string implements PilihanIsian
{
    use DenganPilihan;

    case DalamNegeri = 'dalam_negeri';
    case LuarNegeri = 'luar_negeri';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::DalamNegeri => 'Dalam negeri',
            self::LuarNegeri => 'Luar negeri',
        };
    }
}
