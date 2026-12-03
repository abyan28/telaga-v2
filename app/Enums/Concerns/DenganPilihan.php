<?php

namespace App\Enums\Concerns;

/**
 * Pembantu enum pilihan isian: daftar kode ke label untuk dropdown, daftar kode untuk validasi,
 * dan pencarian dari label yang diketik (misalnya dari kolom Excel).
 */
trait DenganPilihan
{
    /**
     * Semua pilihan sebagai pasangan kode dan label, untuk dropdown.
     *
     * @return array<string, string>
     */
    public static function pilihan(): array
    {
        $hasil = [];

        foreach (self::cases() as $kasus) {
            $hasil[$kasus->value] = $kasus->label();
        }

        return $hasil;
    }

    /**
     * Semua kode, untuk aturan validasi `in`.
     *
     * @return list<string>
     */
    public static function kode(): array
    {
        return array_map(fn (self $kasus): string => $kasus->value, self::cases());
    }

    /**
     * Mencari pilihan dari teks yang diketik: label atau kode, tanpa membedakan huruf besar dan kecil.
     * Hasilnya null jika tidak ada yang cocok.
     */
    public static function dariTeks(?string $teks): ?self
    {
        $teks = mb_strtolower(trim((string) $teks));

        if ($teks === '') {
            return null;
        }

        foreach (self::cases() as $kasus) {
            if (mb_strtolower($kasus->label()) === $teks || mb_strtolower((string) $kasus->value) === $teks) {
                return $kasus;
            }
        }

        return null;
    }

    /**
     * Label dari kode yang tersimpan. Kode yang tidak dikenal ditampilkan apa adanya.
     */
    public static function labelDari(?string $kode): ?string
    {
        if ($kode === null || $kode === '') {
            return null;
        }

        return self::tryFrom($kode)?->label() ?? $kode;
    }
}
