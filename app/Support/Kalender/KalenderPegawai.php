<?php

namespace App\Support\Kalender;

use App\Enums\Absensi\StatusAbsensiPegawai;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\HariLibur;
use App\Models\Sistem\Akun;
use App\Support\Absensi\RekapPegawai;
use Illuminate\Support\Carbon;

/**
 * Isi kalender bulanan satu pegawai untuk Absen Saya dan rincian Rekap Bulanan (Task 14.19). Memakai `RekapPegawai::hari()`
 * (satu kueri catatan) ditambah satu kueri hari libur, sehingga jumlah kueri tidak bergantung pada banyak hari.
 *
 * @phpstan-import-type Hari from RekapPegawai
 */
class KalenderPegawai
{
    public function __construct(private RekapPegawai $rekap) {}

    /**
     * Sel, keterangan, dan daftar hari satu bulan untuk satu pegawai.
     *
     * @return array{sel: array<string, SelKalender>, ket: array<string, array<string, mixed>>, hari: list<Hari>, jenis: array<string, string>}
     */
    public function susun(Akun $pegawai, Carbon $bulan): array
    {
        $akhir = $bulan->copy()->endOfMonth()->startOfDay();
        $hari = $this->rekap->hari($pegawai, $bulan, $akhir);
        $libur = HariLibur::query()->where('pegawai_tetap_masuk', false)
            ->whereDate('tanggal_mulai', '<=', $akhir->toDateString())->whereDate('tanggal_selesai', '>=', $bulan->toDateString())->get();
        $perTanggal = [];

        foreach ($hari as $h) {
            $perTanggal[$h['tanggal']->toDateString()] = $h;
        }

        $sel = [];
        $ket = [];
        $jenis = [];

        for ($d = $bulan->copy(); $d->month === $bulan->month; $d->addDay()) {
            $tgl = $d->toDateString();
            $h = $perTanggal[$tgl] ?? null;
            $l = $libur->first(fn (HariLibur $x): bool => $x->tanggal_mulai->toDateString() <= $tgl && $x->tanggal_selesai->toDateString() >= $tgl);

            if ($h === null) {
                if ($l !== null) {
                    $sel[$tgl] = new SelKalender(label: 'libur '.$l->keterangan, huruf: 'L', warna: 'libur');
                    $ket[$tgl] = ['judul' => 'Libur', 'warna' => 'libur', 'libur' => $l->keterangan];
                } else {
                    $sel[$tgl] = SelKalender::kosong();
                }

                continue;
            }

            [$huruf, $warna, $nama] = $this->tampilan($h);

            if ($h['status'] === StatusAbsensiPegawai::TidakHadir) {
                $jenis[$huruf][$nama] = $nama;
            }

            $sel[$tgl] = new SelKalender(label: $nama, huruf: $huruf, warna: $warna, tanda: $h['tanda'] !== []);
            $ket[$tgl] = [
                'judul' => $nama,
                'warna' => $warna,
                'masuk' => AbsensiPegawai::jam($h['catatan']?->jam_masuk),
                'pulang' => AbsensiPegawai::jam($h['catatan']?->jam_pulang),
                'tampilJam' => $h['status'] === StatusAbsensiPegawai::Hadir,
                'tanda' => $h['tanda'],
                'keterangan' => $h['catatan']?->keterangan,
            ];
        }

        ksort($jenis);

        return ['sel' => $sel, 'ket' => $ket, 'hari' => $hari, 'jenis' => array_map(fn (array $nama): string => implode(' atau ', $nama), $jenis)];
    }

    /**
     * Legenda kalender pegawai: Hadir, jenis ketidakhadiran yang muncul bulan itu, Tanpa keterangan, Libur, dan penanda tanda.
     *
     * @param  array<string, string>  $jenis  huruf ke nama jenis, dari `susun()`
     * @return list<array{huruf?: string, warna: string, teks: string}>
     */
    public static function legenda(array $jenis): array
    {
        $daftar = [['huruf' => 'H', 'warna' => 'hadir', 'teks' => 'Hadir']];

        foreach ($jenis as $huruf => $nama) {
            $daftar[] = ['huruf' => (string) $huruf, 'warna' => 'info', 'teks' => $nama];
        }

        return [
            ...$daftar,
            ['huruf' => '–', 'warna' => 'bahaya', 'teks' => 'Tanpa keterangan'],
            ['huruf' => 'L', 'warna' => 'libur', 'teks' => 'Libur'],
            ['warna' => 'titik', 'teks' => 'Ada tanda (terlambat, pulang cepat, tidak absen pulang)'],
        ];
    }

    /**
     * Huruf, warna, dan nama status satu hari. Jenis ketidakhadiran memakai huruf pertama namanya dan warna info.
     *
     * @param  Hari  $h
     * @return array{0: string, 1: string, 2: string}
     */
    private function tampilan(array $h): array
    {
        return match ($h['status']) {
            StatusAbsensiPegawai::Hadir => ['H', 'hadir', 'Hadir'],
            StatusAbsensiPegawai::TidakHadir => [
                mb_strtoupper(mb_substr($h['catatan']?->jenisKetidakhadiran->nama ?? 'T', 0, 1)),
                'info',
                $h['catatan']?->jenisKetidakhadiran->nama ?? 'Tidak hadir',
            ],
            StatusAbsensiPegawai::TanpaKeterangan => ['–', 'bahaya', 'Tanpa keterangan'],
            StatusAbsensiPegawai::BelumAbsen => ['·', 'belum', 'Belum absen'],
        };
    }
}
