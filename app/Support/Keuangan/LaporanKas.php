<?php

namespace App\Support\Keuangan;

use App\Models\Keuangan\AkunKas;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Laporan kas bulanan (alur 7, Laporan; spec 5.2): saldo awal, uang masuk dan keluar per kategori, titipan tabungan
 * masuk dan keluar, pindah dana (khusus laporan satu akun), dan saldo akhir. Dibaca dari buku besar `transaksi_kas`
 * tanpa mengubahnya. Baris pembalik dihitung bertanda kebalikan, sehingga pembatalan di bulan yang sama saling
 * menghapus dan pembatalan di bulan lain tampil sebagai koreksi di bulan pembatalannya (alur 7, Koreksi).
 */
class LaporanKas
{
    /** Pengali tanda baris pembalik: baris asal 1, baris pembalik -1. */
    private const TANDA_PEMBALIK = 'CASE WHEN t.membatalkan_id IS NULL THEN 1 ELSE -1 END';

    /**
     * Menyusun laporan satu bulan untuk satu akun, atau semua akun jika `$akun` kosong.
     *
     * @return array{
     *     bulan: Carbon, akun: ?AkunKas, ditutup: bool, saldoAwal: int, saldoAwalBaru: int,
     *     masuk: list<array{kategori: string, jumlah: int}>, totalMasuk: int,
     *     keluar: list<array{kategori: string, jumlah: int}>, totalKeluar: int,
     *     titipanMasuk: int, titipanKeluar: int, pindahMasuk: ?int, pindahKeluar: ?int,
     *     saldoAkhir: int, perAkun: list<array{nama: string, saldoAkhir: int}>,
     *     saldoTabungan: ?int, uangSekolah: ?int
     * }
     */
    public function handle(CarbonInterface $bulan, ?AkunKas $akun = null): array
    {
        $awal = Carbon::parse($bulan)->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();
        $akunDalamLingkup = AkunKas::query()->when($akun !== null, fn ($q) => $q->whereKey($akun?->id));

        $saldoAwal = (int) (clone $akunDalamLingkup)->whereDate('tanggal_saldo_awal', '<=', $awal->toDateString())->sum('saldo_awal')
            + $this->mutasiSampai($akunDalamLingkup, $awal->copy()->subDay());
        $saldoAwalBaru = (int) (clone $akunDalamLingkup)
            ->whereDate('tanggal_saldo_awal', '>', $awal->toDateString())
            ->whereDate('tanggal_saldo_awal', '<=', $akhir->toDateString())
            ->sum('saldo_awal');

        $masuk = $this->perKategori('masuk', $awal, $akhir, $akun);
        $keluar = $this->perKategori('keluar', $awal, $akhir, $akun);
        $titipanMasuk = $this->jumlah('titipan_masuk', $awal, $akhir, $akun);
        $titipanKeluar = $this->jumlah('titipan_keluar', $awal, $akhir, $akun);
        $pindahMasuk = $akun === null ? null : $this->jumlahPindahMasuk($awal, $akhir, $akun);
        $pindahKeluar = $akun === null ? null : $this->jumlah('pindah', $awal, $akhir, $akun);

        $totalMasuk = array_sum(array_column($masuk, 'jumlah'));
        $totalKeluar = array_sum(array_column($keluar, 'jumlah'));
        $saldoAkhir = $saldoAwal + $saldoAwalBaru + $totalMasuk - $totalKeluar + $titipanMasuk - $titipanKeluar + ($pindahMasuk ?? 0) - ($pindahKeluar ?? 0);

        $perAkun = [];
        $saldoTabungan = null;
        $uangSekolah = null;

        if ($akun === null) {
            foreach (AkunKas::query()->whereDate('tanggal_saldo_awal', '<=', $akhir->toDateString())->orderBy('nama')->get() as $satu) {
                $perAkun[] = ['nama' => $satu->nama, 'saldoAkhir' => app(BukuKas::class)->saldo($satu, $akhir)];
            }

            $saldoTabungan = (new LaporanTabungan)->saldoSampai($akhir);
            $uangSekolah = $saldoAkhir - $saldoTabungan;
        }

        return [
            'bulan' => $awal,
            'akun' => $akun,
            'ditutup' => app(BukuKas::class)->bulanDitutup($awal),
            'saldoAwal' => $saldoAwal,
            'saldoAwalBaru' => $saldoAwalBaru,
            'masuk' => $masuk,
            'totalMasuk' => $totalMasuk,
            'keluar' => $keluar,
            'totalKeluar' => $totalKeluar,
            'titipanMasuk' => $titipanMasuk,
            'titipanKeluar' => $titipanKeluar,
            'pindahMasuk' => $pindahMasuk,
            'pindahKeluar' => $pindahKeluar,
            'saldoAkhir' => $saldoAkhir,
            'perAkun' => $perAkun,
            'saldoTabungan' => $saldoTabungan,
            'uangSekolah' => $uangSekolah,
        ];
    }

