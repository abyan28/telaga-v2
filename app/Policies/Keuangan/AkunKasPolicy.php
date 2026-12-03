<?php

namespace App\Policies\Keuangan;

use App\Models\Keuangan\AkunKas;
use App\Models\Sistem\Akun;

/**
 * Akun kas (alur 1 dan 7): melihat dengan izin kas mana pun, menambah, mengubah, mengaktifkan, dan menghapus dengan
 * `kas.atur`. Syarat ubah, nonaktif, dan hapus diperiksa action.
 */
class AkunKasPolicy
{
    /**
     * Membuka daftar akun kas.
     */
    public function viewAny(Akun $akun): bool
    {
        return TransaksiKasPolicy::bolehMelihat($akun);
    }

    /**
     * Melihat satu akun.
     */
    public function view(Akun $akun, AkunKas $akunKas): bool
    {
        return TransaksiKasPolicy::bolehMelihat($akun);
    }

    /**
     * Menambah akun.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('kas.atur');
    }

    /**
     * Mengubah atau mengaktifkan akun.
     */
    public function update(Akun $akun, AkunKas $akunKas): bool
    {
        return $akun->can('kas.atur');
    }

    /**
     * Menghapus akun yang belum dipakai.
     */
    public function delete(Akun $akun, AkunKas $akunKas): bool
    {
        return $akun->can('kas.atur');
    }
}
