<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Metode pembayaran (db pembayaran): tunai, transfer, atau dari tabungan murid.
 */
enum MetodePembayaran: string implements PilihanIsian
{
    use DenganPilihan;

    case Tunai = 'tunai';
    case Transfer = 'transfer';
    case Tabungan = 'tabungan';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Tunai => 'Tunai',
            self::Transfer => 'Transfer',
            self::Tabungan => 'Tabungan',
        };
    }
}
