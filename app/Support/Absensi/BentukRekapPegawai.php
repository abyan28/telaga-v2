<?php

namespace App\Support\Absensi;

use App\Models\Absensi\JenisKetidakhadiran;
use Carbon\CarbonInterface;

/**
 * Rekap pegawai satu bulan dalam bentuk tabel yang sama untuk halaman, Excel, dan PDF (spec 8.2).
 *
 * @phpstan-import-type Laporan from \App\Support\Keuangan\BentukLaporan
 */
class BentukRekapPegawai
{
    public function __construct(private RekapPegawai $rekap) {}

    /**
     * Satu baris per pegawai.
     *
     * @return Laporan
     */
    public function susun(CarbonInterface $bulan): array
    {
        return $this->susunDenganId($bulan)['laporan'];
    }

    /**
     * Rekap yang sama beserta id akun tiap baris menurut urutannya, untuk tombol Kalender di halaman (Task 14.19).
     *
     * @return array{laporan: Laporan, idPegawai: list<int>}
     */
    public function susunDenganId(CarbonInterface $bulan): array
    {
        $rekap = $this->rekap->bulan($bulan);
        $namaJenis = $rekap['jenis']->map(fn (JenisKetidakhadiran $j): string => $j->nama)->all();
        $kolom = ['Pegawai', 'Hari Kerja', 'Hadir', RekapPegawai::TERLAMBAT, RekapPegawai::PULANG_CEPAT, RekapPegawai::TIDAK_PULANG, ...$namaJenis, 'Tanpa Keterangan'];

        $baris = array_map(function (array $b) use ($rekap): array {
            $j = $b['jumlah'];

            return [
                $b['pegawai']->nama,
                $j['hari_kerja'],
                $j['hadir'],
                $j['terlambat'],
                $j['pulang_cepat'],
                $j['tidak_pulang'],
                ...$rekap['jenis']->map(fn (JenisKetidakhadiran $jenis): int => $j['jenis'][$jenis->id] ?? 0)->all(),
                $j['tanpa_keterangan'],
            ];
        }, $rekap['baris']);

        $nama = $bulan->locale('id')->translatedFormat('F Y');

        $laporan = [
            'judul' => 'Rekap Absensi Pegawai',
            'saringan' => ["Bulan: {$nama}", 'Hari dihitung sampai hari ini. Terlambat, Pulang cepat, dan Tidak absen pulang adalah bagian dari Hadir.'],
            'bagian' => [['judul' => $nama, 'kolom' => $kolom, 'jenis' => ['teks', ...array_fill(0, count($kolom) - 1, 'angka')], 'baris' => $baris, 'jumlah' => null]],
            'nama' => 'rekap-absensi-pegawai-'.$bulan->format('Y-m'),
        ];

        return ['laporan' => $laporan, 'idPegawai' => array_map(fn (array $b): int => $b['pegawai']->id, $rekap['baris'])];
    }
}
