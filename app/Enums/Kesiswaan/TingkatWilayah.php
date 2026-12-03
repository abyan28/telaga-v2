<?php

namespace App\Enums\Kesiswaan;

/**
 * Tingkat wilayah administrasi. Tingkat dibaca dari panjang kode Kepmendagri
 * (misalnya 32.15.07.2005 untuk desa), sehingga kode induk selalu awalan kodenya.
 */
enum TingkatWilayah: string
{
    case Provinsi = 'provinsi';
    case Kabupaten = 'kabupaten';
    case Kecamatan = 'kecamatan';
    case Desa = 'desa';

    /**
     * Banyak karakter kode wilayah pada tingkat ini.
     */
    public function panjangKode(): int
    {
        return match ($this) {
            self::Provinsi => 2,
            self::Kabupaten => 5,
            self::Kecamatan => 8,
            self::Desa => 13,
        };
    }

    /**
     * Nama tingkat yang tampil di formulir.
     */
    public function label(): string
    {
        return match ($this) {
            self::Provinsi => 'Provinsi',
            self::Kabupaten => 'Kabupaten/Kota',
            self::Kecamatan => 'Kecamatan',
            self::Desa => 'Desa/Kelurahan',
        };
    }

    /**
     * Tingkat dari panjang kodenya, atau null bila bentuk kodenya tidak dikenal.
     */
    public static function dariKode(string $kode): ?self
    {
        foreach (self::cases() as $tingkat) {
            if (strlen($kode) === $tingkat->panjangKode()) {
                return $tingkat;
            }
        }

        return null;
    }

    /**
     * Kode wilayah satu tingkat di atasnya, atau null untuk provinsi.
     */
    public static function indukDari(string $kode): ?string
    {
        return match (self::dariKode($kode)) {
            self::Kabupaten => substr($kode, 0, 2),
            self::Kecamatan => substr($kode, 0, 5),
            self::Desa => substr($kode, 0, 8),
            default => null,
        };
    }
}
