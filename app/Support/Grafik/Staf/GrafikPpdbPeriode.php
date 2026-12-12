<?php

namespace App\Support\Grafik\Staf;

use App\Actions\Ppdb\SyaratUsiaPpdb;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\PekerjaanOrangTua;
use App\Enums\Kesiswaan\PenghasilanOrangTua;
use App\Enums\Kesiswaan\RiwayatBelajar;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\UkuranBaju;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Kesiswaan\Wilayah;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Support\Grafik\Grafik;
use App\Support\Grafik\PanelGrafik;
use App\Support\Grafik\PeriodeGrafik;
use App\Support\Grafik\SaringanGrafik;
use App\Support\Grafik\SeriGrafik;
use App\Support\Ppdb\BiayaPenerimaan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Semua grafik pendaftar satu periode PPDB (permintaan pemilik projek, 2026-12-08), dalam tiga kelompok: Pendaftaran,
 * Anak, dan Orang Tua. Draf tidak dihitung. Kuota memakai hitungan kursi periode, dan biaya penerimaan sama dengan tab
 * halaman Calon Murid.
 */
class GrafikPpdbPeriode implements PenyusunGrafik
{
    private const PENDAFTARAN = 'Pendaftaran';

    private const ANAK = 'Anak';

    private const ORANG_TUA = 'Orang Tua';

    /** Banyak kecamatan yang ditampilkan sendiri; sisanya digabung. */
    private const KECAMATAN_TAMPIL = 8;

    /**
     * Saringan periode (bawaan periode terbaru) dan jalur.
     */
    public function saringan(Akun $akun, array $diminta): array
    {
        $periode = PeriodePpdb::query()->with('tahunAjaran')->get()
            ->sortByDesc(fn (PeriodePpdb $p): string => $p->tahunAjaran->tanggal_mulai->toDateString())
            ->mapWithKeys(fn (PeriodePpdb $p): array => [$p->id => $p->nama()])->all();

        return [SaringanGrafik::buat('periode', 'Periode', $periode, $diminta), GrafikPpdbTahunan::saringanJalur($diminta)];
    }

    /**
     * Grafik periode terpilih, atau kosong jika belum ada periode.
     */
    public function susun(Akun $akun, array $nilai): array
    {
        $periode = PeriodePpdb::query()->with('tahunAjaran')->find((int) $nilai['periode']);

        if ($periode === null) {
            return [new PanelGrafik(new Grafik(Grafik::BATANG_DATAR, [], [], pesanKosong: 'Belum ada periode PPDB.'))];
        }

        $jalur = JenisPendaftaran::tryFrom($nilai['jalur']);
        $pendaftar = Pendaftaran::query()->where('periode_ppdb_id', $periode->id)->where('status', '!=', StatusPendaftaran::Draf)
            ->when($jalur !== null, fn (Builder $q) => $q->where('jenis', $jalur))->get();

        return [
            ...$this->pendaftaran($periode, $jalur, $pendaftar),
            ...$this->anak($periode, $pendaftar),
            ...$this->orangTua($pendaftar),
        ];
    }

    /**
     * Status, waktu masuk, kuota, biaya penerimaan, dan jalur.
     *
     * @param  Collection<int, Pendaftaran>  $pendaftar
     * @return list<PanelGrafik>
     */
    private function pendaftaran(PeriodePpdb $periode, ?JenisPendaftaran $jalur, Collection $pendaftar): array
    {
        $status = array_values(array_filter(StatusPendaftaran::cases(), fn (StatusPendaftaran $s): bool => $s !== StatusPendaftaran::Draf));
        $terisi = $periode->kursiTerisi();

        $murid = fn (StatusMurid $s): Builder => Pendaftaran::query()->where('pendaftaran.periode_ppdb_id', $periode->id)
            ->where('pendaftaran.status', StatusPendaftaran::Diterima)
            ->when($jalur !== null, fn (Builder $q) => $q->where('pendaftaran.jenis', $jalur))
            ->whereHas('murid', fn (Builder $m) => $m->where('status', $s));

        $panel = [
            $this->datar(self::PENDAFTARAN, 'Menurut Status',
                array_map(fn (StatusPendaftaran $s): string => $s->label(), $status),
                array_map(fn (StatusPendaftaran $s): int => $pendaftar->where('status', $s)->count(), $status)),
            $this->masukPerBulan($pendaftar),
            $this->datar(self::PENDAFTARAN, 'Kursi dari Kuota', ['Terisi', 'Sisa'], [$terisi, max(0, $periode->kuota - $terisi)],
                "Kuota {$periode->kuota} kursi. Mengikuti semua jalur.", selalu: true),
            $this->datar(self::PENDAFTARAN, 'Biaya Penerimaan Anak Diterima',
                ['Calon, memenuhi syarat', 'Calon, membayar sebagian', 'Calon, belum membayar', 'Sudah aktif'],
                [
                    BiayaPenerimaan::saring($murid(StatusMurid::Calon), BiayaPenerimaan::MEMENUHI, denganDikecualikan: true)->count(),
                    BiayaPenerimaan::saring($murid(StatusMurid::Calon), BiayaPenerimaan::SEBAGIAN)->count(),
                    BiayaPenerimaan::saring($murid(StatusMurid::Calon), BiayaPenerimaan::BELUM_MEMBAYAR)->count(),
                    $murid(StatusMurid::Aktif)->count(),
                ], 'Sama dengan tab halaman Calon Murid.'),
        ];

        // Menurut jalur hanya bermakna selama saringan jalur tidak dipakai.
        if ($jalur === null) {
            $panel[] = $this->datar(self::PENDAFTARAN, 'Menurut Jalur',
                array_map(fn (JenisPendaftaran $j): string => $j->label(), JenisPendaftaran::cases()),
                array_map(fn (JenisPendaftaran $j): int => $pendaftar->where('jenis', $j)->count(), JenisPendaftaran::cases()));
        }

        return $panel;
    }

