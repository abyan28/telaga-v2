<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Status pembayaran (alur 6). Hanya pembayaran Sah yang mengurangi tagihan.
 */
enum StatusPembayaran: string implements PilihanIsian
{
    use DenganPilihan;

    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Sah = 'sah';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::MenungguVerifikasi => 'Menunggu verifikasi',
            self::Sah => 'Sah',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Warna label status (ui-ux bagian 2): kuning, hijau, merah, abu-abu.
     */
    public function warna(): string
    {
        return match ($this) {
            self::MenungguVerifikasi => 'warning',
            self::Sah => 'success',
            self::Ditolak => 'danger',
            self::Dibatalkan => 'gray',
        };
    }
}
