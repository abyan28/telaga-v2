<?php

namespace App\Support\Keuangan;

use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Keuangan\AkunKas;
use App\Support\Keuangan\LaporanKas as Kas;
use App\Support\Keuangan\LaporanTabungan as Tabungan;
use App\Support\Keuangan\RekapTunggakan as Tunggakan;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Mengubah laporan keuangan (kas, tabungan, tunggakan) menjadi bentuk tabel yang sama, supaya Excel dan PDF (spec 5.3)
 * memakai angka yang sama dengan halaman. Setiap laporan: judul, baris saringan, dan beberapa bagian bertabel. Jenis
 * kolom: `teks`, `angka`, `rupiah`, atau `tanggal`. Angka disimpan sebagai angka; pemformatan ada di penulis Excel dan PDF.
 *
 * @phpstan-type Bagian array{judul: string, kolom: list<string>, jenis: list<string>, baris: list<list<mixed>>, jumlah: list<mixed>|null}
 * @phpstan-type Laporan array{judul: string, saringan: list<string>, bagian: list<Bagian>, nama: string}
 */
class BentukLaporan
{
    /**
     * Laporan kas satu bulan, untuk satu akun atau semua akun.
     *
     * @return Laporan
     */
    public function kas(CarbonInterface $bulan, ?AkunKas $akun): array
    {
        $laporan = (new Kas)->handle($bulan, $akun);
        $uraian = ['teks', 'rupiah'];

        $ringkasan = [['Saldo awal', $laporan['saldoAwal']]];

        if ($laporan['saldoAwalBaru'] > 0) {
            $ringkasan[] = ['Saldo awal akun yang dibuat bulan ini', $laporan['saldoAwalBaru']];
        }

        array_push($ringkasan, ['Total uang masuk', $laporan['totalMasuk']], ['Total uang keluar', $laporan['totalKeluar']], ['Titipan tabungan masuk', $laporan['titipanMasuk']], ['Titipan tabungan keluar', $laporan['titipanKeluar']]);

        if ($akun !== null) {
            array_push($ringkasan, ['Pindah dana masuk', $laporan['pindahMasuk']], ['Pindah dana keluar', $laporan['pindahKeluar']]);
        }

        $ringkasan[] = ['Saldo akhir', $laporan['saldoAkhir']];

        $bagian = [
            ['judul' => 'Ringkasan', 'kolom' => ['Uraian', 'Jumlah'], 'jenis' => $uraian, 'baris' => $ringkasan, 'jumlah' => null],
            ['judul' => 'Uang Masuk', 'kolom' => ['Kategori', 'Jumlah'], 'jenis' => $uraian, 'baris' => array_map(fn (array $b): array => [$b['kategori'], $b['jumlah']], $laporan['masuk']), 'jumlah' => ['Total uang masuk', $laporan['totalMasuk']]],
            ['judul' => 'Uang Keluar', 'kolom' => ['Kategori', 'Jumlah'], 'jenis' => $uraian, 'baris' => array_map(fn (array $b): array => [$b['kategori'], $b['jumlah']], $laporan['keluar']), 'jumlah' => ['Total uang keluar', $laporan['totalKeluar']]],
        ];

        if ($akun === null) {
            $bagian[] = [
                'judul' => 'Saldo Akhir per Akun',
                'kolom' => ['Akun', 'Saldo akhir'],
                'jenis' => $uraian,
                'baris' => [
                    ...array_map(fn (array $b): array => [$b['nama'], $b['saldoAkhir']], $laporan['perAkun']),
                    ['Total saldo semua akun', $laporan['saldoAkhir']],
                    ['Total saldo tabungan semua murid', $laporan['saldoTabungan']],
                ],
                'jumlah' => ['Uang milik sekolah', $laporan['uangSekolah']],
            ];
        }

        $nama = $laporan['bulan']->locale('id')->translatedFormat('F Y');

        return [
            'judul' => 'Laporan Kas',
            'saringan' => ['Bulan: '.$nama, 'Akun: '.($akun === null ? 'Semua akun' : $akun->nama), 'Buku bulan ini '.($laporan['ditutup'] ? 'sudah ditutup' : 'belum ditutup')],
            'bagian' => $bagian,
            'nama' => 'laporan-kas-'.$laporan['bulan']->format('Y-m').($akun === null ? '' : '-'.str($akun->nama)->slug()),
        ];
    }

