<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Pendidikan terakhir orang tua. Pilihan Formulir PPDB (SD sampai S2) ditambah Tidak sekolah, D1, D4, dan S3
 * agar data lama tetap dapat dipilih. Disamakan dengan EMIS saat daftar EMIS sudah dicocokkan.
 */
enum PendidikanOrangTua: string implements PilihanIsian
{
    use DenganPilihan;

    case TidakSekolah = 'tidak_sekolah';
    case Sd = 'sd';
    case Smp = 'smp';
    case Slta = 'slta';
    case D1 = 'd1';
    case D2 = 'd2';
    case D3 = 'd3';
    case D4 = 'd4';
    case S1 = 's1';
    case S2 = 's2';
    case S3 = 's3';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::TidakSekolah => 'Tidak sekolah',
            self::Sd => 'SD',
            self::Smp => 'SMP',
            self::Slta => 'SLTA',
            self::D1 => 'D1',
            self::D2 => 'D2',
            self::D3 => 'D3',
            self::D4 => 'D4',
            self::S1 => 'S1',
            self::S2 => 'S2',
            self::S3 => 'S3',
        };
    }
}
