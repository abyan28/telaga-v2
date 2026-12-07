<?php

namespace App\Policies\Ppdb;

use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;

/**
 * Batas data pendaftaran PPDB (alur 1 dan 5): pendaftar hanya melihat dan mengubah pendaftarannya sendiri. Staf melihat
 * dengan `ppdb.lihat` atau `ppdb.terima`, memeriksa dan memutuskan dengan `ppdb.terima`, dan mengisi atas nama wali
 * dengan `ppdb.daftarkan`.
 */
class PendaftaranPolicy
{
    /**
     * Apakah akun staf boleh membuka halaman Pendaftaran (spec 4.3).
     */
    public static function bolehMelihat(Akun $akun): bool
    {
        return $akun->can('ppdb.lihat') || $akun->can('ppdb.terima');
    }

    /**
     * Membuka daftar pendaftaran di panel staf.
     */
    public function viewAny(Akun $akun): bool
    {
        return self::bolehMelihat($akun);
    }

    /**
     * Pendaftar sendiri atau pemegang izin lihat atau periksa PPDB.
     */
    public function view(Akun $akun, Pendaftaran $pendaftaran): bool
    {
        return $pendaftaran->akun_id === $akun->id || self::bolehMelihat($akun);
    }

    /**
     * Memeriksa dokumen dan memutuskan pendaftaran.
     */
    public function periksa(Akun $akun, Pendaftaran $pendaftaran): bool
    {
        return $akun->can('ppdb.terima');
    }

    /**
     * Mengubah isian, mengunggah dokumen, dan mengirim: hanya saat Draf atau Perlu perbaikan, oleh pendaftar sendiri
     * atau pemegang izin daftarkan.
     */
    public function update(Akun $akun, Pendaftaran $pendaftaran): bool
    {
        return in_array($pendaftaran->status, [StatusPendaftaran::Draf, StatusPendaftaran::PerluPerbaikan], true)
            && ($pendaftaran->akun_id === $akun->id || $akun->can('ppdb.daftarkan'));
    }

    /**
     * Operator membetulkan isian formulir langsung (keputusan pemilik projek, 2026-12-07): hanya pemegang izin daftarkan,
     * dan hanya saat Dikirim atau Perlu perbaikan. Setelah Diterima, pembetulan dilakukan di data murid.
     */
    public function betulkan(Akun $akun, Pendaftaran $pendaftaran): bool
    {
        return $akun->can('ppdb.daftarkan')
            && in_array($pendaftaran->status, [StatusPendaftaran::Dikirim, StatusPendaftaran::PerluPerbaikan], true);
    }

    /**
     * Menghapus draf PPDB yang belum pernah dikirim, oleh pendaftar sendiri.
     */
    public function delete(Akun $akun, Pendaftaran $pendaftaran): bool
    {
        return $pendaftaran->akun_id === $akun->id
            && $pendaftaran->status === StatusPendaftaran::Draf
            && $pendaftaran->jenis === JenisPendaftaran::Ppdb
            && $pendaftaran->nomor === null;
    }
}
