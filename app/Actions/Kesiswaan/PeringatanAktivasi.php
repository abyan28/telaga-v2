<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Ppdb\BeriNis;
use App\Actions\Ppdb\TerapkanCalonPpdb;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Rapor\StatusRapor;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Rapor\Rapor;

/**
 * Peringatan yang ditampilkan sebelum tahun ajaran diaktifkan (alur 4). Peringatan tidak memblokir.
 * Rapor tahun ajaran yang masih Aktif dan belum terbit disebut lewat `raporBelumTerbit()`. Calon PPDB diperiksa lewat
 * `TerapkanCalonPpdb::pilah()`.
 */
class PeringatanAktivasi
{
    /** Banyaknya contoh nama yang disebut dalam satu peringatan. */
    private const CONTOH = 5;

    public function __construct(private TerapkanRencanaKenaikan $kenaikan, private TerapkanCalonPpdb $calonPpdb, private BeriNis $nis) {}

    /**
     * Daftar kalimat peringatan untuk tahun ajaran yang akan diaktifkan. Kosong jika tidak ada.
     *
     * @return list<string>
     */
    public function untuk(TahunAjaran $tahun): array
    {
        $peringatan = [];
        $kelas = Kelas::query()->where('tahun_ajaran_id', $tahun->id)->orderBy('nama')->get();

        if ($kelas->isEmpty()) {
            $peringatan[] = "Tahun ajaran {$tahun->nama} belum punya kelas.";
        }

        $tanpaWali = $kelas->filter(
            fn (Kelas $k) => ! $k->penugasan()->where('jenis', JenisPenugasan::WaliKelas)->exists(),
        );

        if ($tanpaWali->isNotEmpty()) {
            $peringatan[] = 'Kelas yang belum punya wali kelas: '.$tanpaWali->pluck('nama')->implode(', ').'.';
        }

        // Murid yang punya rencana kenaikan akan ditempatkan atau diluluskan saat aktivasi, jadi tidak dihitung.
        $belumDitempatkan = Murid::query()
            ->where('status', StatusMurid::Aktif)
            ->whereDoesntHave('penempatan', fn ($penempatan) => $penempatan->whereIn('kelas_id', $kelas->pluck('id')))
            ->whereDoesntHave('rencanaKenaikan', fn ($rencana) => $rencana->where('tahun_ajaran_id', $tahun->id)->whereNull('diterapkan_pada'))
            ->orderBy('nama_lengkap')
            ->pluck('nama_lengkap');

        if ($belumDitempatkan->isNotEmpty()) {
            $peringatan[] = "{$belumDitempatkan->count()} murid Aktif belum ditempatkan dan belum punya rencana kenaikan ke tahun ajaran {$tahun->nama}: {$this->contoh($belumDitempatkan->all())}.";
        }

        $dilewati = array_map(
            fn (array $baris): string => "{$baris['murid']} ({$baris['alasan']})",
            $this->kenaikan->pilah($tahun)['dilewati'],
        );

        if ($dilewati !== []) {
            $peringatan[] = count($dilewati)." rencana kenaikan akan dilewati: {$this->contoh($dilewati)}.";
        }

        $raporBelumTerbit = $this->raporBelumTerbit($tahun);

        if ($raporBelumTerbit !== null) {
            $peringatan[] = $raporBelumTerbit;
        }

        array_push($peringatan, ...$this->calonPpdb($tahun));

        $terlaluAwal = $this->aktivasiTerlaluAwal($tahun);

        if ($terlaluAwal !== null) {
            $peringatan[] = $terlaluAwal;
        }

        return $peringatan;
    }

