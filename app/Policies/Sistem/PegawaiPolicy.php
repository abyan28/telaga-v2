<?php

namespace App\Policies\Sistem;

use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;

/**
 * Pegawai dikelola pemegang izin pegawai.kelola (bawaan Operator dan Admin, alur 10). Pegawai boleh tanpa akun, tetapi
 * akun yang dihubungkan harus berperan guru atau staf: akun yang hanya berperan Wali tidak boleh punya pegawai.
 */
class PegawaiPolicy
{
    /**
     * Membuka daftar dan rincian pegawai.
     */
    public function viewAny(Akun $pelaku): bool
    {
        return $pelaku->can('pegawai.kelola');
    }

    /**
     * Membuka rincian satu pegawai.
     */
    public function view(Akun $pelaku, Pegawai $pegawai): bool
    {
        return $pelaku->can('pegawai.kelola');
    }

    /**
     * Menambah pegawai baru.
     */
    public function create(Akun $pelaku): bool
    {
        return $pelaku->can('pegawai.kelola');
    }

    /**
     * Mengubah data satu pegawai.
     */
    public function update(Akun $pelaku, Pegawai $pegawai): bool
    {
        return $pelaku->can('pegawai.kelola');
    }

    /**
     * Menghubungkan pegawai ke satu akun. Akun hanya-Wali ditolak.
     */
    public function hubungkan(Akun $pelaku, Akun $akun): bool
    {
        return $pelaku->can('pegawai.kelola') && $akun->punyaPeranStaf();
    }
}
