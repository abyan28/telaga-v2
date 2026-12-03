<?php

namespace App\Enums\Kesiswaan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Pekerjaan orang tua, mengikuti pilihan Formulir PPDB. Pekerjaan di luar daftar dipilih sebagai Lainnya
 * dan diketik di kolom `*_pekerjaan_lainnya`.
 */
enum PekerjaanOrangTua: string implements PilihanIsian
{
    use DenganPilihan;

    case Pns = 'pns';
    case KaryawanSwasta = 'karyawan_swasta';
    case Wiraswasta = 'wiraswasta';
    case Tni = 'tni';
    case Polri = 'polri';
    case Guru = 'guru';
    case Lainnya = 'lainnya';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pns => 'PNS',
            self::KaryawanSwasta => 'Karyawan swasta',
            self::Wiraswasta => 'Wiraswasta',
            self::Tni => 'TNI',
            self::Polri => 'POLRI',
            self::Guru => 'Guru',
            self::Lainnya => 'Lainnya',
        };
    }
}
