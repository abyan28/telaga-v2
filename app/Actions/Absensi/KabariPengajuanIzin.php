<?php

namespace App\Actions\Absensi;

use App\Enums\Sistem\Izin;
use App\Models\Absensi\PengajuanIzin;
use App\Models\Sistem\Akun;
use App\Notifications\Absensi\PengajuanIzinBaru;
use App\Notifications\Absensi\PengajuanIzinDiproses;
use App\Support\PenerimaNotifikasi;
use Illuminate\Support\Facades\Notification;

/**
 * Kabar pengajuan izin atau sakit (alur 8 dan 12), tanpa email: pengajuan baru ke wali kelas kelas anak, dan hasil
 * pemrosesan ke wali anak. Dipanggil di dalam transaksi pemanggilnya.
 */
class KabariPengajuanIzin
{
    public function __construct(private PenerimaNotifikasi $penerima) {}

    /**
     * Mengabari wali kelas bahwa ada pengajuan baru. Jika kelas belum punya wali kelas, pemegang izin proses semua kelas
     * yang dikabari.
     */
    public function baru(PengajuanIzin $pengajuan): void
    {
        $pengajuan->loadMissing(['murid', 'kelas']);
        $waliKelas = $pengajuan->kelas->waliKelasPada();
        $penerima = $waliKelas !== null && $waliKelas->status === Akun::STATUS_AKTIF
            ? collect([$waliKelas])
            : $this->penerima->pemegangIzin(Izin::AbsensiProsesIzin);

        if ($penerima->isNotEmpty()) {
            Notification::send($penerima, new PengajuanIzinBaru($pengajuan->id, $pengajuan->murid->nama_lengkap, mb_strtolower($pengajuan->jenis->label()), self::rentang($pengajuan)));
        }
    }

    /**
     * Mengabari wali anak bahwa pengajuannya Diterima atau Ditolak.
     */
    public function diproses(PengajuanIzin $pengajuan): void
    {
        $pengajuan->loadMissing('murid.wali');
        $wali = $pengajuan->murid->wali->filter(fn (Akun $a): bool => in_array($a->status, [Akun::STATUS_AKTIF, Akun::STATUS_BELUM_AKTIF], true));

        if ($wali->isNotEmpty()) {
            Notification::send($wali, new PengajuanIzinDiproses(
                $pengajuan->murid->nama_lengkap,
                $pengajuan->jenis->label(),
                self::rentang($pengajuan),
                $pengajuan->status->value === 'diterima',
                $pengajuan->alasan_tolak,
            ));
        }
    }

    /**
     * Rentang tanggal pengajuan sebagai teks, misalnya "18/08/2027 sampai 20/08/2027" atau "18/08/2027".
     */
    public static function rentang(PengajuanIzin $pengajuan): string
    {
        $mulai = $pengajuan->tanggal_mulai->format('d/m/Y');

        return $pengajuan->tanggal_mulai->isSameDay($pengajuan->tanggal_selesai) ? $mulai : $mulai.' sampai '.$pengajuan->tanggal_selesai->format('d/m/Y');
    }
}
