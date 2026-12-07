<?php

namespace App\Enums\Rapor;

/**
 * Jenis isian di tabel `daftar_rapor` (alur 9, Butir capaian dan daftar isian).
 */
enum JenisDaftarRapor: string
{
    case AspekPancaCinta = 'aspek_panca_cinta';
    case PredikatPancaCinta = 'predikat_panca_cinta';
    case DimensiProfil = 'dimensi_profil';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::AspekPancaCinta => 'Aspek Panca Cinta',
            self::PredikatPancaCinta => 'Predikat Panca Cinta',
            self::DimensiProfil => 'Dimensi Profil Lulusan',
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
