<?php

namespace App\Enums\Absensi;

/**
 * Status harian pegawai (alur 10, Status harian). Belum absen hanya untuk hari ini yang belum berakhir.
 */
enum StatusAbsensiPegawai: string
{
    case Hadir = 'hadir';
    case TidakHadir = 'tidak_hadir';
    case TanpaKeterangan = 'tanpa_keterangan';
    case BelumAbsen = 'belum_absen';

    /**
     * Nama status yang tampil.
     */
    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::TidakHadir => 'Tidak hadir',
            self::TanpaKeterangan => 'Tanpa keterangan',
            self::BelumAbsen => 'Belum absen',
        };
    }

    /**
     * Warna lencana.
     */
    public function warna(): string
    {
        return match ($this) {
            self::Hadir => 'success',
            self::TidakHadir => 'info',
            self::TanpaKeterangan => 'danger',
            self::BelumAbsen => 'gray',
        };
    }
}
