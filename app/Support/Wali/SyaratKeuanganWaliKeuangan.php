<?php

namespace App\Support\Wali;

use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusTagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Syarat keuangan penonaktifan otomatis wali (alur 3; spec 3.1 Keputusan 1 dan spec 3.7): tidak ada tagihan anak yang
 * Belum dibayar atau Sebagian, walaupun belum jatuh tempo, dan saldo tabungan semua anak nol.
 */
class SyaratKeuanganWaliKeuangan implements SyaratKeuanganWali
{
    /**
     * Kosong jika masih ada tagihan anak yang belum lunas atau saldo tabungan anak lebih dari 0. Selain itu, yang paling
     * akhir antara tanggal tagihan terakhir selesai dan waktu mutasi pengurang terakhir yang membuat saldo nol. Awal
     * waktu jika anak tidak pernah punya tagihan atau tabungan.
     */
    public function terpenuhiSejak(Akun $wali): ?CarbonInterface
    {
        $anak = $wali->anak()->select('murid.id');

        if (DB::table('tabungan')->whereIn('murid_id', $anak)->where('saldo', '>', 0)->exists()) {
            return null;
        }

        $tagihan = $this->tagihanSelesaiSejak($wali);

        if ($tagihan === null) {
            return null;
        }

        return collect([$tagihan, $this->tabunganNolSejak($wali)])->filter()->max();
    }

    /**
     * Kosong jika masih ada tagihan anak yang belum lunas. Selain itu, tanggal tagihan terakhir selesai: Lunas memakai
     * waktu terakhir pembayaran Sah, pengembalian, atau pembatalan pengembalian yang menyentuh tagihan itu (spec 3.3),
     * Dibatalkan memakai `dibatalkan_pada`. Awal waktu jika anak tidak pernah punya tagihan.
     */
    private function tagihanSelesaiSejak(Akun $wali): ?Carbon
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

    /**
     * Waktu tabungan anak terakhir menjadi nol: mutasi pengurang paling akhir, yaitu bayar tagihan, penarikan, atau
     * pembalik setoran dan saldo awal. Kosong jika tabungan tidak pernah berkurang.
     */
    private function tabunganNolSejak(Akun $wali): ?Carbon
    {
        $waktu = DB::table('mutasi_tabungan')
            ->join('tabungan', 'tabungan.id', '=', 'mutasi_tabungan.tabungan_id')
            ->whereIn('tabungan.murid_id', $wali->anak()->select('murid.id'))
            ->where(fn ($q) => $q
                ->where(fn ($asal) => $asal->whereNull('mutasi_tabungan.membatalkan_id')->whereIn('mutasi_tabungan.jenis', [JenisMutasiTabungan::BayarTagihan->value, JenisMutasiTabungan::Penarikan->value]))
                ->orWhere(fn ($pembalik) => $pembalik->whereNotNull('mutasi_tabungan.membatalkan_id')->whereIn('mutasi_tabungan.jenis', [JenisMutasiTabungan::Setoran->value, JenisMutasiTabungan::SaldoAwal->value])))
            ->max('mutasi_tabungan.created_at');

        return $waktu === null ? null : Carbon::parse($waktu);
    }
}
