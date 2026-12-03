<?php

namespace App\Policies\Keuangan;

use App\Models\Keuangan\Penagihan;
use App\Models\Sistem\Akun;

/**
 * Penagihan massal: dilihat pemegang izin tagihan, dibuat dengan `tagihan.kelola`. Tidak diubah atau dihapus;
 * tagihannya dibatalkan satu per satu.
 */
class PenagihanPolicy
{
    /**
     * Membuka daftar penagihan.
     */
    public function viewAny(Akun $akun): bool
    {
        return TagihanPolicy::bolehMelihat($akun);
    }

    /**
     * Melihat satu penagihan.
     */
    public function view(Akun $akun, Penagihan $penagihan): bool
    {
        return TagihanPolicy::bolehMelihat($akun);
    }

    /**
     * Membuat penagihan massal.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('tagihan.kelola');
    }

    /**
     * Penagihan tidak diubah setelah dibuat.
     */
    public function update(Akun $akun, Penagihan $penagihan): bool
    {
        return false;
    }

    /**
     * Penagihan tidak dihapus.
     */
    public function delete(Akun $akun, Penagihan $penagihan): bool
    {
        return false;
    }
}