    /**
     * Formulir yang masuk per bulan, menurut tanggal pertama kali dikirim.
     *
     * @param  Collection<int, Pendaftaran>  $pendaftar
     */
    private function masukPerBulan(Collection $pendaftar): PanelGrafik
    {
        $perBulan = $pendaftar->filter(fn (Pendaftaran $p): bool => $p->dikirim_pada !== null)
            ->countBy(fn (Pendaftaran $p): string => (string) $p->dikirim_pada?->format('Y-m'))->sortKeys();
        $bulan = [];

        if ($perBulan->isNotEmpty()) {
            $akhir = Carbon::parse($perBulan->keys()->last().'-01');

            for ($b = Carbon::parse($perBulan->keys()->first().'-01'); $b->lte($akhir); $b = $b->copy()->addMonthNoOverflow()) {
                $bulan[] = $b;
            }
        }

        return new PanelGrafik(new Grafik(
            Grafik::GARIS,
            array_map(PeriodeGrafik::label(...), $bulan),
            [new SeriGrafik('Formulir masuk', array_map(fn (Carbon $b): int => (int) ($perBulan[$b->format('Y-m')] ?? 0), $bulan))],
            pesanKosong: 'Belum ada formulir yang dikirim.',
        ), 'Formulir Masuk per Bulan', kelompok: self::PENDAFTARAN);
    }

    /**
     * Kelompok tujuan, jenis kelamin, usia, asal kecamatan, riwayat belajar, mengaji, dan ukuran baju.
     *
     * @param  Collection<int, Pendaftaran>  $pendaftar
     * @return list<PanelGrafik>
     */
    private function anak(PeriodePpdb $periode, Collection $pendaftar): array
    {
        $tingkat = Tingkat::query()->orderBy('urutan')->get()->all();
        $usia = $pendaftar->filter(fn (Pendaftaran $p): bool => $p->tanggal_lahir !== null)
            ->countBy(fn (Pendaftaran $p): int => intdiv(SyaratUsiaPpdb::usiaBulan($p->tanggal_lahir ?? today(), $periode->tahunAjaran), 12))->sortKeys();
        // Isian kosong bukan "Belum": formulir yang dibuat sekolah boleh belum lengkap.
        $mengaji = $pendaftar->countBy(function (Pendaftaran $p): string {
            $nilai = $p->data_formulir['sudah_mengaji'] ?? null;

            return match (true) {
                $nilai === null || $nilai === '' => 'Tidak diisi',
                filter_var($nilai, FILTER_VALIDATE_BOOLEAN) => 'Sudah',
                default => 'Belum',
            };
        });

        return [
            $this->datar(self::ANAK, 'Kelompok Tujuan',
                array_map(fn (Tingkat $t): string => $t->nama, $tingkat),
                array_map(fn (Tingkat $t): int => $pendaftar->where('tingkat_id', $t->id)->count(), $tingkat)),
            $this->datar(self::ANAK, 'Jenis Kelamin',
                array_map(fn (JenisKelamin $j): string => $j->label(), JenisKelamin::cases()),
                array_map(fn (JenisKelamin $j): int => $pendaftar->where('jenis_kelamin', $j->value)->count(), JenisKelamin::cases())),
            $this->datar(self::ANAK, 'Usia pada 30 Juni', array_values($usia->keys()->map(fn (int $u): string => "{$u} tahun")->all()), array_values($usia->all())),
            $this->kecamatan($pendaftar),
            $this->pilihan(self::ANAK, 'Pernah Belajar Sebelumnya', $pendaftar, 'riwayat_belajar', RiwayatBelajar::pilihan()),
            $this->datar(self::ANAK, 'Sudah Mengaji', ['Sudah', 'Belum', 'Tidak diisi'], [$mengaji['Sudah'] ?? 0, $mengaji['Belum'] ?? 0, $mengaji['Tidak diisi'] ?? 0]),
            $this->pilihan(self::ANAK, 'Ukuran Baju Seragam', $pendaftar, 'ukuran_baju', UkuranBaju::pilihan()),
        ];
    }

