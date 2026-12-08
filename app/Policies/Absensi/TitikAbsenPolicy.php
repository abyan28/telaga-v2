<?php

namespace App\Policies\Absensi;

use App\Models\Absensi\TitikAbsen;
use App\Models\Sistem\Akun;

/**
 * Titik lokasi absen diatur pemegang `absensi_pegawai.atur` (bawaan hanya Admin).
 */
class TitikAbsenPolicy
{
    /**
     * Membuka daftar titik.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('absensi_pegawai.atur');
    }

    /**
     * Menambah titik.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('absensi_pegawai.atur');
    }

    /**
     * Mengubah titik.
     */
    public function update(Akun $akun, TitikAbsen $titik): bool
    {
        return $akun->can('absensi_pegawai.atur');
    }

    /**
     * Menghapus titik yang belum dipakai.
     */
    public function delete(Akun $akun, TitikAbsen $titik): bool
    {
        return $akun->can('absensi_pegawai.atur') && ! $titik->sudahDipakai();
    }
}
