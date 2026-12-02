<?php

namespace App\Enums\Kesiswaan;

/**
 * Semester dalam satu tahun ajaran (alur 4): Ganjil dan Genap.
 */
enum JenisSemester: string
{
    case Ganjil = 'ganjil';
    case Genap = 'genap';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Ganjil => 'Ganjil',
            self::Genap => 'Genap',
        };
    }
}
