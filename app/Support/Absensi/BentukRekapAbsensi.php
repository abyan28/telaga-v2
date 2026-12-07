<?php

namespace App\Support\Absensi;

use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\Semester;
use Carbon\CarbonInterface;

/**
 * Mengubah rekap absensi satu kelas menjadi bentuk tabel yang sama untuk halaman, Excel, dan PDF (spec 6.2), dengan
 * bentuk laporan yang dipakai `BukuLaporan` dan tampilan cetak laporan keuangan.
 *
 * @phpstan-import-type Laporan from \App\Support\Keuangan\BentukLaporan
 */
class BentukRekapAbsensi
{
    public function __construct(private RekapAbsensi $rekap) {}

    /**
     * Rekap per murid untuk satu bulan (`$periode` tanggal bulan itu) atau satu semester (`$periode` semester).
     *
     * @return Laporan
     */
    public function susun(Kelas $kelas, CarbonInterface|Semester $periode): array
    {
        $kelas->loadMissing('tahunAjaran');
        $kolom = ['Murid', 'Hadir', 'Sakit', 'Izin', 'Alpa', 'Belum diisi'];
        $jenis = ['teks', 'angka', 'angka', 'angka', 'angka', 'angka'];

        if ($periode instanceof Semester) {
            $nama = 'Semester '.$periode->jenis->label().' '.$kelas->tahunAjaran->nama;
            $hari = $this->rekap->hariEfektif($periode->tanggal_mulai, $periode->tanggal_selesai);
            $murid = PenempatanKelas::query()->with('murid')->where('kelas_id', $kelas->id)
                ->bertumpuk($periode->tanggal_mulai, $periode->tanggal_selesai)->get()->pluck('murid')->unique('id')->sortBy('nama_lengkap');
            $baris = $murid->map(function ($m) use ($periode): array {
                $h = $this->rekap->perMuridSemester($m, $periode);

                return [$m->nama_lengkap, $h['hadir'], $h['sakit'], $h['izin'], $h['alpa'], $h['belum']];
            })->values()->all();
            $berkas = 'semester-'.$periode->jenis->value;
        } else {
            $nama = $periode->locale('id')->translatedFormat('F Y');
            $rekap = $this->rekap->perKelasBulan($kelas, $periode);
            $hari = array_fill(0, $rekap['hariEfektif'], null);
            $baris = array_map(fn (array $b): array => [$b['murid']->nama_lengkap, $b['hadir'], $b['sakit'], $b['izin'], $b['alpa'], $b['belum']], $rekap['baris']);
            $berkas = $periode->format('Y-m');
        }

        $jumlah = ['Jumlah'];

        foreach ([1, 2, 3, 4, 5] as $i) {
            $jumlah[] = array_sum(array_column($baris, $i));
        }

        return [
            'judul' => "Rekap Absensi Kelas {$kelas->nama}",
            'saringan' => ["Periode: {$nama}", 'Hari efektif sampai hari ini: '.count($hari).' hari'],
            'bagian' => [['judul' => $nama, 'kolom' => $kolom, 'jenis' => $jenis, 'baris' => $baris, 'jumlah' => $baris === [] ? null : $jumlah]],
            'nama' => 'rekap-absensi-'.str($kelas->nama)->slug().'-'.$berkas,
        ];
    }
}
