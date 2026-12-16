<?php

namespace App\Enums\Absensi;

/**
 * Cara sebuah absen Masuk atau Pulang tercatat (db absensi_pegawai.metode_masuk dan metode_pulang).
 */
enum MetodeAbsen: string
{
    case Ponsel = 'ponsel';
    case Kartu = 'kartu';
    case Koreksi = 'koreksi';

    /**
     * Keterangan kecil yang tampil di rincian harian.
     */
    public function label(): string
    {
        return match ($this) {
            self::Ponsel => 'dari ponsel',
            self::Kartu => 'lewat kartu',
            self::Koreksi => 'dikoreksi',
        };
    }
}
