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
     * Daftar ringkas untuk halaman Pengumuman (Task 14.27): hanya judul, tanggal, tanda, dan cuplikan isi, tanpa isi
     * penuh. Tab: semua, belum (belum dibaca), atau sudah (sudah dibaca).
     *
     * @return Builder<Pengumuman>
     */
    public function ringkas(Akun $akun, string $tab = 'semua'): Builder
    {
        $query = $this->untuk($akun)->select(
            'pengumuman.id',
            'pengumuman.slug',
            'pengumuman.judul',
            'pengumuman.terbit_pada',
            'pengumuman.diperbarui_pada',
            'pp.dibaca_pada as dibaca_pada',
            DB::raw('SUBSTRING(pengumuman.isi, 1, 160) as cuplikan'),
        );

        return match ($tab) {
            'belum' => $query->whereNull('pp.dibaca_pada'),
            'sudah' => $query->whereNotNull('pp.dibaca_pada'),
            default => $query,
        };
    }

    /**
     * Satu pengumuman lengkap (isi, pembuat, lampiran) bila akun penerimanya, selain itu null.
     */
    public function lengkap(Akun $akun, string $slug): ?Pengumuman
    {
        return $this->untuk($akun)->where('pengumuman.slug', $slug)->with(['pembuat', 'lampiran'])->first();
    }

    /**
     * Jumlah pengumuman per tab dalam satu kueri.
     *
     * @return array{semua: int, belum: int, sudah: int}
     */
    public function jumlahPerTab(Akun $akun): array
    {
        $baris = DB::table('penerima_pengumuman as pp')
            ->join('pengumuman', 'pengumuman.id', '=', 'pp.pengumuman_id')
            ->where('pp.akun_id', $akun->id)
            ->where('pengumuman.status', 'terbit')
            ->selectRaw('COUNT(*) as semua, COALESCE(SUM(pp.dibaca_pada IS NULL), 0) as belum')
            ->first();
        $semua = (int) ($baris->semua ?? 0);
        $belum = (int) ($baris->belum ?? 0);

        return ['semua' => $semua, 'belum' => $belum, 'sudah' => $semua - $belum];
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
