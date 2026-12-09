<?php

namespace App\Support;

/**
 * Pemisahan alamat landing page dan sistem (Task 11.10; docs/arsitektur.md, Alamat landing dan sistem). Alamat sistem
 * adalah `APP_URL`, alamat landing dibaca dari `LANDING_URL`. Jika `LANDING_URL` kosong, seluruh aplikasi satu alamat
 * (lokal dan situs uji) dan semua pembantu di sini mengembalikan alamat relatif atau null.
 */
class AlamatSitus
{
    /**
     * Apakah landing page dan sistem dipisah ke dua host.
     */
    public static function terpisah(): bool
    {
        return self::hostLanding() !== null && self::hostSistem() !== null && self::hostLanding() !== self::hostSistem();
    }

    /**
     * Host landing page (misalnya `alkautsarceria.sch.id`), atau null jika tidak dipisah.
     */
    public static function hostLanding(): ?string
    {
        return self::host((string) config('telaga.alamat_landing'));
    }

    /**
     * Host sistem dari `APP_URL` (misalnya `telaga.alkautsarceria.sch.id`), atau null jika `APP_URL` tidak punya host.
     */
    public static function hostSistem(): ?string
    {
        return self::host((string) config('app.url'));
    }

    /**
     * Alamat lengkap ke satu jalur di landing page. Tanpa pemisahan: alamat jalur itu di host yang sedang dibuka.
     */
    public static function urlLanding(string $jalur = '/'): string
    {
        return self::gabung((string) config('telaga.alamat_landing'), $jalur, self::terpisah());
    }

    /**
     * Alamat lengkap ke satu jalur di sistem. Tanpa pemisahan: alamat jalur itu di host yang sedang dibuka.
     */
    public static function urlSistem(string $jalur = '/'): string
    {
        return self::gabung((string) config('app.url'), $jalur, self::terpisah());
    }

    /**
     * Apakah jalur milik landing page (halaman beranda, berita, dan isinya). Selain itu milik sistem.
     */
    public static function jalurLanding(string $jalur): bool
    {
        $jalur = '/'.ltrim($jalur, '/');

        return $jalur === '/' || $jalur === '/berita' || str_starts_with($jalur, '/berita/');
    }

    /**
     * Host dari sebuah alamat lengkap, huruf kecil, atau null jika kosong atau tidak valid.
     */
    private static function host(string $alamat): ?string
    {
        $host = parse_url(trim($alamat), PHP_URL_HOST);

        return is_string($host) && $host !== '' ? strtolower($host) : null;
    }

    /**
     * Menyambung alamat dasar dan jalur. Bila `$mutlak` salah, jalur dipasang pada host yang sedang dibuka.
     */
    private static function gabung(string $dasar, string $jalur, bool $mutlak): string
    {
        $jalur = '/'.ltrim($jalur, '/');

        return $mutlak ? rtrim(trim($dasar), '/').$jalur : url($jalur);
    }
}
