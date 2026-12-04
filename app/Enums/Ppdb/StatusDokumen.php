<?php

namespace App\Enums\Ppdb;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Status pemeriksaan satu dokumen pendaftaran (alur 5, Pemeriksaan dan penerimaan; db dokumen_pendaftaran).
 */
enum StatusDokumen: string implements PilihanIsian
{
    use DenganPilihan;

    case Menunggu = 'menunggu';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Diterima => 'Diterima',
            self::Ditolak => 'Ditolak',
        };
    }
}