    /**
     * Rapor tahun ajaran yang masih Aktif yang belum terbit (versi terbaru masih Draf, Diajukan, atau Dikembalikan),
     * karena tahun itu menjadi Selesai dan datanya dikunci saat `$tahun` diaktifkan. Null jika tidak ada.
     */
    private function raporBelumTerbit(TahunAjaran $tahun): ?string
    {
        $lama = TahunAjaran::aktif();

        if ($lama === null || $lama->is($tahun)) {
            return null;
        }

        $rapor = Rapor::query()
            ->versiTerbaru()
            ->where('status', '!=', StatusRapor::Terbit->value)
            ->whereHas('semester', fn ($semester) => $semester->where('tahun_ajaran_id', $lama->id))
            ->with('murid:id,nama_lengkap')
            ->get();

        if ($rapor->isEmpty()) {
            return null;
        }

        $nama = $rapor->map(fn (Rapor $r): string => $r->murid->nama_lengkap)->unique()->sort()->values();
        $jumlah = $rapor->count();

        return "{$jumlah} rapor tahun ajaran {$lama->nama} belum terbit dan akan dikunci: {$this->contoh($nama->all())}.";
    }

    /**
     * Calon PPDB ke tahun ini (alur 5; spec 4.5): yang akan menjadi Aktif, yang akan dibatalkan karena belum membayar
     * biaya penerimaan, yang tetap Calon, dan NSM yang belum diisi padahal ada Calon yang akan Aktif tanpa NIS.
     *
     * @return list<string>
     */
    private function calonPpdb(TahunAjaran $tahun): array
    {
        $pilah = $this->calonPpdb->pilah($tahun);
        $nama = fn (string $kelompok): array => $pilah[$kelompok]->map(fn (Pendaftaran $p): string => $p->nama_lengkap)->all();
        $peringatan = [];

        if ($pilah['aktif']->isNotEmpty()) {
            $peringatan[] = "{$pilah['aktif']->count()} Calon yang memenuhi syarat atau mendapat dispensasi akan menjadi Aktif: {$this->contoh($nama('aktif'))}.";
        }

        if ($pilah['dibatalkan']->isNotEmpty()) {
            $peringatan[] = "{$pilah['dibatalkan']->count()} Calon akan dibatalkan karena belum membayar biaya penerimaan, dengan potongan seperti pengunduran diri: {$this->contoh($nama('dibatalkan'))}.";
        }

        if ($pilah['tetap']->isNotEmpty()) {
            $peringatan[] = "{$pilah['tetap']->count()} Calon tetap Calon karena baru membayar sebagian. Catat pengunduran diri atau beri dispensasi: {$this->contoh($nama('tetap'))}.";
        }

        if ($this->nis->nsm() === null && $pilah['aktif']->contains(fn (Pendaftaran $p): bool => $p->murid?->nis === null)) {
            $peringatan[] = 'NSM belum diisi di Pengaturan, sehingga Calon yang menjadi Aktif belum mendapat NIS.';
        }

        return $peringatan;
    }

    /**
     * Peringatan jika tahun diaktifkan sebelum tanggal mulainya (spec 2.6 Keputusan 5): murid baru pindah kelas pada
     * tanggal mulai itu, dan tahun Aktif yang lama dikunci sebelum selesai. Null jika tanggal mulainya sudah tiba.
     */
    private function aktivasiTerlaluAwal(TahunAjaran $tahun): ?string
    {
        $hari = now()->startOfDay();

        if ($hari->greaterThanOrEqualTo($tahun->tanggal_mulai->copy()->startOfDay())) {
            return null;
        }

        $kalimat = "Tahun ajaran {$tahun->nama} baru mulai {$tahun->tanggal_mulai->format('d/m/Y')}. Jika diaktifkan sekarang, murid yang naik atau tinggal kelas baru pindah ke kelas barunya pada tanggal itu, sedangkan murid yang lulus langsung berstatus Lulus";
        $lama = TahunAjaran::aktif();

        if ($lama !== null && $hari->lessThanOrEqualTo($lama->tanggal_selesai->copy()->startOfDay())) {
            $kalimat .= ", dan tahun ajaran {$lama->nama} dikunci sebelum selesai ({$lama->tanggal_selesai->format('d/m/Y')})";
        }

        return "{$kalimat}.";
    }

    /**
     * Beberapa nama pertama, ditambah "dan N lainnya" jika daftarnya lebih panjang.
     *
     * @param  array<int, string>  $nama
     */
    private function contoh(array $nama): string
    {
        $sisa = count($nama) - self::CONTOH;

        return implode(', ', array_slice($nama, 0, self::CONTOH)).($sisa > 0 ? " dan {$sisa} lainnya" : '');
    }
}
