<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Jenis akun kas (alur 7, Akun kas): tunai (kotak kas) atau bank (rekening).
 */
enum JenisAkunKas: string implements PilihanIsian
{
    use DenganPilihan;

    case Tunai = 'tunai';
    case Bank = 'bank';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Tunai => 'Tunai',
            self::Bank => 'Bank',
        };
    }
}
