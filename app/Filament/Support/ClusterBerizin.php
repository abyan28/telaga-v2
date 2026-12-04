<?php

namespace App\Filament\Support;

/**
 * Untuk kelas Cluster panel staf: alamat akar kelompok menu (misalnya `/staf/pembayaran`) hanya terbuka jika ada
 * halaman di dalamnya yang boleh dibuka akun itu. Tanpa ini, peran tanpa izin melihat halaman kosong alih-alih 403.
 */
trait ClusterBerizin
{
    /**
     * Akar kelompok boleh dibuka jika minimal satu halaman di dalamnya boleh dibuka.
     */
    public static function canAccess(): bool
    {
        return static::canAccessClusteredComponents();
    }
}
