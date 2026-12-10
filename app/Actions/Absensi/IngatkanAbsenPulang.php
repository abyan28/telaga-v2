<?php

namespace App\Actions\Absensi;

use App\Models\Absensi\AbsensiPegawai;
use App\Models\Sistem\Akun;
use App\Notifications\Absensi\LupaAbsenPulang;
use Carbon\CarbonInterface;

/**
 * Pengingat absen pulang (alur 10 Koreksi, alur 12). Notifikasi dikirim ke pegawai yang hari ini sudah absen Masuk
 * tetapi belum Pulang, sejak satu jam setelah jam pulang resmi catatannya, sekali per hari. Pegawai yang hari itu
 * tercatat tidak hadir dengan keterangan tidak diingatkan. Absensi tidak diubah.
 */
class IngatkanAbsenPulang
{
    /** Jeda setelah jam pulang resmi sebelum pengingat dikirim, dalam menit. */
    public const JEDA_MENIT = 60;

    /**
     * Mengirim pengingat yang sudah waktunya. Mengembalikan jumlah pegawai yang diingatkan.
     */
    public function handle(?CarbonInterface $sekarang = null): int
    {
        $sekarang = $sekarang ?? now();
        $hari = $sekarang->copy()->startOfDay();
        $jumlah = 0;

        $catatan = AbsensiPegawai::query()
            ->with('akun')
            ->whereDate('tanggal', $hari)
            ->whereNotNull('jam_masuk')
            ->whereNull('jam_pulang')
            ->whereNull('jenis_ketidakhadiran_id')
            ->whereNotNull('jam_pulang_resmi')
            ->get();

        foreach ($catatan as $baris) {
            $akun = $baris->akun;
            $batas = $hari->copy()->setTimeFromTimeString($baris->jam_pulang_resmi)->addMinutes(self::JEDA_MENIT);

            if (! $akun instanceof Akun || $akun->status !== Akun::STATUS_AKTIF || $sekarang->lessThan($batas)) {
                continue;
            }

            $sudah = $akun->notifications()
                ->where('type', LupaAbsenPulang::class)
                ->where('created_at', '>=', $hari)
                ->exists();

            if ($sudah) {
                continue;
            }

            $akun->notify(new LupaAbsenPulang(AbsensiPegawai::jam($baris->jam_pulang_resmi)));
            $jumlah++;
        }

        return $jumlah;
    }
}
