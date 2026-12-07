<?php

namespace App\Policies\Rapor;

use App\Models\Rapor\ButirHafalan;
use App\Models\Sistem\Akun;

/**
 * Butir hafalan (alur 9, Rapor hafalan): dilihat dan dikelola hanya pemegang `rapor.atur`.
 */
class ButirHafalanPolicy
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
    public function view(Akun $akun, ButirHafalan $butir): bool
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
    public function update(Akun $akun, ButirHafalan $butir): bool
    {
        return $akun->can('rapor.atur');
    }
}
