<?php

namespace App\Policies\Absensi;

use App\Enums\Absensi\StatusPengajuanIzin;
use App\Models\Absensi\PengajuanKetidakhadiran;
use App\Models\Sistem\Akun;

/**
 * Pengajuan ketidakhadiran pegawai (alur 10): pegawai wajib absen melihat dan mengelola miliknya sendiri; pemegang izin
 * lihat atau proses melihat semua; hanya pemroses yang menerima atau menolak.
 */
class PengajuanKetidakhadiranPolicy
{
    /**
     * Membuka daftar.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->wajib_absen || self::melihatSemua($akun);
    }

    /**
     * Melihat satu pengajuan.
     */
    public function view(Akun $akun, PengajuanKetidakhadiran $pengajuan): bool
    {
        return $pengajuan->akun_id === $akun->id || self::melihatSemua($akun);
    }

    /**
     * Mengajukan.
     */
    public function create(Akun $akun): bool
    {
        // Akun yang belum dibaca ulang dari database belum punya nilai bawaannya.
        return (bool) $akun->wajib_absen;
    }

    /**
     * Mengunggah bukti atau membatalkan pengajuan sendiri yang masih Diajukan.
     */
    public function kelola(Akun $akun, PengajuanKetidakhadiran $pengajuan): bool
    {
        return $pengajuan->akun_id === $akun->id && $pengajuan->status === StatusPengajuanIzin::Diajukan;
    }

    /**
     * Menerima atau menolak pengajuan yang masih Diajukan.
     */
    public function proses(Akun $akun, PengajuanKetidakhadiran $pengajuan): bool
    {
        return $akun->can('absensi_pegawai.proses_pengajuan') && $pengajuan->status === StatusPengajuanIzin::Diajukan;
    }

    /**
     * Apakah akun melihat pengajuan semua pegawai.
     */
    public static function melihatSemua(Akun $akun): bool
    {
        return $akun->can('absensi_pegawai.lihat') || $akun->can('absensi_pegawai.proses_pengajuan');
    }
}