    /**
     * Daftar bulan yang dapat dilaporkan, dari bulan tanggal mulai sampai bulan ini, terbaru di atas. Kunci `Y-m`.
     *
     * @return array<string, string>
     */
    public function pilihanBulan(): array
    {
        $mulai = app(BukuKas::class)->tanggalMulai()?->startOfMonth() ?? today()->startOfMonth();
        $hasil = [];

        for ($bulan = today()->startOfMonth(); $bulan->gte($mulai); $bulan = $bulan->copy()->subMonth()) {
            $hasil[$bulan->format('Y-m')] = $bulan->locale('id')->translatedFormat('F Y');
        }

        return $hasil;
    }

    /**
     * Jumlah perubahan saldo akun-akun dalam lingkup dari baris buku besar sampai tanggal itu (tanpa saldo awal akun).
     */
    private function mutasiSampai(mixed $akunDalamLingkup, CarbonInterface $sampai): int
    {
        $id = (clone $akunDalamLingkup)->pluck('id')->all();

        if ($id === []) {
            return 0;
        }

        return (int) DB::table('akun_kas')
            ->whereIn('akun_kas.id', $id)
            ->selectRaw('SUM('.BukuKas::rumusMutasi($sampai->toDateString()).') AS total')
            ->value('total');
    }

    /**
     * Uang masuk atau keluar per kategori dalam bulan itu, dengan baris pembalik bertanda kebalikan. Kategori yang
     * jumlahnya nol dibuang.
     *
     * @return list<array{kategori: string, jumlah: int}>
     */
    private function perKategori(string $jenis, CarbonInterface $awal, CarbonInterface $akhir, ?AkunKas $akun): array
    {
        return DB::table('transaksi_kas AS t')
            ->join('kategori_kas AS k', 'k.id', '=', 't.kategori_kas_id')
            ->where('t.jenis', $jenis)
            ->whereBetween('t.tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->when($akun !== null, fn ($q) => $q->where('t.akun_kas_id', $akun?->id))
            ->groupBy('k.id', 'k.nama')
            ->orderBy('k.nama')
            ->selectRaw('k.nama AS kategori, SUM(t.nominal * '.self::TANDA_PEMBALIK.') AS jumlah')
            ->get()
            ->map(fn (object $r): array => ['kategori' => (string) $r->kategori, 'jumlah' => (int) $r->jumlah])
            ->reject(fn (array $r): bool => $r['jumlah'] === 0)
            ->values()
            ->all();
    }

    /**
     * Jumlah satu jenis baris di akun asalnya (atau semua akun) dalam bulan itu, baris pembalik bertanda kebalikan.
     */
    private function jumlah(string $jenis, CarbonInterface $awal, CarbonInterface $akhir, ?AkunKas $akun): int
    {
        return (int) DB::table('transaksi_kas AS t')
            ->where('t.jenis', $jenis)
            ->whereBetween('t.tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->when($akun !== null, fn ($q) => $q->where('t.akun_kas_id', $akun?->id))
            ->selectRaw('COALESCE(SUM(t.nominal * '.self::TANDA_PEMBALIK.'), 0) AS jumlah')
            ->value('jumlah');
    }

    /**
     * Pindah dana yang masuk ke akun itu dalam bulan itu, baris pembalik bertanda kebalikan.
     */
    private function jumlahPindahMasuk(CarbonInterface $awal, CarbonInterface $akhir, AkunKas $akun): int
    {
        return (int) DB::table('transaksi_kas AS t')
            ->where('t.jenis', 'pindah')
            ->where('t.akun_kas_tujuan_id', $akun->id)
            ->whereBetween('t.tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->selectRaw('COALESCE(SUM(t.nominal * '.self::TANDA_PEMBALIK.'), 0) AS jumlah')
            ->value('jumlah');
    }
}
