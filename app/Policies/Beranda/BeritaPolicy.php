<?php

namespace App\Policies\Beranda;

use App\Models\Beranda\Berita;
use App\Models\Sistem\Akun;

/**
 * Isi situs web dikelola pemegang `situs.kelola` (bawaan Operator).
 */
class BeritaPolicy
{
    /**
     * Membuka daftar.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('situs.kelola');
    }

    /**
     * Menambah.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('situs.kelola');
    }

    /**
     * Mengubah.
     */
    public function update(Akun $akun, Berita $data): bool
    {
        return $akun->can('situs.kelola');
    }

    /**
     * Menghapus.
     */
    public function delete(Akun $akun, Berita $data): bool
    {
        return $akun->can('situs.kelola');
    }
}
