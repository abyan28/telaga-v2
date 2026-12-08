<?php

namespace App\Policies\Absensi;

use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Sistem\Akun;

/**
 * Jenis ketidakhadiran diatur pemegang `absensi_pegawai.atur` (bawaan hanya Admin).
 */
class JenisKetidakhadiranPolicy
{
    /**
     * Membuka daftar jenis.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('absensi_pegawai.atur');
    }

    /**
     * Menambah jenis.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('absensi_pegawai.atur');
    }

    /**
     * Mengubah jenis.
     */
    public function update(Akun $akun, JenisKetidakhadiran $jenis): bool
    {
        return $akun->can('absensi_pegawai.atur');
    }

    /**
     * Menghapus jenis yang belum dipakai.
     */
    public function delete(Akun $akun, JenisKetidakhadiran $jenis): bool
    {
        return $akun->can('absensi_pegawai.atur') && ! $jenis->sudahDipakai();
    }
}
