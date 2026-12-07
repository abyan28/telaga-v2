<?php

namespace App\Enums\Rapor;

/**
 * Status rapor (alur 9, Status rapor). Task 7.3 hanya menghasilkan Draf; status lain dipakai Task 7.4.
 */
enum StatusRapor: string
{
    case Draf = 'draf';
    case Diajukan = 'diajukan';
    case Dikembalikan = 'dikembalikan';
    case Terbit = 'terbit';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Diajukan => 'Diajukan',
            self::Dikembalikan => 'Dikembalikan',
            self::Terbit => 'Terbit',
        };
    }

    /**
     * Warna label di Filament.
     */
    public function warna(): string
    {
        return match ($this) {
            self::Draf => 'gray',
            self::Diajukan => 'info',
            self::Dikembalikan => 'warning',
            self::Terbit => 'success',
        };
    }

    /**
     * Apakah isiannya masih boleh diubah guru: hanya Draf dan Dikembalikan.
     */
    public function dapatDiubah(): bool
    {
        return in_array($this, [self::Draf, self::Dikembalikan], true);
    }
}
