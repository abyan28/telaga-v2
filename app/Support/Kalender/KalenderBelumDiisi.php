<?php

namespace App\Support\Kalender;

use App\Models\Kesiswaan\Kelas;
use App\Support\Absensi\RekapAbsensi;
use Illuminate\Support\Carbon;

/**
 * Isi kalender bulanan halaman Belum Diisi (Task 14.19): jumlah kelas yang absensinya belum disimpan per tanggal.
 * Batas kelas yang boleh dilihat ditentukan pemanggil lewat `$idKelas`.
 */
class KalenderBelumDiisi
{
    public function __construct(private RekapAbsensi $rekap) {}

    /**
     * Sel dan keterangan satu bulan. Keterangan hanya ada untuk tanggal yang punya kelas belum diisi.
     *
     * @param  list<int>|null  $idKelas
     * @return array{sel: array<string, SelKalender>, ket: array<string, array{kelas: list<Kelas>}>, jumlah: int}
     */
    public function susun(Carbon $bulan, ?array $idKelas): array
    {
        $perTanggal = [];

        foreach ($this->rekap->belumDiisi($idKelas, $bulan) as $baris) {
            $perTanggal[$baris['tanggal']->toDateString()][] = $baris['kelas'];
        }

        $sel = [];
        $ket = [];

        for ($hari = $bulan->copy(); $hari->month === $bulan->month; $hari->addDay()) {
            $tgl = $hari->toDateString();
            $kelas = $perTanggal[$tgl] ?? [];

            if ($kelas === []) {
                $sel[$tgl] = SelKalender::kosong();

                continue;
            }

            $sel[$tgl] = new SelKalender(label: count($kelas).' kelas belum diisi', huruf: (string) count($kelas), warna: 'jumlah');
            $ket[$tgl] = ['kelas' => $kelas];
        }

        return ['sel' => $sel, 'ket' => $ket, 'jumlah' => array_sum(array_map('count', $perTanggal))];
    }
}
