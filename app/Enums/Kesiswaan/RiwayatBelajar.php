<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Apakah anak pernah belajar sebelum masuk RA: di PAUD, les, atau belum pernah (Formulir PPDB, bagian C).
 */
enum RiwayatBelajar: string implements PilihanIsian
{
    use DenganPilihan;

    case Paud = 'paud';
    case Les = 'les';
    case Belum = 'belum';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Paud => 'PAUD',
            self::Les => 'Les',
            self::Belum => 'Belum pernah',
        };
    }
}
