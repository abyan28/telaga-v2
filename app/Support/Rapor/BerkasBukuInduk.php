<?php

namespace App\Support\Rapor;

use App\Support\Cetak\KeadaanBerkas;

/**
 * Keadaan berkas buku induk satu tahun ajaran (spec 7.9). Kuncinya id tahun ajaran.
 */
class BerkasBukuInduk extends KeadaanBerkas
{
    /** Folder berkas di disk privat. */
    public const FOLDER = 'buku-induk';

    /**
     * Folder berkas di disk privat.
     */
    public function folder(): string
    {
        return self::FOLDER;
    }
}
