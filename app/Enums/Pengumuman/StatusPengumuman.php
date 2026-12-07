<?php

namespace App\Enums\Pengumuman;

/**
 * Status pengumuman (alur 8): Draf hanya terlihat pembuat, Terbit tampil di beranda wali penerima, Ditarik tidak tampil lagi.
 */
enum StatusPengumuman: string
{
    case Draf = 'draf';
    case Terbit = 'terbit';
    case Ditarik = 'ditarik';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Terbit => 'Terbit',
            self::Ditarik => 'Ditarik',
        };
    }

    /**
     * Warna lencana di tabel.
     */
    public function warna(): string
    {
        return match ($this) {
            self::Draf => 'gray',
            self::Terbit => 'success',
            self::Ditarik => 'warning',
        };
    }
}
