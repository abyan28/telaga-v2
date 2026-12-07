<?php

namespace App\Support\Keuangan;

use App\Enums\Keuangan\JenisMutasiTabungan;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Laporan tabungan (alur 7, Laporan; spec 5.2): rekap saldo awal, setoran, bayar tagihan, dan penarikan dalam satu
 * periode, serta saldo per kelas pada akhir periode. Dibaca dari buku besar `mutasi_tabungan` tanpa mengubahnya,
 * baris pembalik bertanda kebalikan. Saldo per murid dan daftar pembagian akhir tahun ada di halaman sendiri.
 */
class LaporanTabungan
{
    /** Nama baris untuk murid bersaldo yang tidak sedang punya kelas. */
    public const TANPA_KELAS = 'Tanpa kelas';

    /**
     * Rekap periode `[$dari, $sampai]` dan saldo per kelas pada `$sampai`.
     *
     * @return array{
     *     dari: CarbonInterface, sampai: CarbonInterface, saldoAwal: int,
     *     perJenis: list<array{jenis: string, jumlah: int}>, saldoAkhir: int,
     *     perKelas: list<array{kelas: string, anak: int, saldo: int}>
     * }
     */
    public function handle(CarbonInterface $dari, CarbonInterface $sampai): array
    {
        $saldoAwal = $this->saldoSampai($dari->copy()->subDay());
        $perJenis = [];

        foreach (JenisMutasiTabungan::cases() as $jenis) {
            $perJenis[] = ['jenis' => $jenis === JenisMutasiTabungan::SaldoAwal ? 'Saldo awal murid yang dicatat di periode' : $jenis->label(), 'jumlah' => $this->jumlahJenis($jenis, $dari, $sampai)];
        }

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'saldoAwal' => $saldoAwal,
            'perJenis' => $perJenis,
            'saldoAkhir' => $saldoAwal + array_sum(array_map(fn (array $r): int => $r['jumlah'], $perJenis)),
            'perKelas' => $this->perKelas($sampai),
        ];
    }

    /**
     * Total saldo tabungan semua murid pada akhir tanggal itu, dari semua mutasi sampai tanggal itu.
     */
    public function saldoSampai(CarbonInterface $tanggal): int
    {
        return (int) DB::table('mutasi_tabungan AS m')
            ->where('m.tanggal', '<=', $tanggal->toDateString())
            ->selectRaw('COALESCE(SUM('.$this->rumusBertanda().'), 0) AS saldo')
            ->value('saldo');
    }

    /**
     * Perubahan saldo bersih satu jenis mutasi dalam periode: bernilai positif jika menambah saldo, negatif jika
     * mengurangi, dengan baris pembalik bertanda kebalikan.
     */
    private function jumlahJenis(JenisMutasiTabungan $jenis, CarbonInterface $dari, CarbonInterface $sampai): int
    {
        return (int) DB::table('mutasi_tabungan AS m')
            ->where('m.jenis', $jenis->value)
            ->whereBetween('m.tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->selectRaw('COALESCE(SUM('.$this->rumusBertanda().'), 0) AS jumlah')
            ->value('jumlah');
    }

    /**
     * Saldo murid yang masih bersaldo pada akhir tanggal itu, dijumlahkan per kelas yang berlaku pada tanggal itu.
     * Seorang murid hanya di satu kelas pada satu waktu (alur 4), jadi penggabungan tidak menggandakan saldo.
     *
     * @return list<array{kelas: string, anak: int, saldo: int}>
     */
    private function perKelas(CarbonInterface $sampai): array
    {
        $tanggal = $sampai->toDateString();
        $saldoMurid = DB::table('mutasi_tabungan AS m')
            ->join('tabungan AS tb', 'tb.id', '=', 'm.tabungan_id')
            ->where('m.tanggal', '<=', $tanggal)
            ->groupBy('tb.murid_id')
            ->havingRaw('SUM('.$this->rumusBertanda().') > 0')
            ->selectRaw('tb.murid_id, SUM('.$this->rumusBertanda().') AS saldo');

        return DB::query()->fromSub($saldoMurid, 'x')
            ->leftJoin('penempatan_kelas AS p', fn ($j) => $j->on('p.murid_id', '=', 'x.murid_id')
                ->where('p.tanggal_mulai', '<=', $tanggal)
                ->where(fn ($w) => $w->whereNull('p.tanggal_selesai')->orWhere('p.tanggal_selesai', '>=', $tanggal)))
            ->leftJoin('kelas AS k', 'k.id', '=', 'p.kelas_id')
            ->groupBy('k.id', 'k.nama')
            ->selectRaw('k.nama AS kelas, COUNT(*) AS anak, SUM(x.saldo) AS saldo')
            ->get()
            ->map(fn (object $r): array => ['kelas' => (string) ($r->kelas ?? self::TANPA_KELAS), 'anak' => (int) $r->anak, 'saldo' => (int) $r->saldo])
            ->sortBy(fn (array $r): string => ($r['kelas'] === self::TANPA_KELAS ? '1' : '0').mb_strtolower($r['kelas']))
            ->values()
            ->all();
    }

    /**
     * Rumus SQL perubahan saldo satu baris `m`: nominal bertanda jenisnya, dibalik untuk baris pembalik.
     */
    private function rumusBertanda(): string
    {
        $kasus = implode(' ', array_map(
            fn (JenisMutasiTabungan $j): string => "WHEN '{$j->value}' THEN {$j->tanda()}",
            JenisMutasiTabungan::cases(),
        ));

        return "m.nominal * (CASE m.jenis {$kasus} END) * (CASE WHEN m.membatalkan_id IS NULL THEN 1 ELSE -1 END)";
    }
}
