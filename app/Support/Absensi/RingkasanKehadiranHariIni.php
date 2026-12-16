<?php

namespace App\Support\Absensi;

use App\Models\Absensi\AbsensiPegawai;
use App\Models\Sistem\Akun;
use Illuminate\Support\Carbon;

/**
 * Ringkasan "x dari y pegawai sudah Masuk" di layar siap absen kartu. y adalah pegawai berakun yang aktif dan wajib
 * absen, kecuali yang hari itu tercatat tidak hadir dengan keterangan (izin, sakit, dan sebagainya). x adalah yang
 * sudah punya jam Masuk. Tidak menyebut nama siapa pun.
 */
class RingkasanKehadiranHariIni
{
    /**
     * Hitungan untuk satu tanggal (bawaan hari ini).
     *
     * @return array{sudah: int, dari: int}
     */
    public function handle(?Carbon $tanggal = null): array
    {
        $tanggal ??= today();
        $wajib = Akun::query()->staf()->where('status', Akun::STATUS_AKTIF)->where('wajib_absen', true)->whereHas('pegawai')->pluck('id');
        $catatan = AbsensiPegawai::query()->whereDate('tanggal', $tanggal)->whereIn('akun_id', $wajib)->get(['akun_id', 'jam_masuk']);
        $sudah = $catatan->whereNotNull('jam_masuk')->count();
        $berketerangan = $catatan->whereNull('jam_masuk')->count();

        return ['sudah' => $sudah, 'dari' => max($wajib->count() - $berketerangan, $sudah)];
    }
}
