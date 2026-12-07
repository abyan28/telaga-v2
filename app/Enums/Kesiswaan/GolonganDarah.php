<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Golongan darah anak (lembar buku induk, nomor 8).
 */
enum GolonganDarah: string implements PilihanIsian
{
    use DenganPilihan;

    case A = 'A';
    case B = 'B';
    case O = 'O';
    case AB = 'AB';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return $this->value;
    }
}
