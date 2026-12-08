<?php

namespace App\Support\Grafik;

use App\Enums\Keuangan\StatusTagihan;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\Tagihan;
use App\Support\Absensi\RekapAbsensi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Grafik satu anak di portal wali (spec 7A.4): kehadiran, saldo tabungan, dan tagihan dalam satu tahun ajaran.
 * Pemanggil memberi data yang sudah dibatasi ke anak milik wali.
 */
class GrafikWali
{
    public function __construct(private RekapAbsensi $rekap) {}

    /**
     * Persen hadir per bulan sampai bulan berjalan.
     */
    public function kehadiran(Murid $murid, TahunAjaran $tahun): Grafik
    {
        $bulan = PeriodeGrafik::bulan($tahun);

        return new Grafik(
            Grafik::GARIS,
            array_map(PeriodeGrafik::label(...), $bulan),
            [new SeriGrafik('Hadir', array_map(fn (Carbon $b): ?float => RekapAbsensi::persenHadir($this->rekap->perMuridBulan($murid, $b)['hitungan']), $bulan))],
            satuan: Grafik::PERSEN,
            pesanKosong: 'Belum ada absensi yang diisi pada tahun ajaran ini.',
        );
    }

    /**
     * Saldo tabungan pada akhir setiap bulan, dari saldo berjalan riwayat tabungan. Bulan sebelum mutasi pertama
     * dikosongkan.
     *
     * @param  list<array{tanggal: string, saldo: int}>  $riwayat  hasil `BukuTabungan::riwayat()`, terbaru di atas
     */
    public function tabungan(array $riwayat, TahunAjaran $tahun): Grafik
    {
        $bulan = PeriodeGrafik::bulan($tahun);
        $mutasi = array_map(
            fn (array $baris): array => [Carbon::createFromFormat('d/m/Y', $baris['tanggal'])?->format('Y-m') ?? '', $baris['saldo']],
            $riwayat,
        );

        $saldo = array_map(function (Carbon $b) use ($mutasi): ?int {
            foreach ($mutasi as [$periode, $sisa]) {
                if ($periode <= $b->format('Y-m')) {
                    return $sisa;
                }
            }

            return null;
        }, $bulan);

        return new Grafik(
            Grafik::GARIS,
            array_map(PeriodeGrafik::label(...), $bulan),
            [new SeriGrafik('Saldo', $saldo)],
            satuan: Grafik::RUPIAH,
            pesanKosong: 'Belum ada tabungan pada tahun ajaran ini.',
        );
    }

    /**
     * Terbayar dan belum dibayar per bulan tagihan (alur 6), tanpa tagihan Dibatalkan. Bulan yang belum tiba hanya
     * tampil jika sudah ada tagihannya.
     *
     * @param  Collection<int, Tagihan>  $tagihan
     */
    public function tagihan(Collection $tagihan, TahunAjaran $tahun): Grafik
    {
        $perBulan = $tagihan->reject(fn (Tagihan $t): bool => $t->status === StatusTagihan::Dibatalkan)
            ->groupBy(fn (Tagihan $t): string => ($t->bulan ?? $t->jatuh_tempo)->format('Y-m'));

        $semua = [];
        $akhir = $tahun->tanggal_selesai->copy()->startOfMonth();

        for ($b = $tahun->tanggal_mulai->copy()->startOfMonth(); $b->lte($akhir); $b = $b->copy()->addMonthNoOverflow()) {
            $semua[] = $b->copy();
        }

        $terisi = array_filter($semua, fn (Carbon $b): bool => $perBulan->has($b->format('Y-m')));
        $sampai = max(today()->format('Y-m'), $terisi === [] ? '' : end($terisi)->format('Y-m'));
        $bulan = $terisi === [] ? [] : array_values(array_filter($semua, fn (Carbon $b): bool => $b->format('Y-m') <= $sampai));
        $jumlah = fn (callable $hitung): array => array_map(fn (Carbon $b): int => (int) ($perBulan->get($b->format('Y-m'))?->sum($hitung) ?? 0), $bulan);

        return new Grafik(
            Grafik::BATANG,
            array_map(PeriodeGrafik::label(...), $bulan),
            [
                new SeriGrafik('Terbayar', $jumlah(fn (Tagihan $t): int => $t->terbayar)),
                new SeriGrafik('Belum dibayar', $jumlah(fn (Tagihan $t): int => $t->sisa()), 2),
            ],
            satuan: Grafik::RUPIAH,
            susun: true,
            pesanKosong: 'Belum ada tagihan pada tahun ajaran ini.',
        );
    }
}
