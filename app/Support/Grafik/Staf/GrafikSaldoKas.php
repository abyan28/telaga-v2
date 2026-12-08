<?php

namespace App\Support\Grafik\Staf;

use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\AkunKas;
use App\Models\Sistem\Akun;
use App\Support\Grafik\Grafik;
use App\Support\Grafik\PanelGrafik;
use App\Support\Grafik\PeriodeGrafik;
use App\Support\Grafik\SeriGrafik;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\LaporanKas;
use Illuminate\Support\Carbon;

/**
 * Saldo akun kas pada akhir setiap bulan, sama dengan saldo akhir laporan kas. Bulan berjalan berisi saldo sampai
 * hari ini.
 */
class GrafikSaldoKas implements PenyusunGrafik
{
    public function __construct(private LaporanKas $laporan, private BukuKas $buku) {}

    /**
     * Saringan tahun ajaran dan akun kas.
     */
    public function saringan(Akun $akun, array $diminta): array
    {
        return [PeriodeGrafik::saringan(PeriodeGrafik::tahunAjaran(), $diminta), GrafikArusKas::saringanAkunKas($diminta)];
    }

    /**
     * Satu garis saldo. Bulan sebelum saldo awal akun terpilih dikosongkan.
     */
    public function susun(Akun $akun, array $nilai): array
    {
        $tahun = TahunAjaran::query()->find((int) $nilai['tahun']);
        $akunKas = $nilai['akun'] === 'semua' ? null : AkunKas::query()->find((int) $nilai['akun']);
        $bulan = $tahun === null ? [] : PeriodeGrafik::bulan($tahun, $this->buku->tanggalMulai());

        $saldo = array_map(
            fn (Carbon $b): ?int => $akunKas !== null && $akunKas->tanggal_saldo_awal->gt($b->copy()->endOfMonth()) ? null : $this->laporan->handle($b, $akunKas)['saldoAkhir'],
            $bulan,
        );

        return [new PanelGrafik(new Grafik(
            Grafik::GARIS,
            array_map(PeriodeGrafik::label(...), $bulan),
            [new SeriGrafik('Saldo', $saldo)],
            satuan: Grafik::RUPIAH,
            pesanKosong: 'Belum ada saldo kas pada periode ini.',
        ), keterangan: 'Saldo pada akhir bulan, termasuk titipan tabungan.')];
    }
}
