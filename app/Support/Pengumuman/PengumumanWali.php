<?php

namespace App\Support\Pengumuman;

use App\Models\Pengumuman\Pengumuman;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Pembaca pengumuman untuk portal wali (alur 8, ui 8): pengumuman Terbit yang daftar penerimanya memuat akun itu, terbaru
 * dulu, dengan waktu baca pada atribut `dibaca_pada`. Yang ditarik tidak tampil lagi.
 */
class PengumumanWali
{
    /**
     * Pengumuman Terbit untuk akun.
     *
     * @return Builder<Pengumuman>
     */
    public function untuk(Akun $akun): Builder
    {
        return Pengumuman::query()
            ->terbit()
            ->join('penerima_pengumuman as pp', 'pp.pengumuman_id', '=', 'pengumuman.id')
            ->where('pp.akun_id', $akun->id)
            ->select('pengumuman.*', 'pp.dibaca_pada as dibaca_pada')
            ->orderByDesc('pengumuman.terbit_pada')
            ->orderByDesc('pengumuman.id');
    }

    /**
     * Jumlah pengumuman Terbit yang belum dibuka akun.
     */
    public function belumDibaca(Akun $akun): int
    {
        return DB::table('penerima_pengumuman as pp')
            ->join('pengumuman', 'pengumuman.id', '=', 'pp.pengumuman_id')
            ->where('pp.akun_id', $akun->id)
            ->whereNull('pp.dibaca_pada')
            ->where('pengumuman.status', 'terbit')
            ->count();
    }
}
