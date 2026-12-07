<?php

namespace App\Enums\Absensi;

/**
 * Status pengajuan izin atau sakit (alur 8).
 */
enum StatusPengajuanIzin: string
{
    case Diajukan = 'diajukan';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Diterima => 'Diterima',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Warna lencana di tabel.
     */
    public function warna(): string
    {
        return match ($this) {
            self::Diajukan => 'warning',
            self::Diterima => 'success',
            self::Ditolak => 'danger',
            self::Dibatalkan => 'gray',
        };
    }
}
