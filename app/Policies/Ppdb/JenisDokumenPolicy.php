<?php

namespace App\Policies\Ppdb;

use App\Models\Ppdb\JenisDokumen;
use App\Models\Sistem\Akun;

/**
 * Jenis dokumen PPDB: dilihat pemegang izin PPDB, dikelola dengan `ppdb.periode` (alur 1; spec 4.1).
 */
class JenisDokumenPolicy
{
    /**
     * Membuka daftar jenis dokumen.
     */
    public function viewAny(Akun $akun): bool
    {
        return PeriodePpdbPolicy::bolehMelihat($akun);
    }

    /**
     * Melihat satu jenis dokumen.
     */
    public function view(Akun $akun, JenisDokumen $jenis): bool
    {
        return PeriodePpdbPolicy::bolehMelihat($akun);
    }

    /**
     * Menambah jenis dokumen.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('ppdb.periode');
    }

    /**
     * Mengubah nama atau keadaan aktif.
     */
    public function update(Akun $akun, JenisDokumen $jenis): bool
    {
        return $akun->can('ppdb.periode');
    }

    /**
     * Menghapus jenis buatan Operator yang belum pernah dipakai.
     */
    public function delete(Akun $akun, JenisDokumen $jenis): bool
    {
        return $akun->can('ppdb.periode') && ! $jenis->bawaan() && ! $jenis->sudahDipakai();
    }
}
