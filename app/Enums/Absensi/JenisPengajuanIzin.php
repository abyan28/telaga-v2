<?php

namespace App\Enums\Absensi;

/**
 * Jenis pengajuan wali (alur 8): Sakit atau Izin. Nilainya sama dengan status absensi yang diisi saat diterima.
 */
enum JenisPengajuanIzin: string
{
    case Sakit = 'sakit';
    case Izin = 'izin';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Sakit => 'Sakit',
            self::Izin => 'Izin',
        };
    }

    /**
     * Status absensi yang diisi saat pengajuan diterima.
     */
    public function statusAbsensi(): StatusAbsensi
    {
        return StatusAbsensi::from($this->value);
    }

    /**
     * Pilihan untuk isian: nilai ke nama.
     *
     * @return array<string, string>
     */
    public static function pilihan(): array
    {
        return array_column(array_map(fn (self $j): array => [$j->value, $j->label()], self::cases()), 1, 0);
    }
}
