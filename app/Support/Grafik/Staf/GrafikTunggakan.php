<?php

namespace App\Support\Grafik\Staf;

use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Sistem\Akun;
use App\Support\Grafik\Grafik;
use App\Support\Grafik\PanelGrafik;
use App\Support\Grafik\PeriodeGrafik;
use App\Support\Grafik\SaringanGrafik;
use App\Support\Grafik\SeriGrafik;
use App\Support\Keuangan\RekapTunggakan;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;

/**
 * Tunggakan per bulan tagihan, dari `RekapTunggakan` (murid dan pendaftar). SPP masuk bulan SPP-nya, tagihan sekali
 * bayar masuk bulan jatuh temponya (keputusan pemilik projek, 2026-12-08). Tunggakan di luar bulan yang tampil disebut
 * di catatan, agar totalnya tetap sama dengan Rekap Tunggakan.
 */
class GrafikTunggakan implements PenyusunGrafik
{
    /**
     * Saringan tahun ajaran dan jenis tagihan.
     */
    public function saringan(Akun $akun, array $diminta): array
    {
        return [
            PeriodeGrafik::saringan(PeriodeGrafik::tahunAjaran(), $diminta),
            SaringanGrafik::buat('jenis', 'Jenis Tagihan', ['semua' => 'Semua Jenis'] + JenisTagihan::query()->orderBy('nama')->pluck('nama', 'id')->all(), $diminta),
        ];
    }

    /**
     * Satu batang sisa tunggakan per bulan.
     */
    public function susun(Akun $akun, array $nilai): array
    {
        $tahun = TahunAjaran::query()->find((int) $nilai['tahun']);
        $bulan = $tahun === null ? [] : PeriodeGrafik::bulan($tahun);

        $perBulan = (new RekapTunggakan)->kueriTagihan()
            ->when($nilai['jenis'] !== 'semua', fn ($q) => $q->where('jenis_tagihan_id', (int) $nilai['jenis']))
            ->selectRaw("DATE_FORMAT(COALESCE(bulan, jatuh_tempo), '%Y-%m') AS periode, SUM(nominal - terbayar) AS total")
            ->groupBy('periode')
            ->toBase()->pluck('total', 'periode');

        $isi = array_map(fn (Carbon $b): int => (int) ($perBulan[$b->format('Y-m')] ?? 0), $bulan);
        $total = (int) $perBulan->sum();
        $diLuar = $total - array_sum($isi);

        $catatan = 'Total tunggakan: '.Rupiah::format($total).'.'
            .($diLuar > 0 ? ' Di antaranya '.Rupiah::format($diLuar).' dari bulan di luar grafik ini.' : '');

        return [new PanelGrafik(new Grafik(
            Grafik::BATANG,
            $total === 0 ? [] : array_map(PeriodeGrafik::label(...), $bulan),
            [new SeriGrafik('Tunggakan', $isi, 2)],
            satuan: Grafik::RUPIAH,
            catatan: $catatan,
            pesanKosong: 'Tidak ada tunggakan.',
        ), keterangan: 'Sisa tagihan yang sudah lewat jatuh tempo.')];
    }
}
