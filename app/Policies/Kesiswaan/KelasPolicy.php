<?php

namespace App\Policies\Kesiswaan;

use App\Models\Kesiswaan\Kelas;
use App\Models\Sistem\Akun;

/**
 * Kelas: melihat dengan izin akademik.lihat atau akademik.kelola, mengubah dengan akademik.kelola,
 * selama tahun ajarannya belum Selesai (alur 1 dan 4).
 */
class KelasPolicy
{
    /**
     * Membuka daftar kelas.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('akademik.lihat') || $akun->can('akademik.kelola');
    }

    /**
     * Melihat satu kelas.
     */
    public function view(Akun $akun, Kelas $kelas): bool
    {
        return $this->viewAny($akun);
    }

    /**
     * Menambah kelas.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('akademik.kelola');
    }

    /**
     * Mengubah kelas di tahun ajaran yang belum Selesai.
     */
    public function update(Akun $akun, Kelas $kelas): bool
    {
        return $akun->can('akademik.kelola') && ! $kelas->tahunAjaran->terkunci();
    }

    /**
     * Menghapus kelas yang belum pernah dipakai di tahun ajaran yang belum Selesai.
     */
    public function delete(Akun $akun, Kelas $kelas): bool
    {
        return $this->update($akun, $kelas) && ! $kelas->punyaRiwayat();
    }
}
