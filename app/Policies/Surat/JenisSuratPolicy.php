<?php

namespace App\Policies\Surat;

use App\Models\Sistem\Akun;
use App\Models\Surat\JenisSurat;

/**
 * Jenis surat dan template diatur pemegang `surat.atur` (bawaan hanya Admin).
 */
class JenisSuratPolicy
{
    /**
     * Membuka daftar jenis surat.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('surat.atur');
    }

    /**
     * Menambah jenis surat.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('surat.atur');
    }

    /**
     * Mengubah jenis surat.
     */
    public function update(Akun $akun, JenisSurat $jenis): bool
    {
        return $akun->can('surat.atur');
    }

    /**
     * Menghapus jenis surat.
     */
    public function delete(Akun $akun, JenisSurat $jenis): bool
    {
        return $akun->can('surat.atur');
    }
}
