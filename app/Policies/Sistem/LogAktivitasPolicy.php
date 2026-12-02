<?php

namespace App\Policies\Sistem;

use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;

/**
 * Log aktivitas hanya dapat dilihat, oleh pemegang izin log_aktivitas.lihat (Admin dan Kepala RA).
 * Tambah, ubah, dan hapus selalu ditolak: log hanya ditulis oleh sistem lewat CatatLog.
 */
class LogAktivitasPolicy
{
    /**
     * Membuka daftar log.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('log_aktivitas.lihat');
    }

    /**
     * Membuka rincian satu baris log.
     */
    public function view(Akun $akun, LogAktivitas $log): bool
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
    public function update(Akun $akun, LogAktivitas $log): bool
    {
        return false;
    }

    /**
     * Ditolak untuk semua orang.
     */
    public function delete(Akun $akun, LogAktivitas $log): bool
    {
        return false;
    }
}
