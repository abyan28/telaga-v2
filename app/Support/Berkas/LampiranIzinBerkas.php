<?php

namespace App\Support\Berkas;

use App\Models\Absensi\PengajuanIzin;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Storage;

/**
 * Akses lampiran pengajuan izin atau sakit murid (kunci lampiran-izin, id pengajuan): terbuka bagi pemroses pengajuan
 * kelas itu (wali kelas atau pemegang izin proses semua kelas), pemegang `absensi.lihat`, dan wali anaknya (alur 8).
 */
class LampiranIzinBerkas implements PemeriksaBerkas
{
    /**
     * Kunci jenis di alamat.
     */
    public function jenis(): string
    {
        return 'lampiran-izin';
    }

    /**
     * Mencari lampiran pengajuan. Kosong jika pengajuan atau berkasnya tidak ada.
     */
    public function cari(string $id): ?BerkasDitemukan
    {
        $pengajuan = ctype_digit($id) ? PengajuanIzin::query()->find((int) $id) : null;

        if ($pengajuan === null || blank($pengajuan->lampiran) || ! Storage::disk('local')->exists($pengajuan->lampiran)) {
            return null;
        }

        $pdf = str_ends_with(strtolower($pengajuan->lampiran), '.pdf');

        return new BerkasDitemukan('local', $pengajuan->lampiran, 'lampiran-izin-'.$pengajuan->id.($pdf ? '.pdf' : '.jpg'), $pdf ? 'application/pdf' : 'image/jpeg');
    }

    /**
     * Pemroses, pelihat absensi, atau wali dari murid pengajuan.
     */
    public function bolehDibuka(Akun $akun, string $id): bool
    {
        $pengajuan = ctype_digit($id) ? PengajuanIzin::query()->find((int) $id) : null;

        if ($pengajuan === null) {
            return false;
        }

        return $akun->can('absensi.lihat')
            || $akun->can('absensi.proses_izin')
            || ($akun->can('absensi.proses_izin_kelas') && $pengajuan->kelas->waliKelasPada()?->id === $akun->id)
            || $akun->anak()->whereKey($pengajuan->murid_id)->exists();
    }
}
