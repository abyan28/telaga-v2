<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Status tagihan (alur 6). Belum dibayar, Sebagian, dan Lunas dihitung dari total pembayaran yang Sah,
 * sedangkan Dibatalkan dipilih Bendahara untuk tagihan yang salah dibuat.
 */
enum StatusTagihan: string implements PilihanIsian
{
    use DenganPilihan;

    case BelumDibayar = 'belum_dibayar';
    case Sebagian = 'sebagian';
    case Lunas = 'lunas';
    case Dibatalkan = 'dibatalkan';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::BelumDibayar => 'Belum dibayar',
            self::Sebagian => 'Sebagian',
            self::Lunas => 'Lunas',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Warna label status (ui-ux bagian 2): merah, kuning, hijau, abu-abu.
     */
    public function warna(): string
    {
        return match ($this) {
            self::BelumDibayar => 'danger',
            self::Sebagian => 'warning',
            self::Lunas => 'success',
            self::Dibatalkan => 'gray',
        };
    }

    /**
     * Status tagihan yang masih harus dibayar.
     *
     * @return list<self>
     */
    public static function belumLunas(): array
    {
        return [self::BelumDibayar, self::Sebagian];
    }
}
