<?php

namespace App\Policies\Kesiswaan;

use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;

/**
 * Tahun ajaran: melihat dengan izin akademik.lihat atau akademik.kelola, mengubah dengan akademik.kelola (alur 1 dan 4).
 * Tahun yang Selesai tidak dapat diubah, dan hanya tahun Disiapkan yang dapat diaktifkan atau dihapus.
 */
class TahunAjaranPolicy
{
    /**
     * Membuka daftar tahun ajaran.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('akademik.lihat') || $akun->can('akademik.kelola');
    }

    /**
     * Melihat satu tahun ajaran.
     */
    public function view(Akun $akun, TahunAjaran $tahun): bool
    {
        return $this->viewAny($akun);
    }

    /**
     * Menambah tahun ajaran.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('akademik.kelola');
    }

    /**
     * Mengubah tahun ajaran yang belum Selesai.
     */
    public function update(Akun $akun, TahunAjaran $tahun): bool
    {
        return $akun->can('akademik.kelola') && ! $tahun->terkunci();
    }

    /**
     * Mengaktifkan tahun ajaran yang Disiapkan.
     */
    public function activate(Akun $akun, TahunAjaran $tahun): bool
    {
        return $akun->can('akademik.kelola') && $tahun->status === StatusTahunAjaran::Disiapkan;
    }

    /**
     * Menghapus tahun ajaran yang Disiapkan.
     */
    public function delete(Akun $akun, TahunAjaran $tahun): bool
    {
        return $akun->can('akademik.kelola') && $tahun->status === StatusTahunAjaran::Disiapkan;
    }
}
