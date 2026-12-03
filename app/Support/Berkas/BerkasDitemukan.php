<?php

namespace App\Support\Berkas;

/**
 * Berkas yang dicari pemeriksa akses: lokasi di disk, nama untuk unduhan, dan jenis isi.
 */
final readonly class BerkasDitemukan
{
    public function __construct(
        public string $disk,
        public string $lokasi,
        public string $namaAsli,
        public string $jenisIsi,
    ) {}
}
