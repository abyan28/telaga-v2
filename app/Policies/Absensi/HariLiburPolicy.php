<?php

namespace App\Policies\Absensi;

use App\Models\Absensi\HariLibur;
use App\Models\Sistem\Akun;

/**
 * Hari libur (alur 1 dan 8): dilihat pemegang `absensi.lihat` atau `absensi.hari_libur`, dikelola dengan `absensi.hari_libur`.
 */
class HariLiburPolicy
{
    /**
     * Membuka daftar hari libur.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('absensi.lihat') || $akun->can('absensi.hari_libur');
    }

    /**
     * Melihat satu hari libur.
     */
    public function view(Akun $akun, HariLibur $hariLibur): bool
    {
        return $this->viewAny($akun);
    }

    /**
     * Menambah hari libur.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('absensi.hari_libur');
    }

    /**
     * Mengubah hari libur.
     */
    public function update(Akun $akun, HariLibur $hariLibur): bool
    {
        return $akun->can('absensi.hari_libur');
    }

    /**
     * Menghapus hari libur.
     */
    public function delete(Akun $akun, HariLibur $hariLibur): bool
    {
        return $akun->can('absensi.hari_libur');
    }
}
