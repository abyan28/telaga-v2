<?php

namespace App\Support\Absensi;

use App\Enums\Absensi\StatusAbsensi;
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
use stdClass;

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
                    $this->tambah($hitungan, $kelas->id, $tanggal->toDateString(), (int) $idMurid, $disimpan, $catatan);
                }
            }

            $baris[] = ['murid' => $murid] + $hitungan;
        }

        usort($baris, fn (array $a, array $b): int => strcmp($a['murid']->nama_lengkap, $b['murid']->nama_lengkap));

        return ['hariEfektif' => count($hari), 'baris' => $baris];
    }

    /**
     * Hitungan gabungan beberapa kelas per bulan, dengan aturan yang sama seperti `perKelasBulan()`, untuk grafik
     * kehadiran. Data dibaca sekali untuk seluruh rentang.
     *
     * @param  list<int>  $idKelas
     * @param  list<Carbon>  $bulan  awal setiap bulan, berurutan
     * @return array<string, Hitungan> berkunci `Y-m`
     */
    public function perBulan(array $idKelas, array $bulan): array
    {
        if ($idKelas === [] || $bulan === []) {
            return [];
        }

        $hari = $this->hariEfektif($bulan[0]->copy()->startOfMonth(), $bulan[array_key_last($bulan)]->copy()->endOfMonth());

        if ($hari === []) {
            return [];
        }

        $penempatan = PenempatanKelas::query()->whereIn('kelas_id', $idKelas)->bertumpuk($hari[0], $hari[array_key_last($hari)])->get();
        $disimpan = $this->absensiKelasDisimpan($idKelas, $hari);
        $catatan = $this->catatan($penempatan->pluck('murid_id')->unique()->values()->all(), $hari);
        $hasil = [];
        // Tanggal penempatan diubah ke teks sekali, karena dibandingkan untuk setiap hari dan setiap murid.
        $rentang = $penempatan->map(fn (PenempatanKelas $p): array => [$p->tanggal_mulai->toDateString(), $p->tanggal_selesai?->toDateString(), $p->kelas_id, $p->murid_id])->all();

        foreach ($hari as $tanggal) {
            $kunci = $tanggal->format('Y-m');
            $teks = $tanggal->toDateString();
            $hasil[$kunci] ??= $this->kosong();

            foreach ($rentang as [$mulai, $selesai, $kelas, $murid]) {
                if ($mulai <= $teks && ($selesai === null || $selesai >= $teks)) {
                    $this->tambah($hasil[$kunci], $kelas, $teks, $murid, $disimpan, $catatan);
                }
            }
        }

        return $hasil;
    }

    /**
     * Persen kehadiran untuk grafik (alur 8): Hadir dibagi hari yang sudah diisi. Null jika belum ada yang diisi.
     *
     * @param  array{hadir: int, sakit: int, izin: int, alpa: int}  $hitungan
     */
    public static function persenHadir(array $hitungan): ?float
    {
        $diisi = $hitungan['hadir'] + $hitungan['sakit'] + $hitungan['izin'] + $hitungan['alpa'];

        return $diisi === 0 ? null : round($hitungan['hadir'] * 100 / $diisi, 1);
    }

    /**
     * Rekap satu murid dalam satu semester, memakai kelas tempat murid ditempatkan pada setiap harinya. `$sampai`
     * memotong rentang lebih awal, misalnya tanggal akhir hitung rapor (alur 9, Kehadiran di rapor).
     *
     * @return Hitungan
     */
    public function perMuridSemester(Murid $murid, Semester $semester, ?CarbonInterface $sampai = null): array
    {
        return $this->banyakMuridSemester([$murid->id], $semester, $sampai)[$murid->id];
    }

    /**
     * Rekap semester beberapa murid sekaligus dengan jumlah kueri yang tetap, untuk daftar satu kelas.
     *
     * @param  list<int>  $idMurid
     * @return array<int, Hitungan> per id murid
     */
    public function banyakMuridSemester(array $idMurid, Semester $semester, ?CarbonInterface $sampai = null): array
    {
        $akhir = $sampai !== null && $sampai->lt($semester->tanggal_selesai) ? $sampai : $semester->tanggal_selesai;
        $hari = $this->hariEfektif($semester->tanggal_mulai, $akhir);
        $hasil = array_fill_keys($idMurid, $this->kosong());

        if ($hari === [] || $idMurid === []) {
            return $hasil;
        }

        $penempatan = PenempatanKelas::query()->whereIn('murid_id', $idMurid)->bertumpuk($hari[0], $hari[array_key_last($hari)])->get();
        $disimpan = $this->absensiKelasDisimpan($penempatan->pluck('kelas_id')->unique()->values()->all(), $hari);
        $catatan = $this->catatan($idMurid, $hari);
        $penempatan = $penempatan->groupBy('murid_id');

        foreach ($idMurid as $id) {
            foreach ($hari as $tanggal) {
                $p = $penempatan->get($id)?->first(fn (PenempatanKelas $p): bool => $this->berlaku($p, $tanggal));

                if ($p !== null) {
                    $this->tambah($hasil[$id], $p->kelas_id, $tanggal->toDateString(), $id, $disimpan, $catatan);
                }
            }
        }

        return $hasil;
    }

    /**
     * Rekap satu murid dalam satu bulan untuk portal wali (alur 8, Absensi yang dilihat wali): hitungan per status dan
     * tanggal murid tidak hadir (Sakit, Izin, Alpa) yang absensi kelasnya sudah disimpan, terlama dulu. Hari yang belum
     * disimpan tidak masuk daftar tanggal, hanya hitungan Belum diisi.
     *
     * @return array{hariEfektif: int, hitungan: Hitungan, tidakHadir: list<array{tanggal: Carbon, status: StatusAbsensi, keterangan: string|null, dariPengajuan: bool}>}
     */
    public function perMuridBulan(Murid $murid, CarbonInterface $bulan): array
    {
        $hari = $this->hariEfektif($bulan->copy()->startOfMonth(), $bulan->copy()->endOfMonth());
        $hitungan = $this->kosong();

        if ($hari === []) {
            return ['hariEfektif' => 0, 'hitungan' => $hitungan, 'tidakHadir' => []];
        }

        $penempatan = PenempatanKelas::query()->where('murid_id', $murid->id)->bertumpuk($hari[0], $hari[array_key_last($hari)])->get();
        $disimpan = $this->absensiKelasDisimpan($penempatan->pluck('kelas_id')->unique()->all(), $hari);
        $catatan = $this->catatan([$murid->id], $hari);
        $tidakHadir = [];
        $jumlahHari = 0;

        foreach ($hari as $tanggal) {
            $p = $penempatan->first(fn (PenempatanKelas $p): bool => $this->berlaku($p, $tanggal));

            if ($p === null) {
                continue;
            }

            $jumlahHari++;
            $this->tambah($hitungan, $p->kelas_id, $tanggal->toDateString(), $murid->id, $disimpan, $catatan);
            $baris = $catatan[$murid->id.'|'.$tanggal->toDateString()] ?? null;

            if ($baris !== null && isset($disimpan[$p->kelas_id.'|'.$tanggal->toDateString()]) && $baris->status !== StatusAbsensi::Hadir->value) {
                $tidakHadir[] = ['tanggal' => $tanggal, 'status' => StatusAbsensi::from($baris->status), 'keterangan' => $baris->keterangan, 'dariPengajuan' => $baris->pengajuan_izin_id !== null];
            }
        }

        return ['hariEfektif' => $jumlahHari, 'hitungan' => $hitungan, 'tidakHadir' => $tidakHadir];
    }

    /**
     * Status satu murid pada setiap hari efektifnya dalam satu bulan, untuk kalender portal wali (Task 14.19). Status
     * null berarti Belum diisi (kelasnya belum disimpan atau murid belum punya catatan). Aturannya sama dengan
     * `perMuridBulan()`: hanya hari efektif sampai hari ini dan hanya hari murid itu berpenempatan.
     *
     * @return list<array{tanggal: Carbon, status: StatusAbsensi|null, keterangan: string|null, dariPengajuan: bool}>
     */
    public function hariMurid(Murid $murid, CarbonInterface $bulan): array
    {
        $hari = $this->hariEfektif($bulan->copy()->startOfMonth(), $bulan->copy()->endOfMonth());

        if ($hari === []) {
            return [];
        }

        $penempatan = PenempatanKelas::query()->where('murid_id', $murid->id)->bertumpuk($hari[0], $hari[array_key_last($hari)])->get();
        $disimpan = $this->absensiKelasDisimpan($penempatan->pluck('kelas_id')->unique()->all(), $hari);
        $catatan = $this->catatan([$murid->id], $hari);
        $hasil = [];

        foreach ($hari as $tanggal) {
            $p = $penempatan->first(fn (PenempatanKelas $p): bool => $this->berlaku($p, $tanggal));

            if ($p === null) {
                continue;
            }

            $tgl = $tanggal->toDateString();
            $baris = $catatan[$murid->id.'|'.$tgl] ?? null;
            $sudah = $baris !== null && isset($disimpan[$p->kelas_id.'|'.$tgl]);

            $hasil[] = [
                'tanggal' => $tanggal,
                'status' => $sudah ? StatusAbsensi::from($baris->status) : null,
                'keterangan' => $sudah ? $baris->keterangan : null,
                'dariPengajuan' => $sudah && $baris->pengajuan_izin_id !== null,
            ];
        }

        return $hasil;
    }

    /**
     * Kelas dan tanggal hari efektif yang absensinya belum disimpan, terbaru dulu. Hanya kelas di tahun ajaran yang belum
     * Selesai, dan hanya tanggal yang kelasnya punya murid Aktif. `$idKelas` kosong berarti semua kelas. `$bulan`
     * membatasi hasil pada satu bulan, sehingga kalender membaca satu bulan saja (Task 14.19).
     *
     * @param  list<int>|null  $idKelas
     * @return list<array{kelas: Kelas, tanggal: Carbon}>
     */
    public function belumDiisi(?array $idKelas = null, ?CarbonInterface $bulan = null): array
    {
        $kelas = Kelas::query()->with('tahunAjaran')
            ->whereHas('tahunAjaran', fn ($t) => $t->where('status', '!=', StatusTahunAjaran::Selesai))
            ->when($idKelas !== null, fn ($q) => $q->whereKey($idKelas))
            ->orderBy('nama')->get();

        if ($kelas->isEmpty()) {
            return [];
        }

        $dari = $kelas->map(fn (Kelas $k): Carbon => $k->tahunAjaran->tanggal_mulai)->sort()->first();
        $awalBulan = $bulan === null ? null : Carbon::instance($bulan)->startOfMonth();
        $hari = $awalBulan === null
            ? $this->hariEfektif($dari, today())
            : $this->hariEfektif($dari->gt($awalBulan) ? $dari : $awalBulan, $awalBulan->copy()->endOfMonth());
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
     * Kelas yang absensinya belum disimpan pada satu tanggal, untuk beranda. Kosong jika tanggal itu bukan hari efektif.
     * Hanya kelas di tahun ajaran yang belum Selesai dan yang punya murid Aktif berpenempatan pada tanggal itu.
     * `$idKelas` kosong berarti semua kelas.
     *
     * @param  list<int>|null  $idKelas
     * @return list<Kelas>
     */
    public function kelasBelumDiisiPada(CarbonInterface $tanggal, ?array $idKelas = null): array
    {
        if ($this->hariEfektif($tanggal, $tanggal) === []) {
            return [];
        }

        $hari = Carbon::instance($tanggal)->startOfDay();

        return Kelas::query()
            ->whereHas('tahunAjaran', fn ($t) => $t->where('status', '!=', StatusTahunAjaran::Selesai)->whereDate('tanggal_mulai', '<=', $hari)->whereDate('tanggal_selesai', '>=', $hari))
            ->when($idKelas !== null, fn ($q) => $q->whereKey($idKelas))
            ->whereNotIn('kelas.id', AbsensiKelas::query()->whereDate('tanggal', $hari)->select('kelas_id'))
            ->whereHas('penempatan', fn ($p) => $p->berlakuPada($hari)->whereHas('murid', fn ($m) => $m->where('status', StatusMurid::Aktif)))
            ->orderBy('nama')->get()->all();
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
     * @param  array<string, stdClass>  $catatan
     */
    private function tambah(array &$hitungan, int $idKelas, string $tanggal, int $idMurid, array $disimpan, array $catatan): void
    {
        $baris = $catatan[$idMurid.'|'.$tanggal] ?? null;

        if (! isset($disimpan[$idKelas.'|'.$tanggal]) || $baris === null) {
            $hitungan['belum']++;

            return;
        }

        $hitungan[StatusAbsensi::from($baris->status)->value]++;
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
            ->toBase()->get(['kelas_id', 'tanggal'])->mapWithKeys(fn (stdClass $a): array => [$a->kelas_id.'|'.$a->tanggal => true])->all();
    }

    /**
     * Catatan murid, berkunci "idmurid|tanggal". Dibaca sebagai baris mentah tanpa model, karena grafik setahun memuat
     * puluhan ribu baris.
     *
     * @param  list<int>  $idMurid
     * @param  list<Carbon>  $hari
     * @return array<string, stdClass>
     */
    private function catatan(array $idMurid, array $hari): array
    {
        return AbsensiMurid::query()->whereIn('murid_id', $idMurid)
            ->whereBetween('tanggal', [$hari[0]->toDateString(), $hari[array_key_last($hari)]->toDateString()])
            ->toBase()->get(['murid_id', 'tanggal', 'status', 'keterangan', 'pengajuan_izin_id'])
            ->mapWithKeys(fn (stdClass $a): array => [$a->murid_id.'|'.$a->tanggal => $a])->all();
    }
}
