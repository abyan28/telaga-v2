<?php

namespace App\Policies\Kesiswaan;

use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\LingkupData;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;

/**
 * Murid: melihat dengan izin murid.lihat (semua murid) atau murid.lihat_kelas (kelas yang diampu), mengubah biodata
 * dengan murid.ubah atau murid.ubah_kelas (wali kelas, murid kelasnya), dan mengelola status, NIS, penempatan, foto,
 * serta dokumen hanya dengan murid.ubah (alur 1). Murid tidak dihapus: statusnya yang berubah (docs/database.md, Menghapus data).
 */
class MuridPolicy
{
    /**
     * Membuka daftar murid di panel staf.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('murid.lihat') || $akun->can('murid.lihat_kelas');
    }

    /**
     * Melihat satu murid, sesuai batas data akun (Murid::dapatDilihatOleh).
     */
    public function view(Akun $akun, Murid $murid): bool
    {
        // Akun yang menjangkau semua murid tidak perlu ditanyakan ke database untuk setiap baris daftar.
        return $akun->lingkupIzin(Izin::MuridLihatKelas) === LingkupData::Semua
            || Murid::query()->dapatDilihatOleh($akun)->whereKey($murid->id)->exists();
    }

    /**
     * Menambah murid.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('murid.ubah');
    }

    /**
     * Mengisi data tambahan EMIS dari portal (spec 4A.3): hanya wali yang tertaut ke anak itu (`wali_murid`), dan hanya
     * selama anak berstatus Calon atau Aktif. Tidak memberi izin mengubah biodata.
     */
    public function isiDataTambahan(Akun $akun, Murid $murid): bool
    {
        return in_array($murid->status, [StatusMurid::Calon, StatusMurid::Aktif], true)
            && $akun->anak()->whereKey($murid->id)->exists();
    }

    /**
     * Melihat Kartu Keluarga dan akta kelahiran murid: mengikuti izin PPDB, sehingga Guru tidak melihatnya.
     */
    public function lihatDokumen(Akun $akun, Murid $murid): bool
    {
        return ($akun->can('ppdb.lihat') || $akun->can('ppdb.terima')) && $this->view($akun, $murid);
    }

    /**
     * Mengunggah atau mengganti dokumen murid: pengubah biodata yang juga boleh melihatnya.
     */
    public function unggahDokumen(Akun $akun, Murid $murid): bool
    {
        return $akun->can('murid.ubah') && $this->lihatDokumen($akun, $murid);
    }

    /**
     * Mengunduh Biodata (PDF) satu murid (Task 14.21): pemegang izin data lengkap yang boleh melihat murid itu. Guru
     * hanya untuk murid kelasnya, karena `view` membatasi data.
     */
    public function unduhBiodata(Akun $akun, Murid $murid): bool
    {
        return $akun->can('ekspor.data_lengkap') && $this->view($akun, $murid);
    }

    /**
     * Mengubah biodata murid (halaman Ubah Murid): pemegang `murid.ubah` untuk semua murid, atau wali kelas pemegang
     * `murid.ubah_kelas` untuk murid yang hari ini ditempatkan di kelas yang diwalikannya (Task 14.23).
     */
    public function update(Akun $akun, Murid $murid): bool
    {
        return match ($akun->lingkupIzin(Izin::MuridUbahKelas)) {
            LingkupData::Semua => true,
            LingkupData::Kelas => in_array($murid->id, $akun->muridKelasWali(), true),
            null => false,
        };
    }

    /**
     * Mengubah status, NIS, penempatan kelas, dan foto murid: hanya pemegang `murid.ubah`, juga bagi wali kelas
     * yang boleh mengubah biodata muridnya (Task 14.23).
     */
    public function kelola(Akun $akun, Murid $murid): bool
    {
        return $akun->can('murid.ubah');
    }
}
