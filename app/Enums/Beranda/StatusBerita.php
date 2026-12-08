<?php

namespace App\Enums\Beranda;

/**
 * Status berita (alur 13).
 */
enum StatusBerita: string
{
    case Draf = 'draf';
    case Terbit = 'terbit';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Terbit => 'Terbit',
        };
    }
}
