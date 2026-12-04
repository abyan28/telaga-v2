<?php

namespace App\Policies\Ppdb;

use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;

/**
 * Batas data pendaftaran PPDB (alur 1 dan 5): pendaftar hanya melihat dan mengubah pendaftarannya sendiri. Staf melihat
 * dengan `ppdb.lihat` dan mengisi atas nama wali dengan `ppdb.daftarkan`.
 */
class PendaftaranPolicy
{
    /**
     * Pendaftar sendiri atau pemegang izin lihat PPDB.
     */
    public function view(Akun $akun, Pendaftaran $pendaftaran): bool
    {
        return $pendaftaran->akun_id === $akun->id || $akun->can('ppdb.lihat');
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
