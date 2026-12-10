<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Status keringanan per murid (spec 11.14). Diajukan menunggu Kepala RA, lalu Berlaku atau Ditolak. Pengajuan dapat
 * Ditarik sebelum diputuskan. Keringanan yang dicabut atau digantikan menjadi Berakhir.
 */
enum StatusKeringanan: string implements PilihanIsian
{
    use DenganPilihan;

    case Diajukan = 'diajukan';
    case Berlaku = 'berlaku';
    case Ditolak = 'ditolak';
    case Ditarik = 'ditarik';
    case Berakhir = 'berakhir';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Menunggu persetujuan',
            self::Berlaku => 'Berlaku',
            self::Ditolak => 'Ditolak',
            self::Ditarik => 'Ditarik',
            self::Berakhir => 'Berakhir',
        };
    }

    /**
     * Warna label status (ui-ux bagian 2).
     */
    public function warna(): string
    {
        return match ($this) {
            self::Diajukan => 'warning',
            self::Berlaku => 'success',
            self::Ditolak => 'danger',
            self::Ditarik, self::Berakhir => 'gray',
        };
    }
}
