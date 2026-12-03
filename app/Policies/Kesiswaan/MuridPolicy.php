<?php

namespace App\Policies\Kesiswaan;

use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;

/**
 * Murid: melihat dengan izin murid.lihat (semua murid) atau murid.lihat_kelas (kelas yang diampu), dan mengubah
 * dengan murid.ubah (alur 1). Murid tidak dihapus: statusnya yang berubah (docs/database.md, Menghapus data).
 */
class MuridPolicy
{
    /**
     * Membuka daftar murid di panel staf.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('murid.lihat') || $akun->can('murid.lihat_kelas');
    }

    /**
     * Melihat satu murid, sesuai batas data akun (Murid::dapatDilihatOleh).
     */
    public function view(Akun $akun, Murid $murid): bool
    {
        return Murid::query()->dapatDilihatOleh($akun)->whereKey($murid->id)->exists();
    }

    /**
     * Menambah murid.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('murid.ubah');
    }

    /**
     * Mengubah biodata, status, dan penempatan murid.
     */
    public function update(Akun $akun, Murid $murid): bool
    {
        return $akun->can('murid.ubah');
    }
}
