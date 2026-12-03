<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Jenis baris buku besar tabungan (db mutasi_tabungan): saldo awal dan setoran menambah saldo, bayar tagihan dan
 * penarikan menguranginya.
 */
enum JenisMutasiTabungan: string implements PilihanIsian
{
    use DenganPilihan;

    case SaldoAwal = 'saldo_awal';
    case Setoran = 'setoran';
    case BayarTagihan = 'bayar_tagihan';
    case Penarikan = 'penarikan';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::SaldoAwal => 'Saldo awal',
            self::Setoran => 'Setoran',
            self::BayarTagihan => 'Bayar tagihan',
            self::Penarikan => 'Penarikan tunai',
        };
    }

    /**
     * Tanda pengaruh baris asal pada saldo: +1 menambah, -1 mengurangi. Baris pembalik memakai kebalikannya.
     */
    public function tanda(): int
    {
        return match ($this) {
            self::SaldoAwal, self::Setoran => 1,
            self::BayarTagihan, self::Penarikan => -1,
        };
    }
}
