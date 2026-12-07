<?php

namespace App\Enums\Pengumuman;

/**
 * Sasaran pengumuman (alur 8).
 */
enum SasaranPengumuman: string
{
    case Semua = 'semua';
    case Tingkat = 'tingkat';
    case Kelas = 'kelas';
    case PendaftarPpdb = 'pendaftar_ppdb';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Semua => 'Semua wali',
            self::Tingkat => 'Per tingkat',
            self::Kelas => 'Per kelas',
            self::PendaftarPpdb => 'Pendaftar PPDB',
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
