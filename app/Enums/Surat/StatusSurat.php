<?php

namespace App\Enums\Surat;

/**
 * Status surat keluar (alur 11).
 */
enum StatusSurat: string
{
    case Draf = 'draf';
    case Terbit = 'terbit';
    case Dibatalkan = 'dibatalkan';

    /**
     * Nama status di layar.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Terbit => 'Terbit',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Warna lencana status.
     */
    public function warna(): string
    {
        return match ($this) {
            self::Draf => 'warning',
            self::Terbit => 'success',
            self::Dibatalkan => 'danger',
        };
    }
}
