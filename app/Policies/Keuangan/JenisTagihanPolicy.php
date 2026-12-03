<?php

namespace App\Policies\Keuangan;

use App\Models\Keuangan\JenisTagihan;
use App\Models\Sistem\Akun;

/**
 * Jenis tagihan: dilihat pemegang izin tagihan, dikelola dengan `tagihan.kelola` (alur 1).
 */
class JenisTagihanPolicy
{
    /**
     * Membuka daftar jenis tagihan.
     */
    public function viewAny(Akun $akun): bool
    {
        return TagihanPolicy::bolehMelihat($akun);
    }

    /**
     * Melihat satu jenis tagihan.
     */
    public function view(Akun $akun, JenisTagihan $jenis): bool
    {
        return TagihanPolicy::bolehMelihat($akun);
    }

    /**
     * Menambah jenis tagihan.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('tagihan.kelola');
    }

    /**
     * Mengubah nama, sifat, atau nominal bawaan.
     */
    public function update(Akun $akun, JenisTagihan $jenis): bool
    {
        return $akun->can('tagihan.kelola');
    }

    /**
     * Menghapus jenis buatan Bendahara yang belum pernah dipakai.
     */
    public function delete(Akun $akun, JenisTagihan $jenis): bool
    {
        return $akun->can('tagihan.kelola') && ! $jenis->bawaan() && ! $jenis->sudahDipakai();
    }
}
