<?php

namespace App\Enums\Ppdb;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Status periode PPDB (alur 5, Periode PPDB). Formulir baru hanya dapat dikirim saat periode Dibuka,
 * dan hanya satu periode yang boleh Dibuka pada satu waktu.
 */
enum StatusPeriodePpdb: string implements PilihanIsian
{
    use DenganPilihan;

    case Draf = 'draf';
    case Dibuka = 'dibuka';
    case Ditutup = 'ditutup';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Dibuka => 'Dibuka',
            self::Ditutup => 'Ditutup',
        };
    }

    /**
     * Warna label status di tabel.
     */
    public function warna(): string
    {
        return match ($this) {
            self::Draf => 'warning',
            self::Dibuka => 'success',
            self::Ditutup => 'gray',
        };
    }
}
