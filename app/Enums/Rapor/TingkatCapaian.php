<?php

namespace App\Enums\Rapor;

/**
 * Tingkat ketercapaian butir capaian (alur 9). Tetap, sehingga ditulis di kode dan bukan di tabel (db daftar_rapor).
 */
enum TingkatCapaian: string
{
    case BelumBerkembang = 'bb';
    case MulaiBerkembang = 'mb';
    case BerkembangSesuaiHarapan = 'bsh';
    case BerkembangSangatBaik = 'bsb';

    /**
     * Nama lengkap yang tertulis di rapor.
     */
    public function label(): string
    {
        return match ($this) {
            self::BelumBerkembang => 'Belum Berkembang',
            self::MulaiBerkembang => 'Mulai Berkembang',
            self::BerkembangSesuaiHarapan => 'Berkembang Sesuai Harapan',
            self::BerkembangSangatBaik => 'Berkembang Sangat Baik',
        };
    }

    /**
     * Singkatan BB, MB, BSH, atau BSB.
     */
    public function singkatan(): string
    {
        return strtoupper($this->value);
    }

    /**
     * Pilihan bersingkatan untuk tombol pilih yang ringkas di ponsel: nilai ke BB, MB, BSH, atau BSB.
     *
     * @return array<string, string>
     */
    public static function pilihanSingkat(): array
    {
        return array_column(array_map(fn (self $s): array => [$s->value, $s->singkatan()], self::cases()), 1, 0);
    }

    /**
     * Pilihan untuk isian: nilai ke nama lengkap.
     *
     * @return array<string, string>
     */
    public static function pilihan(): array
    {
        return array_column(array_map(fn (self $s): array => [$s->value, $s->label()], self::cases()), 1, 0);
    }
}
