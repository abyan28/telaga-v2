<?php

namespace App\Support\Grafik\Staf;

use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Support\Grafik\Grafik;
use App\Support\Grafik\PanelGrafik;
use App\Support\Grafik\PeriodeGrafik;
use App\Support\Grafik\SeriGrafik;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\LaporanKas;
use Illuminate\Support\Carbon;

/**
 * Isi kas sekolah pada akhir bulan, dipisah menjadi uang sekolah dan titipan tabungan (permintaan pemilik projek,
 * 2026-12-08): uang tabungan ada di rekening sekolah, tetapi bukan pemasukan. Angkanya dari laporan kas semua akun.
 */
class GrafikUangKas implements PenyusunGrafik
{
    public function __construct(private LaporanKas $laporan, private BukuKas $buku) {}

    /**
     * Saringan tahun ajaran.
     */
    public function saringan(Akun $akun, array $diminta): array
    {
        return [PeriodeGrafik::saringan(PeriodeGrafik::tahunAjaran(), $diminta)];
    }

    /**
     * Batang bertumpuk: jumlah kedua bagian sama dengan saldo seluruh akun kas.
     */
    public function susun(Akun $akun, array $nilai): array
    {
        $tahun = TahunAjaran::query()->find((int) $nilai['tahun']);
        $bulan = $tahun === null ? [] : PeriodeGrafik::bulan($tahun, $this->buku->tanggalMulai());
        $laporan = array_map(fn (Carbon $b): array => $this->laporan->handle($b), $bulan);

        return [new PanelGrafik(new Grafik(
            Grafik::BATANG,
            array_map(PeriodeGrafik::label(...), $bulan),
            [
                new SeriGrafik('Uang sekolah', array_map(fn (array $l): int => (int) $l['uangSekolah'], $laporan)),
                new SeriGrafik('Titipan tabungan', array_map(fn (array $l): int => (int) $l['saldoTabungan'], $laporan), 2),
            ],
            satuan: Grafik::RUPIAH,
            susun: true,
            catatan: 'Jumlah kedua bagian sama dengan saldo seluruh akun kas.',
            pesanKosong: 'Belum ada saldo kas pada periode ini.',
        ), keterangan: 'Tabungan adalah titipan: uangnya ada di kas sekolah, tetapi tidak dihitung sebagai pemasukan.')];
    }
}