    /**
     * Laporan tabungan: rekap periode dan saldo per kelas.
     *
     * @return Laporan
     */
    public function tabungan(CarbonInterface $dari, CarbonInterface $sampai): array
    {
        $laporan = (new Tabungan)->handle($dari, $sampai);
        $uraian = ['teks', 'rupiah'];

        $baris = [['Saldo awal periode', $laporan['saldoAwal']]];

        foreach ($laporan['perJenis'] as $jenis) {
            $baris[] = [$jenis['jenis'], $jenis['jumlah']];
        }

        $kelas = array_map(fn (array $b): array => [$b['kelas'], $b['anak'], $b['saldo']], $laporan['perKelas']);

        return [
            'judul' => 'Laporan Tabungan',
            'saringan' => ['Periode: '.$laporan['dari']->format('d/m/Y').' sampai '.$laporan['sampai']->format('d/m/Y')],
            'bagian' => [
                ['judul' => 'Rekap Periode', 'kolom' => ['Uraian', 'Jumlah'], 'jenis' => $uraian, 'baris' => $baris, 'jumlah' => ['Saldo akhir', $laporan['saldoAkhir']]],
                [
                    'judul' => 'Saldo per Kelas',
                    'kolom' => ['Kelas', 'Anak', 'Saldo'],
                    'jenis' => ['teks', 'angka', 'rupiah'],
                    'baris' => $kelas,
                    'jumlah' => ['Jumlah', array_sum(array_column($laporan['perKelas'], 'anak')), array_sum(array_column($laporan['perKelas'], 'saldo'))],
                ],
            ],
            'nama' => 'laporan-tabungan-'.$laporan['dari']->format('Y-m-d').'-sd-'.$laporan['sampai']->format('Y-m-d'),
        ];
    }

    /**
     * Rekap tunggakan: ringkasan, rekap per kelas, dan daftar murid bertunggakan (dibatasi ke satu kelas jika diisi).
     *
     * @return Laporan
     */
    public function tunggakan(?int $kelasId = null): array
    {
        $rekap = new Tunggakan;
        $ringkasan = $rekap->ringkasan();
        $perKelas = $rekap->perKelas();

        $murid = $rekap->kueriMurid()
            ->when($kelasId !== null, fn ($q) => $q->whereIn('murid.id', PenempatanKelas::query()->berlakuPada(now())->where('kelas_id', $kelasId)->select('murid_id')))
            ->orderByDesc('total_tunggakan')
            ->orderBy('nama_lengkap')
            ->get()
            ->map(fn (Murid $m): array => [
                $m->nama_lengkap,
                $m->penempatanHariIni->kelas->nama ?? Tunggakan::TANPA_KELAS,
                (int) $m->getAttribute('jumlah_tunggakan'),
                $m->getAttribute('tunggakan_tertua') === null ? null : Carbon::parse((string) $m->getAttribute('tunggakan_tertua')),
                (int) $m->getAttribute('total_tunggakan'),
            ])->all();

        $kelasDipilih = $kelasId === null ? null : Kelas::query()->find($kelasId);

        return [
            'judul' => 'Rekap Tunggakan',
            'saringan' => ['Per tanggal: '.now()->format('d/m/Y'), 'Kelas: '.($kelasDipilih === null ? 'Semua kelas' : $kelasDipilih->nama)],
            'bagian' => [
                [
                    'judul' => 'Ringkasan',
                    'kolom' => ['Tagihan bertunggakan', 'Anak bertunggakan', 'Total tunggakan'],
                    'jenis' => ['angka', 'angka', 'rupiah'],
                    'baris' => [[$ringkasan['tagihan'], $ringkasan['anak'], $ringkasan['total']]],
                    'jumlah' => null,
                ],
                [
                    'judul' => 'Rekap per Kelas',
                    'kolom' => ['Kelas', 'Anak', 'Tagihan', 'Total tunggakan'],
                    'jenis' => ['teks', 'angka', 'angka', 'rupiah'],
                    'baris' => $perKelas->map(fn (array $b): array => [$b['kelas'], $b['anak'], $b['tagihan'], $b['total']])->all(),
                    'jumlah' => ['Jumlah', $ringkasan['anak'], $ringkasan['tagihan'], $ringkasan['total']],
                ],
                [
                    'judul' => 'Murid Bertunggakan',
                    'kolom' => ['Murid', 'Kelas', 'Jumlah tagihan', 'Jatuh tempo tertua', 'Total tunggakan'],
                    'jenis' => ['teks', 'teks', 'angka', 'tanggal', 'rupiah'],
                    'baris' => $murid,
                    'jumlah' => ['Jumlah ('.count($murid).' anak)', null, array_sum(array_column($murid, 2)), null, array_sum(array_column($murid, 4))],
                ],
            ],
            'nama' => 'rekap-tunggakan'.($kelasDipilih === null ? '' : '-'.str($kelasDipilih->nama)->slug()),
        ];
    }
}
