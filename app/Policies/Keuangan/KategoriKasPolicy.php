<?php

namespace App\Policies\Keuangan;

use App\Models\Keuangan\KategoriKas;
use App\Models\Sistem\Akun;

/**
 * Kategori kas (alur 1 dan 7): melihat dengan izin kas mana pun, mengatur kategori manual dengan `kas.atur`.
 * Kategori otomatis tidak dapat diubah, dinonaktifkan, atau dihapus.
 */
class KategoriKasPolicy
{
    /**
     * Membuka daftar kategori.
     */
    public function viewAny(Akun $akun): bool
    {
        return TransaksiKasPolicy::bolehMelihat($akun);
    }

    /**
     * Melihat satu kategori.
     */
    public function view(Akun $akun, KategoriKas $kategori): bool
    {
        return TransaksiKasPolicy::bolehMelihat($akun);
    }

    /**
     * Menambah kategori.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('kas.atur');
    }

    /**
     * Mengubah atau mengaktifkan kategori manual.
     */
    public function update(Akun $akun, KategoriKas $kategori): bool
    {
        return $akun->can('kas.atur') && ! $kategori->otomatis();
    }

    /**
     * Menghapus kategori manual.
     */
    public function delete(Akun $akun, KategoriKas $kategori): bool
    {
        return $akun->can('kas.atur') && ! $kategori->otomatis();
    }
}
