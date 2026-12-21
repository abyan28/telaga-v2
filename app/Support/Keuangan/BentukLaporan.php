<?php

namespace App\Support\Keuangan;

use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\TransaksiKas;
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
     * Laporan kas satu periode, untuk satu akun atau semua akun. Dengan `$perBulan` dan periode lebih dari sebulan
     * (Excel, Task 14.8), Ringkasan, Uang Masuk, dan Uang Keluar diberi kolom per bulan ditambah kolom Total.
     *
     * @return Laporan
     */
    public function kas(PeriodeLaporan $periode, ?AkunKas $akun, bool $perBulan = false): array
    {
        $laporan = (new Kas)->handle($periode->dari, $akun, $periode->sampai);
        $uraian = ['teks', 'rupiah'];

        if ($perBulan && $periode->lebihDariSebulan()) {
            $bagian = $this->kasPerBulan($periode, $akun);
        } else {
            $bagian = [
                ['judul' => 'Ringkasan', 'kolom' => ['Uraian', 'Jumlah'], 'jenis' => $uraian, 'baris' => array_map(fn (array $b): array => [$b[0], $b[1]], $this->ringkasanKas($laporan, $akun)), 'jumlah' => null],
                ['judul' => 'Uang Masuk', 'kolom' => ['Kategori', 'Jumlah'], 'jenis' => $uraian, 'baris' => array_map(fn (array $b): array => [$b['kategori'], $b['jumlah']], $laporan['masuk']), 'jumlah' => ['Total uang masuk', $laporan['totalMasuk']]],
                ['judul' => 'Uang Keluar', 'kolom' => ['Kategori', 'Jumlah'], 'jenis' => $uraian, 'baris' => array_map(fn (array $b): array => [$b['kategori'], $b['jumlah']], $laporan['keluar']), 'jumlah' => ['Total uang keluar', $laporan['totalKeluar']]],
            ];
        }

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

        return [
            'judul' => 'Laporan Kas',
            'saringan' => ['Periode: '.$periode->nama, 'Akun: '.($akun === null ? 'Semua akun' : $akun->nama)],
            'bagian' => $bagian,
            'nama' => 'laporan-kas-'.$periode->namaBerkas().($akun === null ? '' : '-'.str($akun->nama)->slug()),
        ];
    }

    /**
     * Mutasi Akun satu akun kas (Task 14.11): ringkasan periode dan semua baris dengan saldo berjalan.
     *
     * @return Laporan
     */
    public function mutasi(AkunKas $akun, CarbonInterface $dari, CarbonInterface $sampai): array
    {
        $mutasi = new MutasiAkun;
        $ringkasan = $mutasi->handle($akun, $dari, $sampai);
        $uraian = ['teks', 'rupiah'];

        $baris = $mutasi->kueri($akun, $dari, $sampai)->with(MutasiAkun::RELASI)->get()->map(function (TransaksiKas $b) use ($akun): array {
            $tampil = MutasiAkun::tampil($b, $akun->id);
            // Di Excel dan PDF kolom Masuk dan Keluar berisi angka positif, dan baris koreksi bernilai negatif (mengurangi kolomnya).
            $nilai = $b->adalahPembalik() ? -$b->nominal : $b->nominal;

            return [
                $b->tanggal->format('d/m/Y'),
                trim(MutasiAkun::uraian($b).(($r = MutasiAkun::rincian($b)) === null ? '' : ' ('.$r.')')),
                $tampil['arah'] === 'masuk' ? $nilai : null,
                $tampil['arah'] === 'keluar' ? $nilai : null,
                (int) $b->getAttribute('saldo'),
            ];
        })->all();

        $totalMasuk = array_sum(array_column($baris, 2));
        $totalKeluar = array_sum(array_column($baris, 3));

        return [
            'judul' => 'Mutasi Akun',
            'saringan' => ['Akun: '.$akun->nama, 'Periode: '.$dari->format('d/m/Y').' sampai '.$sampai->format('d/m/Y')],
            'bagian' => [
                [
                    'judul' => 'Ringkasan',
                    'kolom' => ['Uraian', 'Jumlah'],
                    'jenis' => $uraian,
                    'baris' => [
                        ['Saldo awal', $ringkasan['saldoAwal']],
                        ['Uang masuk', $ringkasan['masuk']],
                        ['Uang keluar', $ringkasan['keluar']],
                        ['Pindah dana bersih', $ringkasan['pindahBersih']],
                    ],
                    'jumlah' => ['Saldo akhir', $ringkasan['saldoAkhir']],
                ],
                [
                    'judul' => 'Mutasi',
                    'kolom' => ['Tanggal', 'Keterangan', 'Masuk', 'Keluar', 'Saldo'],
                    'jenis' => ['teks', 'teks', 'rupiah', 'rupiah', 'rupiah'],
                    'baris' => $baris,
                    'jumlah' => ['Total', '', $totalMasuk, $totalKeluar, $ringkasan['saldoAkhir']],
                ],
            ],
            'nama' => 'mutasi-akun-'.str($akun->nama)->slug().'-'.$dari->format('Y-m-d').'-'.$sampai->format('Y-m-d'),
        ];
    }

    /**
     * Laporan tabungan: rekap periode dan saldo per kelas pada akhir periode. Dengan `$perBulan` dan periode lebih dari
     * sebulan (Excel), Rekap Periode diberi kolom per bulan ditambah kolom Total.
     *
     * @return Laporan
     */
    public function tabungan(PeriodeLaporan $periode, bool $perBulan = false): array
    {
        $pembaca = new Tabungan;
        $laporan = $pembaca->handle($periode->dari, $periode->sampai);
        $uraian = ['teks', 'rupiah'];

        if ($perBulan && $periode->lebihDariSebulan()) {
            $perBulanan = array_map(fn (Carbon $b): array => $pembaca->handle($b, $b->copy()->endOfMonth()->startOfDay()), $periode->daftarBulan());
            $baris = [['Saldo awal periode', ...array_column($perBulanan, 'saldoAwal'), $laporan['saldoAwal']]];

            foreach ($laporan['perJenis'] as $i => $jenis) {
                $baris[] = [$jenis['jenis'], ...array_map(fn (array $l): int => $l['perJenis'][$i]['jumlah'], $perBulanan), $jenis['jumlah']];
            }

            $rekap = [
                'judul' => 'Rekap Periode',
                'kolom' => ['Uraian', ...$this->judulBulan($periode), 'Total'],
                'jenis' => ['teks', ...array_fill(0, count($perBulanan) + 1, 'rupiah')],
                'baris' => $baris,
                'jumlah' => ['Saldo akhir', ...array_column($perBulanan, 'saldoAkhir'), $laporan['saldoAkhir']],
            ];
        } else {
            $baris = [['Saldo awal periode', $laporan['saldoAwal']]];

            foreach ($laporan['perJenis'] as $jenis) {
                $baris[] = [$jenis['jenis'], $jenis['jumlah']];
            }

            $rekap = ['judul' => 'Rekap Periode', 'kolom' => ['Uraian', 'Jumlah'], 'jenis' => $uraian, 'baris' => $baris, 'jumlah' => ['Saldo akhir', $laporan['saldoAkhir']]];
        }

        $kelas = array_map(fn (array $b): array => [$b['kelas'], $b['anak'], $b['saldo']], $laporan['perKelas']);

        return [
            'judul' => 'Laporan Tabungan',
            'saringan' => ['Periode: '.$periode->nama.' ('.$periode->dari->format('d/m/Y').' sampai '.$periode->sampai->format('d/m/Y').')'],
            'bagian' => [
                $rekap,
                [
                    'judul' => 'Saldo per Kelas',
                    'kolom' => ['Kelas', 'Anak', 'Saldo'],
                    'jenis' => ['teks', 'angka', 'rupiah'],
                    'baris' => $kelas,
                    'jumlah' => ['Jumlah', array_sum(array_column($laporan['perKelas'], 'anak')), array_sum(array_column($laporan['perKelas'], 'saldo'))],
                ],
            ],
            'nama' => 'laporan-tabungan-'.$periode->namaBerkas(),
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

    /**
     * Baris ringkasan laporan kas: label, jumlah, dan cara menggabungkannya untuk kolom Total per bulan (`awal` mengambil
     * bulan pertama, `akhir` bulan terakhir, `jumlah` dijumlahkan).
     *
     * @param  array<string, mixed>  $laporan
     * @return list<array{0: string, 1: int|null, 2: string, 3: string}>
     */
    private function ringkasanKas(array $laporan, ?AkunKas $akun): array
    {
        $baris = [['Saldo awal', $laporan['saldoAwal'], 'awal', 'saldoAwal']];

        if ($laporan['saldoAwalBaru'] > 0) {
            $baris[] = ['Saldo awal akun yang dibuat di periode ini', $laporan['saldoAwalBaru'], 'jumlah', 'saldoAwalBaru'];
        }

        array_push(
            $baris,
            ['Total uang masuk', $laporan['totalMasuk'], 'jumlah', 'totalMasuk'],
            ['Total uang keluar', $laporan['totalKeluar'], 'jumlah', 'totalKeluar'],
            ['Titipan tabungan masuk', $laporan['titipanMasuk'], 'jumlah', 'titipanMasuk'],
            ['Titipan tabungan keluar', $laporan['titipanKeluar'], 'jumlah', 'titipanKeluar'],
        );

        if ($akun !== null) {
            array_push($baris, ['Pindah dana masuk', $laporan['pindahMasuk'], 'jumlah', 'pindahMasuk'], ['Pindah dana keluar', $laporan['pindahKeluar'], 'jumlah', 'pindahKeluar']);
        }

        $baris[] = ['Saldo akhir', $laporan['saldoAkhir'], 'akhir', 'saldoAkhir'];

        return $baris;
    }

    /**
     * Bagian Ringkasan, Uang Masuk, dan Uang Keluar berkolom per bulan untuk Excel periode lebih dari sebulan. Kolom
     * Total memakai laporan seluruh periode, sehingga sama dengan angka di halaman.
     *
     * @return list<Bagian>
     */
    private function kasPerBulan(PeriodeLaporan $periode, ?AkunKas $akun): array
    {
        $pembaca = new Kas;
        $semua = $pembaca->handle($periode->dari, $akun, $periode->sampai);
        $bulanan = array_map(fn (Carbon $b): array => $pembaca->handle($b, $akun), $periode->daftarBulan());
        $kolom = [...$this->judulBulan($periode), 'Total'];
        $jenis = ['teks', ...array_fill(0, count($kolom), 'rupiah')];

        $ringkasan = array_map(
            fn (array $b): array => [$b[0], ...array_map(fn (array $l): int => (int) $l[$b[3]], $bulanan), $b[1]],
            $this->ringkasanKas($semua, $akun),
        );

        $perKategori = function (string $arah) use ($semua, $bulanan): array {
            return array_map(function (array $kategori) use ($arah, $bulanan): array {
                $isi = array_map(function (array $l) use ($arah, $kategori): int {
                    $cocok = array_values(array_filter($l[$arah], fn (array $b): bool => $b['kategori'] === $kategori['kategori']));

                    return $cocok === [] ? 0 : $cocok[0]['jumlah'];
                }, $bulanan);

                return [$kategori['kategori'], ...$isi, $kategori['jumlah']];
            }, $semua[$arah]);
        };

        return [
            ['judul' => 'Ringkasan', 'kolom' => ['Uraian', ...$kolom], 'jenis' => $jenis, 'baris' => $ringkasan, 'jumlah' => null],
            ['judul' => 'Uang Masuk', 'kolom' => ['Kategori', ...$kolom], 'jenis' => $jenis, 'baris' => $perKategori('masuk'), 'jumlah' => ['Total uang masuk', ...array_column($bulanan, 'totalMasuk'), $semua['totalMasuk']]],
            ['judul' => 'Uang Keluar', 'kolom' => ['Kategori', ...$kolom], 'jenis' => $jenis, 'baris' => $perKategori('keluar'), 'jumlah' => ['Total uang keluar', ...array_column($bulanan, 'totalKeluar'), $semua['totalKeluar']]],
        ];
    }

    /**
     * Judul kolom per bulan, misalnya "Jan 2027".
     *
     * @return list<string>
     */
    private function judulBulan(PeriodeLaporan $periode): array
    {
        return array_map(fn (Carbon $b): string => $b->locale('id')->translatedFormat('M Y'), $periode->daftarBulan());
    }
}
