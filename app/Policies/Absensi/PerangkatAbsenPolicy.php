<?php

namespace App\Policies\Absensi;

use App\Models\Absensi\PerangkatAbsen;
use App\Models\Sistem\Akun;

/**
 * Perangkat absensi diatur pemegang `absensi_pegawai.atur` (bawaan hanya Admin). Perangkat tidak dihapus, hanya dinonaktifkan.
 */
class PerangkatAbsenPolicy
{
    /**
     * Membuka daftar perangkat.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('absensi_pegawai.atur');
    }

    /**
     * Menambah perangkat.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('absensi_pegawai.atur');
    }

    /**
     * Mengubah atau menonaktifkan perangkat.
     */
    public function update(Akun $akun, PerangkatAbsen $perangkat): bool
    {
        return $akun->can('absensi_pegawai.atur');
    }

    /**
     * Perangkat tidak dihapus.
     */
    public function delete(Akun $akun, PerangkatAbsen $perangkat): bool
    {
        return false;
    }
}
