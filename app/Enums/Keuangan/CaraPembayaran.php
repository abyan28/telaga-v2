<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Cara pembayaran dicatat (alur 6, Pencatatan pembayaran).
 */
enum CaraPembayaran: string implements PilihanIsian
{
    use DenganPilihan;

    case UnggahWali = 'unggah_wali';
    case DicatatBendahara = 'dicatat_bendahara';
    case DariTabungan = 'dari_tabungan';
    case SaldoAwal = 'saldo_awal';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::UnggahWali => 'Unggahan wali',
            self::DicatatBendahara => 'Dicatat Bendahara',
            self::DariTabungan => 'Dari tabungan',
            self::SaldoAwal => 'Sebelum tanggal mulai',
        };
    }
}
