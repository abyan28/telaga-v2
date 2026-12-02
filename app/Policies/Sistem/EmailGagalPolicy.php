<?php

namespace App\Policies\Sistem;

use App\Models\Sistem\Akun;
use App\Models\Sistem\EmailGagal;

/**
 * Daftar email gagal hanya untuk pemegang izin email_gagal.kelola (bawaannya Admin).
 * Daftar ini hanya dibaca: tambah, ubah, dan hapus selalu ditolak. Kirim ulang punya action sendiri.
 */
class EmailGagalPolicy
{
    /**
     * Membuka daftar email gagal.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('email_gagal.kelola');
    }

    /**
     * Melihat satu email gagal.
     */
    public function view(Akun $akun, EmailGagal $email): bool
    {
        return $this->viewAny($akun);
    }

    /**
     * Ditolak untuk semua orang.
     */
    public function create(Akun $akun): bool
    {
        return false;
    }

    /**
     * Ditolak untuk semua orang.
     */
    public function update(Akun $akun, EmailGagal $email): bool
    {
        return false;
    }

    /**
     * Ditolak untuk semua orang.
     */
    public function delete(Akun $akun, EmailGagal $email): bool
    {
        return false;
    }
}
