<?php

namespace App\Policies\Sistem;

use App\Models\Sistem\Akun;

/**
 * Profil pegawai dikelola pemegang izin pegawai.kelola (bawaan Operator dan Admin, alur 10). Profil hanya ada untuk
 * akun guru dan staf: akun yang hanya berperan Wali tidak punya profil pegawai.
 */
class ProfilPegawaiPolicy
{
    /**
     * Membuka daftar profil pegawai.
     */
    public function viewAny(Akun $pelaku): bool
    {
        return $pelaku->can('pegawai.kelola');
    }

    /**
     * Membuat atau mengubah profil milik satu akun. Akun hanya-Wali ditolak.
     */
    public function simpan(Akun $pelaku, Akun $pemilik): bool
    {
        return $pelaku->can('pegawai.kelola') && $pemilik->punyaPeranStaf();
    }
}
