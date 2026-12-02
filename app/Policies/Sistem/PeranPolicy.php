<?php

namespace App\Policies\Sistem;

use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;

/**
 * Peran dan izin hanya diatur Admin (alur 1). Ini tidak menjadi izin yang dapat
 * dicentang, karena pemegangnya dapat memberi dirinya sendiri semua izin.
 */
class PeranPolicy
{
    /**
     * Melihat daftar peran dan izinnya.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->adalahAdmin();
    }

    /**
     * Membuat peran baru.
     */
    public function create(Akun $akun): bool
    {
        return $akun->adalahAdmin();
    }

    /**
     * Mengubah nama dan izin peran. Peran yang dikunci (Admin, Wali) tidak dapat diubah.
     */
    public function update(Akun $akun, Peran $peran): bool
    {
        return $akun->adalahAdmin() && ! $peran->dikunci;
    }

    /**
     * Menghapus peran. Peran yang dikunci atau masih dipegang akun tidak dapat dihapus.
     */
    public function delete(Akun $akun, Peran $peran): bool
    {
        return $akun->adalahAdmin() && ! $peran->dikunci && ! $peran->akun()->exists();
    }

    /**
     * Memberikan atau melepas peran pada akun.
     */
    public function berikan(Akun $akun): bool
    {
        return $akun->adalahAdmin();
    }
}
