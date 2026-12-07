<?php

namespace App\Policies\Rapor;

use App\Models\Rapor\ButirCapaian;
use App\Models\Sistem\Akun;

/**
 * Butir capaian rapor (alur 1 dan 9): dilihat dan dikelola hanya pemegang `rapor.atur` (bawaannya Admin).
 */
class ButirCapaianPolicy
{
    /**
     * Membuka daftar butir.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('rapor.atur');
    }

    /**
     * Melihat satu butir.
     */
    public function view(Akun $akun, ButirCapaian $butir): bool
    {
        return $akun->can('rapor.atur');
    }

    /**
     * Menambah butir.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('rapor.atur');
    }

    /**
     * Mengubah atau menonaktifkan butir.
     */
    public function update(Akun $akun, ButirCapaian $butir): bool
    {
        return $akun->can('rapor.atur');
    }
}
