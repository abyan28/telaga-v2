<?php

namespace App\Policies;

use App\Models\Dokumen;
use App\Models\Pengguna;
use App\Support\Rbac\RoleBawaan;

/**
 * Akses dokumen: pemilik (pengunggah pertama), atau izin dengan lingkup `semua`.
 * Lingkup `kelas`/`anak` untuk dokumen siswa membutuhkan relasi konteks (dokumen_siswa, dst.)
 * yang ditambahkan bersama modul terkait (BR-DOK-004); sampai itu ada, lingkup tersebut tidak memberi akses.
 */
class DokumenPolicy
{
    public function view(Pengguna $pengguna, Dokumen $dokumen): bool
    {
        return $dokumen->id_pengguna_pemilik === $pengguna->getKey()
            || $pengguna->lingkupIzin('dokumen.dokumen.lihat') === 'semua';
    }

    public function tambahVersi(Pengguna $pengguna, Dokumen $dokumen): bool
    {
        if (! $pengguna->punyaIzin('dokumen.dokumen.unggah')) {
            return false;
        }

        return $dokumen->id_pengguna_pemilik === $pengguna->getKey()
            || $pengguna->lingkupIzin('dokumen.dokumen.unggah') === 'semua';
    }

    /**
     * Bendahara hanya memverifikasi bukti pembayaran (matriks: "S: bukti pembayaran").
     */
    public function verifikasi(Pengguna $pengguna, Dokumen $dokumen): bool
    {
        if ($pengguna->lingkupIzin('dokumen.versi.verifikasi') !== 'semua') {
            return false;
        }

        $penuh = $pengguna->punyaRole(RoleBawaan::ADMIN_UTAMA) || $pengguna->punyaRole(RoleBawaan::ADMIN_SEKOLAH);

        return $penuh || $dokumen->jenis->kode === 'bukti_pembayaran';
    }
}
