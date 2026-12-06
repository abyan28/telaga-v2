<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Penghasilan rata-rata orang tua atau wali per bulan. Sama dengan EMIS (10 rentang).
 */
enum PenghasilanOrangTua: string implements PilihanIsian
{
    use DenganPilihan;

    case Kurang800Rb = 'di_bawah_800rb';
    case Antara800RbDan1Koma2Juta = '800rb_1_2jt';
    case Antara1Koma2Dan1Koma8Juta = '1_2jt_1_8jt';
    case Antara1Koma8Dan2Koma5Juta = '1_8jt_2_5jt';
    case Antara2Koma5Dan3Koma5Juta = '2_5jt_3_5jt';
    case Antara3Koma5Dan4Koma8Juta = '3_5jt_4_8jt';
    case Antara4Koma8Dan6Koma5Juta = '4_8jt_6_5jt';
    case Antara6Koma5Dan10Juta = '6_5jt_10jt';
    case Antara10Dan20Juta = '10jt_20jt';
    case Lebih20Juta = 'di_atas_20jt';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Kurang800Rb => 'Di bawah Rp800.000',
            self::Antara800RbDan1Koma2Juta => 'Rp800.001 - Rp1.200.000',
            self::Antara1Koma2Dan1Koma8Juta => 'Rp1.200.001 - Rp1.800.000',
            self::Antara1Koma8Dan2Koma5Juta => 'Rp1.800.001 - Rp2.500.000',
            self::Antara2Koma5Dan3Koma5Juta => 'Rp2.500.001 - Rp3.500.000',
            self::Antara3Koma5Dan4Koma8Juta => 'Rp3.500.001 - Rp4.800.000',
            self::Antara4Koma8Dan6Koma5Juta => 'Rp4.800.001 - Rp6.500.000',
            self::Antara6Koma5Dan10Juta => 'Rp6.500.001 - Rp10.000.000',
            self::Antara10Dan20Juta => 'Rp10.000.001 - Rp20.000.000',
            self::Lebih20Juta => 'Di atas Rp20.000.000',
        };
    }
}
