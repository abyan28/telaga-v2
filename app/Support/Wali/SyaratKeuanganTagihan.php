<?php

namespace App\Support\Wali;

use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusTagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Syarat keuangan penonaktifan otomatis wali dari sisi tagihan (alur 3, spec 3.1 Keputusan 1): tidak ada tagihan
 * anak yang Belum dibayar atau Sebagian, walaupun belum jatuh tempo. Saldo tabungan ditambahkan Task 3.7.
 */
class SyaratKeuanganTagihan implements SyaratKeuanganWali
{
    /**
     * Kosong jika masih ada tagihan anak yang belum lunas. Selain itu, tanggal tagihan terakhir selesai: Lunas memakai
     * waktu terakhir pembayaran Sah, pengembalian, atau pembatalan pengembalian yang menyentuh tagihan itu (spec 3.3),
     * Dibatalkan memakai `dibatalkan_pada`.
     * Awal waktu jika anak tidak pernah punya tagihan.
     */
    public function terpenuhiSejak(Akun $wali): ?CarbonInterface
    {
        $tagihan = Tagihan::query()->whereIn('murid_id', $wali->anak()->select('murid.id'));

        if ((clone $tagihan)->belumLunas()->exists()) {
            return null;
        }

        $lunas = DB::table('pembayaran_tagihan')
            ->join('pembayaran', 'pembayaran.id', '=', 'pembayaran_tagihan.pembayaran_id')
            ->whereIn('pembayaran_tagihan.tagihan_id', (clone $tagihan)->where('status', StatusTagihan::Lunas)->select('id'))
            ->where('pembayaran.status', StatusPembayaran::Sah->value)
            ->max('pembayaran.sah_pada');
        // Pengembalian, atau pembatalannya, juga mengubah terbayar tagihan Lunas.
        $kembali = DB::table('pengembalian')
            ->whereIn('tagihan_id', (clone $tagihan)->where('status', StatusTagihan::Lunas)->select('id'))
            ->selectRaw('MAX(GREATEST(created_at, COALESCE(dibatalkan_pada, created_at))) AS terakhir')
            ->value('terakhir');
        $batal = (clone $tagihan)->where('status', StatusTagihan::Dibatalkan)->max('dibatalkan_pada');
        $terakhir = collect([$lunas, $kembali, $batal])->filter()->map(fn (string $waktu): Carbon => Carbon::parse($waktu))->max();

        return $terakhir ?? Carbon::create(1970, 1, 1)->startOfDay();
    }
}
