<?php

namespace App\Support\Keuangan;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan keuangan satu periode (alur 7, Ringkasan; Task 14.11): uang masuk dan keluar, saldo tiap akun kas, saldo
 * tabungan murid, dan uang milik sekolah. Dibaca dari buku besar `transaksi_kas` tanpa mengubahnya. Titipan tabungan
 * dan pindah dana tidak dihitung sebagai uang masuk atau keluar. Satu kueri agregat per kartu, tanpa kueri per baris.
 */
class RingkasanKeuangan
{
    /**
     * Menyusun ringkasan untuk periode itu. Saldo dihitung pada akhir periode, paling lambat hari ini.
     *
     * @return array{
     *     dari: Carbon, sampai: Carbon, saldoPada: Carbon, masuk: int, keluar: int, arusBersih: int,
     *     akun: list<array{id: int, nama: string, jenis: string, saldo: int, porsi: int}>,
     *     totalSaldo: int, saldoTabungan: int, uangSekolah: int
     * }
     */
    public function handle(PeriodeLaporan $periode): array
    {
        $dari = $periode->dari->copy()->startOfDay();
        $sampai = $periode->sampai->copy()->startOfDay();
        $saldoPada = $sampai->gt(today()) ? today() : $sampai;

        $perJenis = DB::table('transaksi_kas AS t')
            ->whereIn('t.jenis', ['masuk', 'keluar'])
            ->whereBetween('t.tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->groupBy('t.jenis')
            ->selectRaw('t.jenis, SUM(t.nominal * (CASE WHEN t.membatalkan_id IS NULL THEN 1 ELSE -1 END)) AS jumlah')
            ->pluck('jumlah', 'jenis');
        $masuk = (int) ($perJenis['masuk'] ?? 0);
        $keluar = (int) ($perJenis['keluar'] ?? 0);

        $akun = $this->saldoPerAkun($saldoPada);
        $totalSaldo = array_sum(array_column($akun, 'saldo'));
        $saldoTabungan = (new LaporanTabungan)->saldoSampai($saldoPada);

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'saldoPada' => $saldoPada,
            'masuk' => $masuk,
            'keluar' => $keluar,
            'arusBersih' => $masuk - $keluar,
            'akun' => $this->denganPorsi($akun, $totalSaldo),
            'totalSaldo' => $totalSaldo,
            'saldoTabungan' => $saldoTabungan,
            'uangSekolah' => $totalSaldo - $saldoTabungan,
        ];
    }

    /**
     * Saldo satu akun kas, atau total semua akun bila `$akunId` kosong, pada akhir tanggal itu dalam satu kueri. Akun yang
     * tanggal saldo awalnya belum lewat tidak ikut. Dipakai kartu Saldo Akhir di Catatan Kas.
     */
    public function saldoAkun(?int $akunId, CarbonInterface $pada): int
    {
        return (int) DB::table('akun_kas')
            ->when($akunId !== null, fn ($q) => $q->where('akun_kas.id', $akunId))
            ->whereDate('tanggal_saldo_awal', '<=', $pada->toDateString())
            ->selectRaw('COALESCE(SUM(akun_kas.saldo_awal + '.BukuKas::rumusMutasi($pada->toDateString()).'), 0) AS saldo')
            ->value('saldo');
    }

    /**
     * Saldo semua akun kas pada akhir tanggal itu dalam satu kueri. Akun yang tanggal saldo awalnya belum lewat tidak
     * ikut, dan akun nonaktif ikut hanya bila masih bersaldo.
     *
     * @return list<array{id: int, nama: string, jenis: string, saldo: int}>
     */
    private function saldoPerAkun(CarbonInterface $pada): array
    {
        return DB::table('akun_kas')
            ->whereDate('tanggal_saldo_awal', '<=', $pada->toDateString())
            ->selectRaw('akun_kas.id, akun_kas.nama, akun_kas.jenis, akun_kas.aktif, akun_kas.saldo_awal + '.BukuKas::rumusMutasi($pada->toDateString()).' AS saldo')
            ->orderBy('akun_kas.nama')
            ->get()
            ->map(fn (object $r): array => ['id' => (int) $r->id, 'nama' => (string) $r->nama, 'jenis' => (string) $r->jenis, 'aktif' => (bool) $r->aktif, 'saldo' => (int) $r->saldo])
            ->filter(fn (array $r): bool => $r['aktif'] || $r['saldo'] !== 0)
            ->map(fn (array $r): array => ['id' => $r['id'], 'nama' => $r['nama'], 'jenis' => $r['jenis'], 'saldo' => $r['saldo']])
            ->values()
            ->all();
    }

    /**
     * Menambah porsi (persen bulat, 0 sampai 100) tiap akun terhadap total saldo semua akun.
     *
     * @param  list<array{id: int, nama: string, jenis: string, saldo: int}>  $akun
     * @return list<array{id: int, nama: string, jenis: string, saldo: int, porsi: int}>
     */
    private function denganPorsi(array $akun, int $total): array
    {
        return array_map(
            fn (array $r): array => [...$r, 'porsi' => $total > 0 ? max(0, min(100, (int) round($r['saldo'] / $total * 100))) : 0],
            $akun,
        );
    }
}
