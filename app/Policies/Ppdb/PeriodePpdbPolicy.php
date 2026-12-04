<?php

namespace App\Policies\Ppdb;

use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;

/**
 * Periode PPDB: dilihat dengan `ppdb.lihat` atau `ppdb.periode`, dikelola dengan `ppdb.periode` (alur 1; spec 4.1).
 */
class PeriodePpdbPolicy
{
    /**
     * Apakah akun boleh melihat halaman PPDB.
     */
    public static function bolehMelihat(Akun $akun): bool
    {
        return $akun->can('ppdb.lihat') || $akun->can('ppdb.periode');
    }

    /**
     * Membuka daftar periode.
     */
    public function viewAny(Akun $akun): bool
    {
        return self::bolehMelihat($akun);
    }

    /**
     * Melihat satu periode.
     */
    public function view(Akun $akun, PeriodePpdb $periode): bool
    {
        return self::bolehMelihat($akun);
    }

    /**
     * Menambah periode.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('ppdb.periode');
    }

    /**
     * Mengubah periode.
     */
    public function update(Akun $akun, PeriodePpdb $periode): bool
    {
        return $akun->can('ppdb.periode');
    }

    /**
     * Membuka periode Draf atau Ditutup yang tahun tujuannya belum Selesai.
     */
    public function open(Akun $akun, PeriodePpdb $periode): bool
    {
        return $akun->can('ppdb.periode')
            && $periode->status !== StatusPeriodePpdb::Dibuka
            && $periode->tahunAjaran->status !== StatusTahunAjaran::Selesai;
    }

    /**
     * Menutup periode Draf atau Dibuka.
     */
    public function close(Akun $akun, PeriodePpdb $periode): bool
    {
        return $akun->can('ppdb.periode') && $periode->status !== StatusPeriodePpdb::Ditutup;
    }

    /**
     * Menghapus periode yang belum punya pendaftaran.
     */
    public function delete(Akun $akun, PeriodePpdb $periode): bool
    {
        return $akun->can('ppdb.periode') && ! $periode->pendaftaran()->exists();
    }
}
