<?php

namespace App\Filament\Support;

use Filament\Notifications\Notification;

/**
 * Aturan durasi notifikasi panel staf (ui-ux bagian 4, Notifikasi): semua notifikasi hilang sendiri dan dapat ditutup (Filament selalu memberi tombol tutup).
 * Sukses memakai durasi bawaan Filament (6 detik), gagal dan peringatan 10 detik agar sempat dibaca, dan notifikasi
 * berisi daftar rinci yang perlu disalin atau dibaca pelan tetap terbuka sampai ditutup (`rinci()`).
 * Notifikasi gagal atau peringatan baru dibuat lewat kelas ini, supaya mengikuti aturan yang sama.
 */
class Notifikasi
{
    /** Lama notifikasi gagal dan peringatan tampil, dalam milidetik. */
    public const DURASI_GAGAL = 10_000;

    /**
     * Notifikasi gagal: merah, hilang sendiri setelah 10 detik.
     */
    public static function gagal(string $judul, ?string $isi = null): Notification
    {
        return self::lama(Notification::make()->danger()->title($judul)->body($isi));
    }

    /**
     * Notifikasi peringatan: kuning, hilang sendiri setelah 10 detik.
     */
    public static function peringatan(string $judul, ?string $isi = null): Notification
    {
        return self::lama(Notification::make()->warning()->title($judul)->body($isi));
    }

    /**
     * Memberi durasi gagal pada notifikasi yang sudah berstatus dari tempat lain (misalnya lewat `->when()`).
     */
    public static function lama(Notification $notifikasi): Notification
    {
        return $notifikasi->duration(self::DURASI_GAGAL);
    }

    /**
     * Notifikasi berisi daftar rinci (impor gagal, murid atau tagihan yang dilewati, pencairan sebagian gagal, tautan
     * yang harus disalin): tetap terbuka sampai ditutup pengguna.
     */
    public static function rinci(Notification $notifikasi): Notification
    {
        return $notifikasi->persistent();
    }
}
