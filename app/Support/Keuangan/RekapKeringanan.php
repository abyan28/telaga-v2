<?php

namespace App\Support\Keuangan;

use App\Enums\Keuangan\KategoriKeringanan;
use App\Enums\Keuangan\StatusTagihan;
use App\Models\Keuangan\KeringananTagihan;
use App\Models\Keuangan\Tagihan;
use Illuminate\Support\Facades\DB;

/**
 * Rekap Keringanan (spec 11.14): potongan per bulan dalam satu tahun, per kategori keringanan per murid, ditambah
 * keringanan tagihan (satu tagihan dan tunggakan). Bulan keringanan per murid mengikuti aturan grafik (SPP menurut
 * bulannya, tagihan sekali menurut bulan jatuh tempo), keringanan tagihan menurut tanggal dicatat. Tagihan Dibatalkan
 * tidak dihitung. Potongan bukan pemasukan dan tidak masuk kas.
 */
final class RekapKeringanan
{
    /** Kunci kolom keringanan tagihan. */
    public const TAGIHAN = 'keringanan_tagihan';

    /**
     * Kolom rekap: kunci ke judul.
     *
     * @return array<string, string>
     */
    public static function kolom(): array
    {
        return KategoriKeringanan::pilihan() + [self::TAGIHAN => 'Keringanan tagihan'];
    }

    /**
     * Rekap satu tahun: dua belas baris bulan (kunci `Y-m`) berisi potongan per kolom dan totalnya, serta total per kolom.
     *
     * @return array{tahun: int, kolom: array<string, string>, baris: array<string, array{nilai: array<string, int>, total: int}>, total: array<string, int>, jumlah: int}
     */
    public function handle(int $tahun): array
    {
        $kolom = self::kolom();
        $baris = [];

        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $baris[sprintf('%04d-%02d', $tahun, $bulan)] = ['nilai' => array_fill_keys(array_keys($kolom), 0), 'total' => 0];
        }

        $bulanTagihan = "DATE_FORMAT(COALESCE(tagihan.bulan, tagihan.jatuh_tempo), '%Y-%m')";

        $perMurid = Tagihan::query()
            ->join('keringanan_murid', 'keringanan_murid.id', '=', 'tagihan.keringanan_murid_id')
            ->where('tagihan.status', '<>', StatusTagihan::Dibatalkan)
            ->whereRaw('YEAR(COALESCE(tagihan.bulan, tagihan.jatuh_tempo)) = ?', [$tahun])
            ->groupByRaw("{$bulanTagihan}, keringanan_murid.kategori")
            ->selectRaw("{$bulanTagihan} AS bulan_rekap, keringanan_murid.kategori AS kategori, SUM(tagihan.potongan_keringanan) AS potongan")
            ->toBase()
            ->get();

        foreach ($perMurid as $satu) {
            $baris[$satu->bulan_rekap]['nilai'][$satu->kategori] += (int) $satu->potongan;
        }

        $perTagihan = KeringananTagihan::query()
            ->whereYear('created_at', $tahun)
            ->groupByRaw("DATE_FORMAT(created_at, '%Y-%m')")
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') AS bulan_rekap, SUM(sisa_sebelum - sisa_sesudah) AS potongan")
            ->toBase()
            ->get();

        foreach ($perTagihan as $satu) {
            $baris[$satu->bulan_rekap]['nilai'][self::TAGIHAN] += (int) $satu->potongan;
        }

        $total = array_fill_keys(array_keys($kolom), 0);

        foreach ($baris as $kunci => $isi) {
            $baris[$kunci]['total'] = array_sum($isi['nilai']);

            foreach ($isi['nilai'] as $k => $n) {
                $total[$k] += $n;
            }
        }

        return ['tahun' => $tahun, 'kolom' => $kolom, 'baris' => $baris, 'total' => $total, 'jumlah' => array_sum($total)];
    }

    /**
     * Pilihan tahun: tahun ini dan tahun yang punya keringanan, terbaru di atas.
     *
     * @return array<int, string>
     */
    public function pilihanTahun(): array
    {
        $tahun = collect([(int) today()->year])
            ->merge(DB::table('tagihan')->whereNotNull('keringanan_murid_id')->selectRaw('DISTINCT YEAR(COALESCE(bulan, jatuh_tempo)) AS t')->pluck('t'))
            ->merge(DB::table('keringanan_tagihan')->selectRaw('DISTINCT YEAR(created_at) AS t')->pluck('t'))
            ->map(fn ($t): int => (int) $t)
            ->unique()
            ->sortDesc()
            ->values();

        return $tahun->mapWithKeys(fn (int $t): array => [$t => (string) $t])->all();
    }
}
