<?php

namespace App\Policies\Keuangan;

use App\Enums\Sistem\Izin;
use App\Models\Keuangan\Tabungan;
use App\Models\Sistem\Akun;

/**
 * Tabungan (alur 1 dan 7): saldo dilihat pemegang `tabungan.lihat` (semua murid) atau wali kelas dengan
 * `tabungan.lihat_kelas` (murid kelasnya). Saldo tidak pernah diubah langsung, hanya lewat mutasi.
 */
class TabunganPolicy
{
    /**
     * Membuka halaman Saldo Tabungan.
     */
    public static function bolehMelihat(Akun $akun): bool
    {
        return $akun->lingkupIzin(Izin::TabunganLihatKelas) !== null;
    }

    /**
     * Membuka daftar saldo.
     */
    public function viewAny(Akun $akun): bool
    {
        return self::bolehMelihat($akun);
    }

    /**
     * Rekening tidak dibuat dari halaman; dibuat otomatis saat pertama dibutuhkan.
     */
    public function create(Akun $akun): bool
    {
        return false;
    }

    /**
     * Saldo tidak diubah langsung.
     */
    public function update(Akun $akun, Tabungan $tabungan): bool
    {
        return false;
    }

    /**
     * Rekening tidak dihapus.
     */
    public function delete(Akun $akun, Tabungan $tabungan): bool
    {
        return false;
    }
}
