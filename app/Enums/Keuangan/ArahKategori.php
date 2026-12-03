<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Arah kategori kas (db kategori_kas): uang masuk atau uang keluar.
 */
enum ArahKategori: string implements PilihanIsian
{
    use DenganPilihan;

    case Masuk = 'masuk';
    case Keluar = 'keluar';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Masuk => 'Masuk',
            self::Keluar => 'Keluar',
        };
    }

    /**
     * Warna label arah: hijau untuk masuk, merah untuk keluar.
     */
    public function warna(): string
    {
        return match ($this) {
            self::Masuk => 'success',
            self::Keluar => 'danger',
        };
    }
}
