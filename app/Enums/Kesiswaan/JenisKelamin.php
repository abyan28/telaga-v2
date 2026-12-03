<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Jenis kelamin murid, disimpan sebagai satu huruf (docs/database.md).
 */
enum JenisKelamin: string implements PilihanIsian
{
    use DenganPilihan;

    case LakiLaki = 'L';
    case Perempuan = 'P';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::LakiLaki => 'Laki-laki',
            self::Perempuan => 'Perempuan',
        };
    }
}
