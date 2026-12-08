<?php

namespace App\Support\Grafik\Staf;

use App\Enums\Sistem\Izin;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Support\Absensi\RekapAbsensi;
use App\Support\Grafik\Grafik;
use App\Support\Grafik\PanelGrafik;
use App\Support\Grafik\PeriodeGrafik;
use App\Support\Grafik\SaringanGrafik;
use App\Support\Grafik\SeriGrafik;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Persen kehadiran murid per bulan dari rekap absensi: Hadir dibagi (Hadir + Sakit + Izin + Alpa). Hari Belum diisi
 * tidak dihitung (keputusan pemilik projek, 2026-12-08). Pemegang izin lihat atau koreksi absensi melihat semua kelas,
 * selain itu hanya kelas yang sedang diampu.
 */
class GrafikKehadiran implements PenyusunGrafik
{
    public function __construct(private RekapAbsensi $rekap) {}

    /**
     * Saringan tahun ajaran dan kelas, terbatas pada kelas yang boleh dilihat akun.
     */
    public function saringan(Akun $akun, array $diminta): array
    {
        $semuaKelas = $this->semuaKelas($akun);
        $tahun = PeriodeGrafik::tahunAjaran();

        if (! $semuaKelas) {
            $tahun = $tahun->only($this->kelas($akun)->pluck('tahun_ajaran_id')->all());
        }

        $saringanTahun = PeriodeGrafik::saringan($tahun, $diminta);
        $kelas = $this->kelas($akun)->where('tahun_ajaran_id', (int) $saringanTahun->nilai)->orderBy('nama')->pluck('nama', 'id')->all();

        return [
            $saringanTahun,
            SaringanGrafik::buat('kelas', 'Kelas', ['semua' => $semuaKelas ? 'Semua Kelas' : 'Semua Kelas Saya'] + $kelas, $diminta),
        ];
    }

    /**
     * Satu garis persen hadir per bulan.
     */
    public function susun(Akun $akun, array $nilai): array
    {
        $tahun = TahunAjaran::query()->find((int) $nilai['tahun']);
        $bulan = $tahun === null ? [] : PeriodeGrafik::bulan($tahun);
        $idKelas = $tahun === null ? [] : $this->kelas($akun)->where('tahun_ajaran_id', $tahun->id)
            ->when($nilai['kelas'] !== 'semua', fn (Builder $q) => $q->whereKey((int) $nilai['kelas']))
            ->pluck('id')->all();
        $hitungan = $this->rekap->perBulan(array_values($idKelas), $bulan);

        $persen = array_map(function (Carbon $b) use ($hitungan): ?float {
            $h = $hitungan[$b->format('Y-m')] ?? null;
            $dicatat = $h === null ? 0 : $h['hadir'] + $h['sakit'] + $h['izin'] + $h['alpa'];

            return $dicatat === 0 ? null : round($h['hadir'] * 100 / $dicatat, 1);
        }, $bulan);

        return [new PanelGrafik(new Grafik(
            Grafik::GARIS,
            array_map(PeriodeGrafik::label(...), $bulan),
            [new SeriGrafik('Hadir', $persen)],
            satuan: Grafik::PERSEN,
            pesanKosong: 'Belum ada absensi yang diisi.',
        ), keterangan: 'Persen hadir dari hari yang sudah diisi. Hari Belum diisi tidak dihitung.')];
    }

    /**
     * Apakah akun melihat semua kelas.
     */
    private function semuaKelas(Akun $akun): bool
    {
        return $akun->punyaIzin(Izin::AbsensiLihat) || $akun->punyaIzin(Izin::AbsensiKoreksi);
    }

    /**
     * Kelas yang boleh dilihat akun.
     *
     * @return Builder<Kelas>
     */
    private function kelas(Akun $akun): Builder
    {
        return $this->semuaKelas($akun) ? Kelas::query() : Kelas::query()->diampuOleh($akun);
    }
}
