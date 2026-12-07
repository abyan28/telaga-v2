<?php

namespace App\Policies\Rapor;

use App\Models\Rapor\DaftarRapor;
use App\Models\Sistem\Akun;

/**
 * Daftar isian rapor (alur 1 dan 9): dilihat dan dikelola hanya pemegang `rapor.atur` (bawaannya Admin).
 */
class DaftarRaporPolicy
{
    /**
     * Membuka daftar isian.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('rapor.atur');
    }

    /**
     * Melihat satu isian.
     */
    public function view(Akun $akun, DaftarRapor $isi): bool
    {
        return $akun->can('rapor.atur');
    }

    /**
     * Menambah isian.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('rapor.atur');
    }

    /**
     * Mengubah atau menonaktifkan isian.
     */
    public function update(Akun $akun, DaftarRapor $isi): bool
    {
        return $akun->can('rapor.atur');
    }
}
