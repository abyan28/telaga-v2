<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Penghasilan orang tua per bulan. Pilihan Formulir PPDB ditambah Kurang dari Rp1 juta.
 * Disamakan dengan EMIS saat daftar EMIS sudah dicocokkan.
 */
enum PenghasilanOrangTua: string implements PilihanIsian
{
    use DenganPilihan;

    case Kurang1Juta = 'kurang_1jt';
    case Antara1Dan2Juta = '1_2jt';
    case Antara3Dan5Juta = '3_5jt';
    case Antara6Dan8Juta = '6_8jt';
    case Lebih8Juta = 'lebih_8jt';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Kurang1Juta => 'Kurang dari Rp1 juta',
            self::Antara1Dan2Juta => 'Rp1–2 juta',
            self::Antara3Dan5Juta => 'Rp3–5 juta',
            self::Antara6Dan8Juta => 'Rp6–8 juta',
            self::Lebih8Juta => 'Lebih dari Rp8 juta',
        };
    }
}
