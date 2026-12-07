<?php

namespace App\Support\Absensi;

use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\Izin;
use App\Models\Absensi\AbsensiKelas;
use App\Models\Absensi\AbsensiMurid;
use App\Models\Absensi\HariLibur;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Sistem\Akun;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Pembaca rekap absensi murid (alur 8, Absensi yang belum diisi dan Rekap absensi). Hari dihitung hanya sampai hari
 * ini. Hari efektif yang absensi kelasnya belum disimpan dihitung **Belum diisi**, meskipun sudah ada baris
 * `absensi_murid` dari pengajuan wali. Murid dihitung hanya pada hari penempatannya di kelas itu.
 *
 * @phpstan-type Hitungan array{hadir: int, sakit: int, izin: int, alpa: int, belum: int}
 */
class RekapAbsensi
{
    public function __construct(private KalenderSekolah $kalender) {}

    /**
     * Hari efektif dalam rentang, dipotong sampai hari ini kecuali `$sampaiHariIni` false (untuk pengajuan yang
     * tanggalnya ke depan). Semester dan hari libur dibaca sekali untuk seluruh rentang.
     *
     * @return list<Carbon>
     */
    public function hariEfektif(CarbonInterface $dari, CarbonInterface $sampai, bool $sampaiHariIni = true): array
    {
        $awal = Carbon::instance($dari)->startOfDay();
        $akhir = Carbon::instance($sampai)->startOfDay();

        if ($sampaiHariIni && $akhir->gt(today())) {
            $akhir = today();
        }

        if ($awal->gt($akhir)) {
            return [];
        }

        $rentang = [$awal->toDateString(), $akhir->toDateString()];
        $semester = Semester::query()->whereDate('tanggal_mulai', '<=', $rentang[1])->whereDate('tanggal_selesai', '>=', $rentang[0])->get();
        $libur = HariLibur::query()->whereDate('tanggal_mulai', '<=', $rentang[1])->whereDate('tanggal_selesai', '>=', $rentang[0])->get();
        $hasil = [];

        for ($hari = $awal->copy(); $hari->lte($akhir); $hari->addDay()) {
            $tanggal = $hari->toDateString();

            $dalamSemester = $semester->contains(fn (Semester $s): bool => $s->tanggal_mulai->toDateString() <= $tanggal && $s->tanggal_selesai->toDateString() >= $tanggal);
            $diLibur = $libur->contains(fn (HariLibur $l): bool => $l->tanggal_mulai->toDateString() <= $tanggal && $l->tanggal_selesai->toDateString() >= $tanggal);

            if ($dalamSemester && ! $diLibur && $this->kalender->hariSekolah($hari)) {
                $hasil[] = $hari->copy();
            }
        }

        return $hasil;
    }

    /**
     * Rekap satu kelas dalam satu bulan: satu baris per murid yang pernah ditempatkan di kelas itu pada bulan tersebut.
     *
     * @return array{hariEfektif: int, baris: list<array{murid: Murid, hadir: int, sakit: int, izin: int, alpa: int, belum: int}>}
     */
    public function perKelasBulan(Kelas $kelas, CarbonInterface $bulan): array
    {
        $hari = $this->hariEfektif($bulan->copy()->startOfMonth(), $bulan->copy()->endOfMonth());

        if ($hari === []) {
            return ['hariEfektif' => 0, 'baris' => []];
        }

        $penempatan = PenempatanKelas::query()->with('murid')->where('kelas_id', $kelas->id)
            ->bertumpuk($hari[0], $hari[array_key_last($hari)])->get();
        $disimpan = $this->absensiKelasDisimpan([$kelas->id], $hari);
        $catatan = $this->catatan($penempatan->pluck('murid_id')->all(), $hari);
        $baris = [];

        foreach ($penempatan->groupBy('murid_id') as $idMurid => $daftar) {
            $murid = $daftar->first()?->murid;

            if ($murid === null) {
                continue;
            }

            $hitungan = $this->kosong();

            foreach ($hari as $tanggal) {
                if ($daftar->contains(fn (PenempatanKelas $p): bool => $this->berlaku($p, $tanggal))) {
                    $this->tambah($hitungan, $kelas->id, $tanggal, (int) $idMurid, $disimpan, $catatan);
                }
            }

            $baris[] = ['murid' => $murid] + $hitungan;
        }

        usort($baris, fn (array $a, array $b): int => strcmp($a['murid']->nama_lengkap, $b['murid']->nama_lengkap));

        return ['hariEfektif' => count($hari), 'baris' => $baris];
    }

