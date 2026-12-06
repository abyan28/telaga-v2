<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Waktu tempuh anak ke sekolah. Sama dengan EMIS (6 rentang).
 */
enum WaktuTempuh: string implements PilihanIsian
{
    use DenganPilihan;

    case Menit1Sampai10 = '1_10_menit';
    case Menit10Sampai19 = '10_19_menit';
    case Menit20Sampai29 = '20_29_menit';
    case Menit30Sampai39 = '30_39_menit';
    case Jam1Sampai2 = '1_2_jam';
    case LebihDari2Jam = 'lebih_2_jam';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Menit1Sampai10 => '1-10 menit',
            self::Menit10Sampai19 => '10-19 menit',
            self::Menit20Sampai29 => '20-29 menit',
            self::Menit30Sampai39 => '30-39 menit',
            self::Jam1Sampai2 => '1-2 jam',
            self::LebihDari2Jam => '> 2 jam',
        };
    }
}
