<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Kelompok nama pada pilihan bank (spec 13.1): urutan kelompok di sini juga urutan tampil di pilihan.
 */
enum KelompokBank: string implements PilihanIsian
{
    use DenganPilihan;

    case Bank = 'bank';
    case BankDigital = 'bank_digital';
    case BankSyariah = 'bank_syariah';
    case BankDaerah = 'bank_daerah';
    case DompetDigital = 'dompet_digital';

    /**
     * Nama yang tampil sebagai judul kelompok.
     */
    public function label(): string
    {
        return match ($this) {
            self::Bank => 'Bank',
            self::BankDigital => 'Bank digital',
            self::BankSyariah => 'Bank syariah',
            self::BankDaerah => 'Bank daerah',
            self::DompetDigital => 'Dompet digital',
        };
    }

    /**
     * Jenis di kolom `bank.jenis`: `dompet_digital` untuk dompet digital, selain itu `bank`.
     */
    public function jenis(): string
    {
        return $this === self::DompetDigital ? 'dompet_digital' : 'bank';
    }
}
