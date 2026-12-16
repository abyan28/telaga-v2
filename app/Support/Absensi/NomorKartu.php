<?php

namespace App\Support\Absensi;

/**
 * Nomor seri kartu atau stiker NFC (alur 10). Web NFC memberi nomor seperti "04:a2:b3:c4:d5:e6:f7"; yang disimpan
 * heksadesimal huruf besar tanpa pemisah.
 */
class NomorKartu
{
    /** Panjang terpendek dan terpanjang nomor yang sah, dalam karakter. */
    public const PANJANG_MIN = 8;

    public const PANJANG_MAKS = 32;

    /**
     * Membuang spasi, titik dua, dan tanda hubung, lalu membesarkan huruf. Hasilnya belum tentu sah, lihat sah().
     */
    public static function normalkan(?string $nomor): string
    {
        return strtoupper(preg_replace('/[\s:\-]/', '', (string) $nomor) ?? '');
    }

    /**
     * Apakah nomor yang sudah dinormalkan sah: heksadesimal dengan panjang yang wajar.
     */
    public static function sah(string $nomor): bool
    {
        return preg_match('/^[0-9A-F]{'.self::PANJANG_MIN.','.self::PANJANG_MAKS.'}$/', $nomor) === 1;
    }

    /**
     * Empat karakter terakhir, satu-satunya bagian yang boleh tampil di layar dan log.
     */
    public static function akhiran(string $nomor): string
    {
        return substr($nomor, -4);
    }

    /**
     * Penulisan untuk layar: "Terdaftar (…A1B2)" atau "Belum ada".
     */
    public static function ringkas(?string $nomor): string
    {
        return blank($nomor) ? 'Belum ada' : 'Terdaftar (…'.self::akhiran($nomor).')';
    }
}
