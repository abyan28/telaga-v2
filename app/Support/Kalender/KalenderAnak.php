<?php

namespace App\Support\Kalender;

use App\Enums\Absensi\StatusAbsensi;
use App\Models\Absensi\HariLibur;
use App\Models\Kesiswaan\Murid;
use App\Support\Absensi\RekapAbsensi;
use Illuminate\Support\Carbon;

/**
 * Isi kalender bulanan absensi satu anak untuk portal wali (Task 14.19; halamannya dikerjakan Task 14.25). Memakai
 * `RekapAbsensi::hariMurid()` ditambah satu kueri hari libur, sehingga jumlah kueri tetap untuk satu bulan.
 * Pemanggil bertanggung jawab memastikan murid itu anak tertaut akun yang sedang masuk.
 */
class KalenderAnak
{
    public function __construct(private RekapAbsensi $rekap) {}

    /**
     * Sel, keterangan, dan hitungan satu bulan untuk satu anak.
     *
     * @return array{sel: array<string, SelKalender>, ket: array<string, array<string, mixed>>, hitungan: array{hadir: int, sakit: int, izin: int, alpa: int, belum: int}}
     */
    public function susun(Murid $murid, Carbon $bulan): array
    {
        $perTanggal = [];

        foreach ($this->rekap->hariMurid($murid, $bulan) as $h) {
            $perTanggal[$h['tanggal']->toDateString()] = $h;
        }

        $libur = HariLibur::query()
            ->whereDate('tanggal_mulai', '<=', $bulan->copy()->endOfMonth()->toDateString())->whereDate('tanggal_selesai', '>=', $bulan->toDateString())->get();
        $hitungan = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0, 'belum' => 0];
        $sel = [];
        $ket = [];

        for ($d = $bulan->copy(); $d->month === $bulan->month; $d->addDay()) {
            $tgl = $d->toDateString();
            $h = $perTanggal[$tgl] ?? null;

            if ($h === null) {
                $l = $libur->first(fn (HariLibur $x): bool => $x->tanggal_mulai->toDateString() <= $tgl && $x->tanggal_selesai->toDateString() >= $tgl);

                if ($l !== null) {
                    $sel[$tgl] = new SelKalender(label: 'libur '.$l->keterangan, huruf: 'L', warna: 'libur');
                    $ket[$tgl] = ['judul' => 'Libur', 'warna' => 'libur', 'keterangan' => $l->keterangan];
                } else {
                    $sel[$tgl] = SelKalender::kosong();
                }

                continue;
            }

            $status = $h['status'];
            $hitungan[$status->value ?? 'belum']++;
            [$huruf, $warna, $nama] = match ($status) {
                StatusAbsensi::Hadir => ['H', 'hadir', 'Hadir'],
                StatusAbsensi::Sakit => ['S', 'info', 'Sakit'],
                StatusAbsensi::Izin => ['I', 'peringatan', 'Izin'],
                StatusAbsensi::Alpa => ['A', 'bahaya', 'Alpa'],
                null => ['-', 'belum', 'Belum diisi guru'],
            };
            $sel[$tgl] = new SelKalender(label: $nama, huruf: $huruf, warna: $warna);
            $ket[$tgl] = ['judul' => $nama, 'warna' => $warna, 'keterangan' => $h['keterangan']];
        }

        return ['sel' => $sel, 'ket' => $ket, 'hitungan' => $hitungan];
    }
}