    /**
     * Rekap satu murid dalam satu semester, memakai kelas tempat murid ditempatkan pada setiap harinya.
     *
     * @return Hitungan
     */
    public function perMuridSemester(Murid $murid, Semester $semester): array
    {
        $hari = $this->hariEfektif($semester->tanggal_mulai, $semester->tanggal_selesai);
        $hitungan = $this->kosong();

        if ($hari === []) {
            return $hitungan;
        }

        $penempatan = PenempatanKelas::query()->where('murid_id', $murid->id)->bertumpuk($hari[0], $hari[array_key_last($hari)])->get();
        $disimpan = $this->absensiKelasDisimpan($penempatan->pluck('kelas_id')->unique()->all(), $hari);
        $catatan = $this->catatan([$murid->id], $hari);

        foreach ($hari as $tanggal) {
            $p = $penempatan->first(fn (PenempatanKelas $p): bool => $this->berlaku($p, $tanggal));

            if ($p !== null) {
                $this->tambah($hitungan, $p->kelas_id, $tanggal, $murid->id, $disimpan, $catatan);
            }
        }

        return $hitungan;
    }

    /**
     * Kelas dan tanggal hari efektif yang absensinya belum disimpan, terbaru dulu. Hanya kelas di tahun ajaran yang belum
     * Selesai, dan hanya tanggal yang kelasnya punya murid Aktif. `$idKelas` kosong berarti semua kelas.
     *
     * @param  list<int>|null  $idKelas
     * @return list<array{kelas: Kelas, tanggal: Carbon}>
     */
    public function belumDiisi(?array $idKelas = null): array
    {
        $kelas = Kelas::query()->with('tahunAjaran')
            ->whereHas('tahunAjaran', fn ($t) => $t->where('status', '!=', StatusTahunAjaran::Selesai))
            ->when($idKelas !== null, fn ($q) => $q->whereKey($idKelas))
            ->orderBy('nama')->get();

        if ($kelas->isEmpty()) {
            return [];
        }

        $dari = $kelas->map(fn (Kelas $k): Carbon => $k->tahunAjaran->tanggal_mulai)->sort()->first();
        $hari = $this->hariEfektif($dari, today());
        $disimpan = $this->absensiKelasDisimpan($kelas->pluck('id')->all(), $hari);
        $penempatan = PenempatanKelas::query()->whereIn('kelas_id', $kelas->pluck('id'))
            ->whereHas('murid', fn ($m) => $m->where('status', StatusMurid::Aktif))->get()->groupBy('kelas_id');
        $hasil = [];

        foreach ($kelas as $k) {
            foreach ($hari as $tanggal) {
                $dalamTahun = $tanggal->gte($k->tahunAjaran->tanggal_mulai) && $tanggal->lte($k->tahunAjaran->tanggal_selesai);

                if ($dalamTahun && ! isset($disimpan[$k->id.'|'.$tanggal->toDateString()]) && ($penempatan->get($k->id) ?? collect())->contains(fn (PenempatanKelas $p): bool => $this->berlaku($p, $tanggal))) {
                    $hasil[] = ['kelas' => $k, 'tanggal' => $tanggal];
                }
            }
        }

        usort($hasil, fn (array $a, array $b): int => [$b['tanggal']->timestamp, $a['kelas']->nama] <=> [$a['tanggal']->timestamp, $b['kelas']->nama]);

        return $hasil;
    }