    /**
     * Pekerjaan dan penghasilan ayah serta ibu.
     *
     * @param  Collection<int, Pendaftaran>  $pendaftar
     * @return list<PanelGrafik>
     */
    private function orangTua(Collection $pendaftar): array
    {
        return [
            $this->pilihan(self::ORANG_TUA, 'Pekerjaan Ayah', $pendaftar, 'ayah_pekerjaan', PekerjaanOrangTua::pilihan()),
            $this->pilihan(self::ORANG_TUA, 'Pekerjaan Ibu', $pendaftar, 'ibu_pekerjaan', PekerjaanOrangTua::pilihan()),
            $this->pilihan(self::ORANG_TUA, 'Penghasilan Ayah', $pendaftar, 'ayah_penghasilan', PenghasilanOrangTua::pilihan()),
            $this->pilihan(self::ORANG_TUA, 'Penghasilan Ibu', $pendaftar, 'ibu_penghasilan', PenghasilanOrangTua::pilihan()),
        ];
    }

    /**
     * Asal kecamatan terbanyak, dibaca dari delapan huruf pertama kode wilayah alamat anak.
     *
     * @param  Collection<int, Pendaftaran>  $pendaftar
     */
    private function kecamatan(Collection $pendaftar): PanelGrafik
    {
        $jumlah = $pendaftar->countBy(fn (Pendaftaran $p): string => substr((string) ($p->data_formulir['kode_wilayah'] ?? ''), 0, 8))->sortDesc();
        $tanpaAlamat = (int) $jumlah->pull('', 0);
        $nama = Wilayah::query()->whereIn('kode', array_keys($jumlah->all()))->pluck('nama', 'kode');
        $label = [];
        $nilai = [];

        foreach ($jumlah->take(self::KECAMATAN_TAMPIL) as $kode => $banyak) {
            $label[] = (string) ($nama[$kode] ?? $kode);
            $nilai[] = $banyak;
        }

        // Gabungan dan alamat kosong selalu di bawah, apa pun jumlahnya.
        foreach (['Kecamatan lainnya' => (int) $jumlah->skip(self::KECAMATAN_TAMPIL)->sum(), 'Tidak diisi' => $tanpaAlamat] as $sisa => $banyak) {
            if ($banyak > 0) {
                $label[] = $sisa;
                $nilai[] = $banyak;
            }
        }

        return $this->datar(self::ANAK, 'Asal Kecamatan', $label, $nilai);
    }

    /**
     * Sebaran satu isian pilihan di formulir. Pilihan tanpa pendaftar tidak ditampilkan.
     *
     * @param  Collection<int, Pendaftaran>  $pendaftar
     * @param  array<string, string>  $pilihan
     */
    private function pilihan(string $kelompok, string $judul, Collection $pendaftar, string $kunci, array $pilihan): PanelGrafik
    {
        $jumlah = $pendaftar->countBy(fn (Pendaftaran $p): string => (string) ($p->data_formulir[$kunci] ?? ''));
        $label = [];
        $nilai = [];

        foreach ($pilihan + ['' => 'Tidak diisi'] as $kode => $nama) {
            if (($jumlah[$kode] ?? 0) > 0) {
                $label[] = $nama;
                $nilai[] = $jumlah[$kode];
            }
        }

        return $this->datar($kelompok, $judul, $label, $nilai);
    }

    /**
     * Grafik batang datar. Kosong jika semua nilainya nol, kecuali `$selalu`.
     *
     * @param  list<string>  $label
     * @param  list<int>  $nilai
     */
    private function datar(string $kelompok, string $judul, array $label, array $nilai, ?string $keterangan = null, bool $selalu = false): PanelGrafik
    {
        $kosong = ! $selalu && array_sum($nilai) === 0;

        return new PanelGrafik(new Grafik(
            Grafik::BATANG_DATAR,
            $kosong ? [] : $label,
            [new SeriGrafik('Jumlah', $nilai)],
        ), $judul, $keterangan, $kelompok);
    }
}
