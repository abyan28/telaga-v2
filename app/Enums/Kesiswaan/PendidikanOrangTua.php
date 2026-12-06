<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Pendidikan terakhir orang tua dan wali. Sama dengan EMIS (11 pilihan, D4 digabung dengan S1). Dipakai juga untuk pendidikan terakhir pegawai.
 */
enum PendidikanOrangTua: string implements PilihanIsian
{
    use DenganPilihan;

    case Sd = 'sd';
    case Smp = 'smp';
    case Sma = 'sma';
    case D1 = 'd1';
    case D2 = 'd2';
    case D3 = 'd3';
    case D4S1 = 'd4_s1';
    case S2 = 's2';
    case S3 = 's3';
    case TidakBersekolah = 'tidak_bersekolah';
    case Lainnya = 'lainnya';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Sd => 'SD/Sederajat',
            self::Smp => 'SMP/Sederajat',
            self::Sma => 'SMA/Sederajat',
            self::D1 => 'D1',
            self::D2 => 'D2',
            self::D3 => 'D3',
            self::D4S1 => 'D4/S1',
            self::S2 => 'S2',
            self::S3 => 'S3',
            self::TidakBersekolah => 'Tidak Bersekolah',
            self::Lainnya => 'Lainnya',
        };
    }
}
