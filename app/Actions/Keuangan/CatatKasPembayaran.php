<?php

namespace App\Actions\Keuangan;

use App\Enums\Keuangan\CaraPembayaran;
use App\Enums\Keuangan\JenisTransaksiKas;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Pengembalian;
use App\Models\Keuangan\Tagihan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\BukuKas;
use Illuminate\Database\Eloquent\Builder;

/**
 * Baris kas otomatis dari pembayaran wali dan pengembalian (alur 7, Pembayaran wali di kas; spec 3.5). Dipanggil
 * action pembayaran di transaksi yang sama, sehingga kas dan pembayaran selalu berubah bersamaan.
 */
class CatatKasPembayaran
{
    public function __construct(private BukuKas $buku) {}

    /**
     * Uang masuk dari pembayaran Sah: satu baris per jenis tagihan dengan kategori otomatis jenis itu. Tanggalnya
     * tanggal bayar, atau hari ini jika bulan tanggal bayar sudah ditutup. Pembayaran saldo awal dilewati.
     */
    public function masuk(Pembayaran $pembayaran, Akun $pelaku): void
    {
        if ($pembayaran->cara === CaraPembayaran::SaldoAwal || $pembayaran->akun_kas_id === null) {
            return;
        }

        $tanggal = $this->buku->bulanDitutup($pembayaran->tanggal_bayar) ? today() : $pembayaran->tanggal_bayar;
        $perJenis = $pembayaran->pembagian()
            ->join('tagihan', 'tagihan.id', '=', 'pembayaran_tagihan.tagihan_id')
            ->groupBy('tagihan.jenis_tagihan_id')
            ->orderBy('tagihan.jenis_tagihan_id')
            ->selectRaw('tagihan.jenis_tagihan_id AS jenis_id, SUM(pembayaran_tagihan.jumlah) AS total')
            ->toBase()
            ->get();

        foreach ($perJenis as $baris) {
            $jenis = JenisTagihan::query()->findOrFail($baris->jenis_id);

            $this->buku->catat([
                'tanggal' => $tanggal,
                'akun_kas_id' => $pembayaran->akun_kas_id,
                'jenis' => JenisTransaksiKas::Masuk,
                'kategori_kas_id' => KategoriKas::untukJenis($jenis)->id,
                'nominal' => (int) $baris->total,
                'keterangan' => $this->keterangan($pembayaran, $jenis),
                'pembayaran_id' => $pembayaran->id,
            ], $pelaku);
        }
    }

    /**
     * Membalik semua baris kas pembayaran yang masih berlaku, misalnya saat pembayaran dibatalkan.
     */
    public function balikPembayaran(Pembayaran $pembayaran, string $alasan, Akun $pelaku, string $kunci = 'alasan'): void
    {
        $this->balik(TransaksiKas::query()->where('pembayaran_id', $pembayaran->id), $alasan, $pelaku, $kunci);
    }

    /**
     * Uang keluar dari pengembalian Sah dengan kategori otomatis "Pengembalian Uang".
     */
    public function keluar(Pengembalian $pengembalian, Akun $pelaku): void
    {
        $tagihan = Tagihan::query()->with(['murid', 'pendaftaran'])->findOrFail($pengembalian->tagihan_id);

        $this->buku->catat([
            'tanggal' => $pengembalian->tanggal,
            'akun_kas_id' => $pengembalian->akun_kas_id,
            'jenis' => JenisTransaksiKas::Keluar,
            'kategori_kas_id' => KategoriKas::pengembalian()->id,
            'nominal' => $pengembalian->jumlah,
            'keterangan' => mb_substr("Pengembalian {$tagihan->label()} kepada {$pengembalian->penerima}", 0, 255),
            'pengembalian_id' => $pengembalian->id,
        ], $pelaku, 'jumlah');
    }

    /**
     * Membalik baris kas pengembalian yang masih berlaku, saat pengembalian dibatalkan.
     */
    public function balikPengembalian(Pengembalian $pengembalian, string $alasan, Akun $pelaku): void
    {
        $this->balik(TransaksiKas::query()->where('pengembalian_id', $pengembalian->id), $alasan, $pelaku, 'alasan');
    }

    /**
     * Membatalkan baris asal yang belum dibatalkan dari kueri sumber.
     *
     * @param  Builder<TransaksiKas>  $sumber
     */
    private function balik(Builder $sumber, string $alasan, Akun $pelaku, string $kunci): void
    {
        $baris = $sumber->whereNull('membatalkan_id')->whereDoesntHave('pembalik')->orderBy('id')->get();

        foreach ($baris as $satu) {
            $this->buku->batalkan($satu, $alasan, $pelaku, $kunci);
        }
    }

    /**
     * Keterangan baris masuk: nomor kuitansi dan jenis tagihannya.
     */
    private function keterangan(Pembayaran $pembayaran, JenisTagihan $jenis): string
    {
        return trim("Pembayaran {$jenis->nama} {$pembayaran->nomor_kuitansi}");
    }
}
