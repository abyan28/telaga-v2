<?php

namespace App\Enums\Absensi;

/**
 * Status kehadiran seorang murid pada satu tanggal (alur 8). Belum diisi bukan status: itu keadaan tanpa catatan.
 */
enum StatusAbsensi: string
{
    case Hadir = 'hadir';
    case Sakit = 'sakit';
    case Izin = 'izin';
    case Alpa = 'alpa';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::Sakit => 'Sakit',
            self::Izin => 'Izin',
            self::Alpa => 'Alpa',
        };
    }

    /**
     * Pilihan untuk isian: nilai ke nama.
     *
     * @return array<string, string>
     */
    public static function pilihan(): array
    {
        return array_column(array_map(fn (self $s): array => [$s->value, $s->label()], self::cases()), 1, 0);
    }
}
