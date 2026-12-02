<?php

namespace App\Policies\Kesiswaan;

use App\Models\Kesiswaan\PenugasanGuru;
use App\Models\Sistem\Akun;

/**
 * Penugasan guru: melihat dengan izin akademik.lihat atau akademik.kelola, mengubah dengan akademik.kelola,
 * selama tahun ajaran kelasnya belum Selesai (alur 1 dan 4).
 */
class PenugasanGuruPolicy
{
    /**
     * Membuka daftar penugasan guru.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('akademik.lihat') || $akun->can('akademik.kelola');
    }

    /**
     * Melihat satu penugasan.
     */
    public function view(Akun $akun, PenugasanGuru $penugasan): bool
    {
        return $this->viewAny($akun);
    }

    /**
     * Menambah penugasan.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('akademik.kelola');
    }

    /**
     * Mengubah penugasan di tahun ajaran yang belum Selesai.
     */
    public function update(Akun $akun, PenugasanGuru $penugasan): bool
    {
        return $akun->can('akademik.kelola') && ! $penugasan->kelas->tahunAjaran->terkunci();
    }

    /**
     * Menghapus penugasan di tahun ajaran yang belum Selesai.
     */
    public function delete(Akun $akun, PenugasanGuru $penugasan): bool
    {
        return $this->update($akun, $penugasan);
    }
}
