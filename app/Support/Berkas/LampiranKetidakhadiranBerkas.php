<?php

namespace App\Support\Berkas;

use App\Models\Absensi\PengajuanKetidakhadiran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Storage;

/**
 * Akses lampiran pengajuan ketidakhadiran pegawai (kunci lampiran-ketidakhadiran, id pengajuan): pemiliknya, serta
 * pemegang izin melihat absensi pegawai atau memproses pengajuan.
 */
class LampiranKetidakhadiranBerkas implements PemeriksaBerkas
{
    /**
     * Kunci jenis di alamat.
     */
    public function jenis(): string
    {
        return 'lampiran-ketidakhadiran';
    }

    /**
     * Mencari lampiran pengajuan. Kosong jika pengajuan atau berkasnya tidak ada.
     */
    public function cari(string $id): ?BerkasDitemukan
    {
        $pengajuan = ctype_digit($id) ? PengajuanKetidakhadiran::query()->find((int) $id) : null;

        if ($pengajuan === null || blank($pengajuan->lampiran) || ! Storage::disk('local')->exists($pengajuan->lampiran)) {
            return null;
        }

        $pdf = str_ends_with(strtolower($pengajuan->lampiran), '.pdf');

        return new BerkasDitemukan('local', $pengajuan->lampiran, 'bukti-ketidakhadiran-'.$pengajuan->id.($pdf ? '.pdf' : '.jpg'), $pdf ? 'application/pdf' : 'image/jpeg');
    }

    /**
     * Pemilik, pelihat, atau pemroses.
     */
    public function bolehDibuka(Akun $akun, string $id): bool
    {
        $pengajuan = ctype_digit($id) ? PengajuanKetidakhadiran::query()->find((int) $id) : null;

        return $pengajuan !== null
            && ($pengajuan->akun_id === $akun->id || $akun->can('absensi_pegawai.lihat') || $akun->can('absensi_pegawai.proses_pengajuan'));
    }
}
