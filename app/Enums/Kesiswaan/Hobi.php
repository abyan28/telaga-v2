<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Hobi anak untuk EMIS. Sama dengan EMIS (6 pilihan).
 */
enum Hobi: string implements PilihanIsian
{
    use DenganPilihan;

    case Olahraga = 'olahraga';
    case Kesenian = 'kesenian';
    case Membaca = 'membaca';
    case Menulis = 'menulis';
    case JalanJalan = 'jalan_jalan';
    case Lainnya = 'lainnya';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Olahraga => 'Olahraga',
            self::Kesenian => 'Kesenian',
            self::Membaca => 'Membaca',
            self::Menulis => 'Menulis',
            self::JalanJalan => 'Jalan-jalan',
            self::Lainnya => 'Lainnya',
        };
    }
}
