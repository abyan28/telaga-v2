<?php

namespace App\Support\Grafik\Staf;

use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\AkunKas;
use App\Models\Sistem\Akun;
use App\Support\Grafik\Grafik;
use App\Support\Grafik\PanelGrafik;
use App\Support\Grafik\PeriodeGrafik;
use App\Support\Grafik\SaringanGrafik;
use App\Support\Grafik\SeriGrafik;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\LaporanKas;
use Illuminate\Support\Carbon;

/**
 * Pemasukan dan pengeluaran dari laporan kas (`LaporanKas`): per bulan dalam satu tahun ajaran, atau total per tahun
 * ajaran. Titipan tabungan, pindah dana, dan saldo awal tidak termasuk, sama seperti laporan.
 */
class GrafikArusKas implements PenyusunGrafik
{
    public function __construct(private LaporanKas $laporan, private BukuKas $buku) {}

    /**
     * Saringan tampilan, tahun ajaran (hanya tampilan per bulan), dan akun kas.
     */
    public function saringan(Akun $akun, array $diminta): array
    {
        $tampilan = SaringanGrafik::buat('tampilan', 'Tampilan', ['bulan' => 'Per Bulan', 'tahun' => 'Per Tahun Ajaran'], $diminta);

        return array_values(array_filter([
            $tampilan,
            $tampilan->nilai === 'bulan' ? PeriodeGrafik::saringan(PeriodeGrafik::tahunAjaran(), $diminta) : null,
            self::saringanAkunKas($diminta),
        ]));
    }

    /**
     * Saringan akun kas dengan pilihan semua akun.
     *
     * @param  array<string, mixed>  $diminta
     */
    public static function saringanAkunKas(array $diminta): SaringanGrafik
    {
        return SaringanGrafik::buat('akun', 'Akun Kas', ['semua' => 'Semua Akun'] + AkunKas::query()->orderBy('nama')->pluck('nama', 'id')->all(), $diminta);
    }

    /**
     * Dua garis: pemasukan dan pengeluaran.
     */
    public function susun(Akun $akun, array $nilai): array
    {
        $akunKas = $nilai['akun'] === 'semua' ? null : AkunKas::query()->find((int) $nilai['akun']);
        $kategori = [];
        $masuk = [];
        $keluar = [];

        if ($nilai['tampilan'] === 'bulan') {
            $tahun = TahunAjaran::query()->find((int) ($nilai['tahun'] ?? 0));

            foreach ($tahun === null ? [] : PeriodeGrafik::bulan($tahun, $this->buku->tanggalMulai()) as $bulan) {
                $laporan = $this->laporan->handle($bulan, $akunKas);
                $kategori[] = PeriodeGrafik::label($bulan);
                $masuk[] = $laporan['totalMasuk'];
                $keluar[] = $laporan['totalKeluar'];
            }
        } else {
            foreach (PeriodeGrafik::tahunAjaran()->reverse() as $tahun) {
                $bulan = PeriodeGrafik::bulan($tahun, $this->buku->tanggalMulai());

                if ($bulan === []) {
                    continue;
                }

                $laporan = array_map(fn (Carbon $b): array => $this->laporan->handle($b, $akunKas), $bulan);
                $kategori[] = $tahun->nama;
                $masuk[] = (int) array_sum(array_column($laporan, 'totalMasuk'));
                $keluar[] = (int) array_sum(array_column($laporan, 'totalKeluar'));
            }
        }

        return [new PanelGrafik(new Grafik(
            Grafik::GARIS,
            $kategori,
            [new SeriGrafik('Pemasukan', $masuk), new SeriGrafik('Pengeluaran', $keluar, 2)],
            satuan: Grafik::RUPIAH,
            pesanKosong: 'Belum ada catatan kas pada periode ini.',
        ), keterangan: 'Titipan tabungan, pindah dana, dan saldo awal tidak termasuk.')];
    }
}
