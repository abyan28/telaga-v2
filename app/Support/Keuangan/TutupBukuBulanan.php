<?php

namespace App\Support\Keuangan;

use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusSetoran;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Keuangan\TutupBuku;
use Illuminate\Support\Carbon;

/**
 * Pembaca urutan tutup buku (alur 7, Tutup buku bulanan; spec 3.6): bulan ditutup berurutan mulai bulan tanggal mulai,
 * hanya bulan yang sudah berakhir, dan hanya bulan terakhir yang ditutup yang dapat dibuka kembali.
 */
class TutupBukuBulanan
{
    public function __construct(private BukuKas $buku) {}

    /**
     * Bulan terakhir yang sudah ditutup (tanggal 1), atau kosong jika belum ada.
     */
    public function terakhirDitutup(): ?Carbon
    {
        $bulan = TutupBuku::query()->max('bulan');

        return $bulan === null ? null : Carbon::parse($bulan)->startOfMonth();
    }

    /**
     * Bulan berikutnya yang harus ditutup: bulan sesudah bulan terakhir yang ditutup, atau bulan tanggal mulai jika
     * belum ada yang ditutup. Kosong jika belum ada akun kas.
     */
    public function bulanBerikutnya(): ?Carbon
    {
        $terakhir = $this->terakhirDitutup();

        if ($terakhir !== null) {
            return $terakhir->copy()->addMonthNoOverflow()->startOfMonth();
        }

        return $this->buku->tanggalMulai()?->copy()->startOfMonth();
    }

    /**
     * Bulan yang sekarang dapat ditutup: bulan berikutnya, asalkan bulan itu sudah berakhir. Kosong jika belum ada.
     */
    public function bulanDapatDitutup(): ?Carbon
    {
        $bulan = $this->bulanBerikutnya();

        return $bulan !== null && $bulan->lt(today()->startOfMonth()) ? $bulan : null;
    }

    /**
     * Peringatan sebelum menutup bulan, tidak memblokir: bukti transfer yang Menunggu verifikasi bertanggal bayar di
     * bulan itu, dan setoran tabungan bertanggal di bulan itu yang belum diposting.
     *
     * @return list<string>
     */
    public function peringatan(Carbon $bulan): array
    {
        $awal = $bulan->copy()->startOfMonth()->toDateString();
        $akhir = $bulan->copy()->endOfMonth()->toDateString();
        $peringatan = [];

        $bukti = Pembayaran::query()
            ->where('status', StatusPembayaran::MenungguVerifikasi)
            ->whereBetween('tanggal_bayar', [$awal, $akhir])
            ->count();

        if ($bukti > 0) {
            $peringatan[] = "{$bukti} bukti transfer bertanggal bulan ini masih Menunggu verifikasi. Jika disahkan setelah bulan ditutup, uang masuknya dicatat dengan tanggal pengesahan.";
        }

        $setoran = SetoranTabungan::query()
            ->where('status', StatusSetoran::Dicatat)
            ->whereBetween('tanggal', [$awal, $akhir])
            ->count();

        if ($setoran > 0) {
            $peringatan[] = "{$setoran} setoran tabungan bertanggal bulan ini belum diposting. Setelah bulan ditutup, setoran itu hanya dapat diposting dengan tanggal di bulan yang belum ditutup.";
        }

        return $peringatan;
    }
}
