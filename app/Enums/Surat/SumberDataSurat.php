<?php

namespace App\Enums\Surat;

/**
 * Sumber data jenis surat (alur 11): surat tentang murid, tentang pegawai, atau tanpa data.
 */
enum SumberDataSurat: string
{
    case Murid = 'murid';
    case Pegawai = 'pegawai';
    case Tanpa = 'tanpa';

    /**
     * Nama yang tampil.
     */
    public function label(): string
    {
        return match ($this) {
            self::Murid => 'Data murid',
            self::Pegawai => 'Data pegawai',
            self::Tanpa => 'Tanpa data',
        };
    }

    /**
     * Pilihan untuk isian.
     *
     * @return array<string, string>
     */
    public static function pilihan(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(fn (self $s): string => $s->label(), self::cases()));
    }
}