    /**
     * Semester yang memuat tanggal itu, atau semester terakhir yang sudah dimulai.
     */
    public function semesterBerjalan(?CarbonInterface $pada = null): ?Semester
    {
        $hari = ($pada ?? today())->toDateString();

        return Semester::query()->whereDate('tanggal_mulai', '<=', $hari)->orderByDesc('tanggal_mulai')->first();
    }

    /**
     * Kelas yang boleh dilihat atau diisi akun: semua kelas bagi pemegang izin lihat atau koreksi, kelas yang sedang
     * diampu bagi pemegang izin kelas sendiri (hanya wali kelas jika `$hanyaWaliKelas`), dan null jika tidak berhak.
     * Pemegang `absensi.lihat` hanya melihat, sehingga `$untukMengisi` mensyaratkan izin koreksi atau kelas sendiri.
     *
     * @return Builder<Kelas>|null
     */
    public static function kelasUntuk(Akun $akun, bool $hanyaWaliKelas = false, bool $untukMengisi = false): ?Builder
    {
        $semua = $akun->punyaIzin(Izin::AbsensiKoreksi) || (! $untukMengisi && $akun->punyaIzin(Izin::AbsensiLihat));

        if ($semua) {
            return Kelas::query()->whereHas('tahunAjaran', fn ($t) => $t->where('status', '!=', StatusTahunAjaran::Selesai));
        }

        return $akun->punyaIzin(Izin::AbsensiCatatKelas) ? Kelas::query()->diampuOleh($akun, hanyaWaliKelas: $hanyaWaliKelas) : null;
    }

    /**
     * Penempatan berlaku pada tanggal itu.
     */
    private function berlaku(PenempatanKelas $p, Carbon $tanggal): bool
    {
        return $p->tanggal_mulai->lte($tanggal) && ($p->tanggal_selesai === null || $p->tanggal_selesai->gte($tanggal));
    }

    /**
     * Hitungan kosong.
     *
     * @return Hitungan
     */
    private function kosong(): array
    {
        return ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0, 'belum' => 0];
    }

    /**
     * Menambah satu hari ke hitungan: status dari catatan jika kelasnya sudah disimpan, selain itu Belum diisi.
     *
     * @param  Hitungan  $hitungan
     * @param  array<string, bool>  $disimpan
     * @param  array<string, AbsensiMurid>  $catatan
     */
    private function tambah(array &$hitungan, int $idKelas, Carbon $tanggal, int $idMurid, array $disimpan, array $catatan): void
    {
        $kunci = $tanggal->toDateString();
        $baris = $catatan[$idMurid.'|'.$kunci] ?? null;

        if (! isset($disimpan[$idKelas.'|'.$kunci]) || $baris === null) {
            $hitungan['belum']++;

            return;
        }

        $hitungan[$baris->status->value]++;
    }

    /**
     * Penanda kelas yang sudah disimpan, berkunci "idkelas|tanggal".
     *
     * @param  list<int>  $idKelas
     * @param  list<Carbon>  $hari
     * @return array<string, bool>
     */
    private function absensiKelasDisimpan(array $idKelas, array $hari): array
    {
        if ($hari === []) {
            return [];
        }

        return AbsensiKelas::query()->whereIn('kelas_id', $idKelas)
            ->whereBetween('tanggal', [$hari[0]->toDateString(), $hari[array_key_last($hari)]->toDateString()])
            ->get()->mapWithKeys(fn (AbsensiKelas $a): array => [$a->kelas_id.'|'.$a->tanggal->toDateString() => true])->all();
    }

    /**
     * Catatan murid, berkunci "idmurid|tanggal".
     *
     * @param  list<int>  $idMurid
     * @param  list<Carbon>  $hari
     * @return array<string, AbsensiMurid>
     */
    private function catatan(array $idMurid, array $hari): array
    {
        return AbsensiMurid::query()->whereIn('murid_id', $idMurid)
            ->whereBetween('tanggal', [$hari[0]->toDateString(), $hari[array_key_last($hari)]->toDateString()])
            ->get()->mapWithKeys(fn (AbsensiMurid $a): array => [$a->murid_id.'|'.$a->tanggal->toDateString() => $a])->all();
    }
}
