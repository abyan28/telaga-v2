<?php

namespace App\Policies\Absensi;

use App\Actions\Absensi\ProsesPengajuanIzin;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Models\Absensi\PengajuanIzin;
use App\Models\Sistem\Akun;

/**
 * Pengajuan izin dan sakit (alur 1 dan 8): daftar dibuka pemegang `absensi.lihat` atau izin proses; diproses hanya oleh
 * wali kelas kelas pengajuan atau pemegang izin proses semua kelas. Wali mengajukan dan membatalkan lewat portal.
 */
class PengajuanIzinPolicy
{
    /**
     * Membuka daftar pengajuan.
     */
    public function viewAny(Akun $akun): bool
    {
        return $akun->can('absensi.lihat') || $akun->can('absensi.proses_izin') || $akun->can('absensi.proses_izin_kelas');
    }

    /**
     * Melihat satu pengajuan: semua bagi pelihat dan pemroses semua kelas, kelas sendiri bagi wali kelas.
     */
    public function view(Akun $akun, PengajuanIzin $pengajuan): bool
    {
        return $akun->can('absensi.lihat') || ProsesPengajuanIzin::boleh($akun, $pengajuan);
    }

    /**
     * Menerima atau menolak pengajuan yang masih Diajukan.
     */
    public function proses(Akun $akun, PengajuanIzin $pengajuan): bool
    {
        return $pengajuan->status === StatusPengajuanIzin::Diajukan && ProsesPengajuanIzin::boleh($akun, $pengajuan);
    }
}
