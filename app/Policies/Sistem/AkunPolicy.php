<?php

namespace App\Policies\Sistem;

use App\Models\Sistem\Akun;

/**
 * Akun guru dan staf dikelola pemegang izin akun_staf.kelola (bawaan Admin, alur 1 dan 3).
 * Akun yang hanya berperan Wali bukan akun staf: pengelolaannya memakai izin akun_wali.kelola (Task 2.4).
 * Aturan keadaan (status, akun sendiri, Admin terakhir) ada di action, karena pesannya perlu jelas.
 */
class AkunPolicy
{
    /**
     * Membuka daftar akun staf.
     */
    public function viewAny(Akun $pelaku): bool
    {
        return $pelaku->can('akun_staf.kelola');
    }

    /**
     * Melihat satu akun staf.
     */
    public function view(Akun $pelaku, Akun $akun): bool
    {
        return $this->update($pelaku, $akun);
    }

    /**
     * Menambah akun staf.
     */
    public function create(Akun $pelaku): bool
    {
        return $pelaku->can('akun_staf.kelola');
    }

    /**
     * Mengubah dan menindak (nonaktifkan, aktifkan kembali, kirim tautan) akun staf. Akun hanya-Wali ditolak.
     */
    public function update(Akun $pelaku, Akun $akun): bool
    {
        return $pelaku->can('akun_staf.kelola') && $akun->punyaPeranStaf();
    }
}
