<?php

namespace App\Support\Rapor;

use App\Enums\Rapor\JenisDaftarRapor;
use App\Enums\Rapor\JenisRapor;
use App\Models\Kesiswaan\Semester;
use App\Models\Rapor\BagianCapaian;
use App\Models\Rapor\BagianHafalan;
use App\Models\Rapor\DaftarRapor;
use App\Models\Rapor\Pengukuran;
use App\Models\Rapor\Rapor;
use App\Support\Absensi\RekapAbsensi;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Kelengkapan isian draf rapor (alur 9, Penyusunan). Rapor tidak dapat diajukan selama masih ada isian kosong: tingkat
 * setiap butir, capaian kokurikuler anak, predikat dan deskripsi setiap aspek Panca Cinta, refleksi guru, dan teks capaian
 * setiap dimensi di lampiran. Foto lampiran tidak wajib. Ditambah (spec 7.4): tidak ada hari Belum diisi dari awal
 * semester sampai tanggal akhir hitung (atau hari ini, mana yang lebih dulu), dan anak sudah punya pengukuran tumbuh
 * kembang semester itu (alur 9, Kehadiran di rapor dan Pengukuran tumbuh kembang).
 * Yang dihitung hanya butir dan isian yang aktif di tahun ajaran rapor.
 *
 * Rapor hafalan (alur 9, Rapor hafalan): semua butir aktif kelompoknya dinilai, baris Qiraati dan catatan guru terisi.
 */
class KelengkapanRapor
{
    // Susunan rapor (bagian, butir, dan daftar isian) yang sudah dibaca, agar satu kelas tidak membacanya berulang.

    /** @var array<int, Collection<int, BagianCapaian>> per id tahun ajaran */
    private array $susunanCapaian = [];

    /** @var array<string, Collection<int, BagianHafalan>> per tahun ajaran dan tingkat */
    private array $susunanHafalan = [];

    /** @var array<string, Collection<int, DaftarRapor>> per tahun ajaran dan jenis */
    private array $susunanDaftar = [];

    /** Apakah isian anak sudah dimuat sekaligus oleh muat(). */
    private bool $massal = false;

    /** @var array<int, array<int, int>> hari Belum diisi per id semester per id murid */
    private array $belumAbsen = [];

    /** @var array<int, array<int, bool>> murid yang sudah diukur, per id semester */
    private array $sudahDiukur = [];

    /**
     * Daftar kalimat isian yang masih kosong. Kosong berarti lengkap.
     *
     * @return list<string>
     */
    public static function kekurangan(Rapor $rapor): array
    {
        return array_column((new self)->periksa($rapor), 'kalimat');
    }

    /**
     * Kemajuan banyak rapor sekaligus, dengan jumlah kueri yang tidak bertambah per murid.
     *
     * @param  Collection<int, Rapor>  $rapor
     * @return array<int, array{terisi: int, total: int}> per id rapor
     */
    public static function kemajuanBanyak(Collection $rapor): array
    {
        $pemeriksa = (new self)->muat($rapor);

        return $rapor->mapWithKeys(fn (Rapor $r): array => [$r->id => $pemeriksa->hitung($r)])->all();
    }

    /**
     * Rapor yang semua isiannya lengkap, diperiksa sekaligus.
     *
     * @param  Collection<int, Rapor>  $rapor
     * @return Collection<int, Rapor>
     */
    public static function yangLengkap(Collection $rapor): Collection
    {
        $pemeriksa = (new self)->muat($rapor);

        return $rapor->filter(fn (Rapor $r): bool => $pemeriksa->periksa($r) === []);
    }

    /**
     * Memuat isian semua anak sekaligus. Isian dibaca ulang dari database, tidak memakai relasi lama.
     *
     * @param  Collection<int, Rapor>  $rapor
     */
    private function muat(Collection $rapor): self
    {
        $this->massal = true;
        $rapor->loadMissing(['semester', 'murid', 'kelas']);
        $rapor->load(['capaian', 'pancaCinta', 'lampiran', 'nilaiHafalan']);

        foreach ($rapor->where('jenis', JenisRapor::Utama)->groupBy('semester_id') as $idSemester => $kelompok) {
            $semester = $kelompok->first()->semester;
            $idMurid = $kelompok->pluck('murid_id')->unique()->values()->all();
            $rekap = app(RekapAbsensi::class)->banyakMuridSemester($idMurid, $semester, $this->sampaiAbsensi($semester));

            $this->belumAbsen[$idSemester] = array_map(fn (array $hitungan): int => $hitungan['belum'], $rekap);
            $this->sudahDiukur[$idSemester] = Pengukuran::query()->untukSemester($semester)->whereIn('murid_id', $idMurid)->pluck('murid_id')->flip()->map(fn (): bool => true)->all();
        }

        return $this;
    }

    /**
     * Tanggal terakhir absensi harus lengkap: tanggal akhir hitung semester atau hari ini, mana yang lebih dulu.
     */
    private function sampaiAbsensi(Semester $semester): CarbonImmutable
    {
        return min(AturanRapor::akhirHitung($semester), CarbonImmutable::today());
    }

    /**
     * Isian yang kosong beserta bobotnya (banyak isian wajib yang dicakup kalimat itu).
     *
     * @return list<array{kalimat: string, bobot: int}>
     */
    private function periksa(Rapor $rapor): array
    {
        if ($rapor->jenis === JenisRapor::Hafalan) {
            return $this->periksaHafalan($rapor);
        }

        $rapor->loadMissing(['semester', 'murid']);
        $tahunId = $rapor->semester->tahun_ajaran_id;
        $sudahDinilai = ($this->massal ? $rapor->capaian : $rapor->capaian()->get())->pluck('butir_capaian_id')->all();
        $kurang = [];

        foreach ($this->bagianCapaian($tahunId) as $bagian) {
            $belum = $bagian->butir->whereNotIn('id', $sudahDinilai)->count();

            if ($belum > 0) {
                $kurang[] = ['kalimat' => "Bagian {$bagian->kode}: {$belum} butir belum dinilai.", 'bobot' => $belum];
            }
        }

        if (blank($rapor->capaian_kokurikuler)) {
            $kurang[] = ['kalimat' => 'Capaian kokurikuler anak belum diisi.', 'bobot' => 1];
        }

        $pancaCinta = ($this->massal ? $rapor->pancaCinta : $rapor->pancaCinta()->get())->keyBy('aspek_id');

        foreach ($this->daftar($tahunId, JenisDaftarRapor::AspekPancaCinta) as $aspek) {
            $isi = $pancaCinta->get($aspek->id);

            if ($isi === null || $isi->predikat_id === null || blank($isi->deskripsi)) {
                $kurang[] = ['kalimat' => "Panca Cinta {$aspek->nama}: predikat dan deskripsi belum lengkap.", 'bobot' => 1];
            }
        }

        if (blank($rapor->refleksi_guru)) {
            $kurang[] = ['kalimat' => 'Refleksi guru belum diisi.', 'bobot' => 1];
        }

        $lampiran = ($this->massal ? $rapor->lampiran : $rapor->lampiran()->get())->keyBy('dimensi_id');

        foreach ($this->daftar($tahunId, JenisDaftarRapor::DimensiProfil) as $dimensi) {
            if (blank($lampiran->get($dimensi->id)?->capaian)) {
                $kurang[] = ['kalimat' => "Lampiran {$dimensi->nama}: teks capaian belum diisi.", 'bobot' => 1];
            }
        }

        $sampai = $this->sampaiAbsensi($rapor->semester);
        $belum = $this->massal
            ? $this->belumAbsen[$rapor->semester_id][$rapor->murid_id]
            : app(RekapAbsensi::class)->perMuridSemester($rapor->murid, $rapor->semester, $sampai)['belum'];

        if ($belum > 0) {
            $kurang[] = ['kalimat' => "Absensi: {$belum} hari Belum diisi sampai {$sampai->format('d/m/Y')}.", 'bobot' => 1];
        }

        $diukur = $this->massal
            ? isset($this->sudahDiukur[$rapor->semester_id][$rapor->murid_id])
            : Pengukuran::untukRapor($rapor->murid, $rapor->semester) !== null;

        if (! $diukur) {
            $kurang[] = ['kalimat' => 'Pengukuran tumbuh kembang semester ini belum dicatat.', 'bobot' => 1];
        }

        return $kurang;
    }

    /**
     * Kemajuan pengisian: jumlah isian wajib yang sudah terisi dari seluruhnya. Satu butir, satu aspek Panca Cinta, satu
     * dimensi, kokurikuler, refleksi, kehadiran, dan pengukuran masing-masing dihitung satu.
     *
     * @return array{terisi: int, total: int}
     */
    public static function kemajuan(Rapor $rapor): array
    {
        return (new self)->hitung($rapor);
    }

    /**
     * Isi kemajuan() untuk satu rapor, memakai susunan yang sudah dibaca pemeriksa ini.
     *
     * @return array{terisi: int, total: int}
     */
    private function hitung(Rapor $rapor): array
    {
        if ($rapor->jenis === JenisRapor::Hafalan) {
            $total = $this->bagianHafalan($rapor)->sum(fn (BagianHafalan $b): int => $b->butir->count()) + 2;
            $belum = array_sum(array_column($this->periksaHafalan($rapor), 'bobot'));

            return ['terisi' => max($total - $belum, 0), 'total' => $total];
        }

        $rapor->loadMissing('semester');
        $tahunId = $rapor->semester->tahun_ajaran_id;

        $butir = $this->bagianCapaian($tahunId)->sum(fn (BagianCapaian $b): int => $b->butir->count());
        $total = $butir + $this->daftar($tahunId, JenisDaftarRapor::AspekPancaCinta)->count() + $this->daftar($tahunId, JenisDaftarRapor::DimensiProfil)->count() + 4;
        $belum = array_sum(array_column($this->periksa($rapor), 'bobot'));

        return ['terisi' => max($total - $belum, 0), 'total' => $total];
    }

    /**
     * Isian rapor hafalan yang masih kosong beserta bobotnya.
     *
     * @return list<array{kalimat: string, bobot: int}>
     */
    private function periksaHafalan(Rapor $rapor): array
    {
        $sudahDinilai = ($this->massal ? $rapor->nilaiHafalan : $rapor->nilaiHafalan()->get())->pluck('butir_hafalan_id')->all();
        $bagian = $this->bagianHafalan($rapor);
        $kurang = [];

        if ($bagian->sum(fn (BagianHafalan $b): int => $b->butir->count()) === 0) {
            $kurang[] = ['kalimat' => 'Butir hafalan kelompok ini belum disusun di halaman Butir Hafalan.', 'bobot' => 0];
        }

        foreach ($bagian as $satu) {
            $belum = $satu->butir->whereNotIn('id', $sudahDinilai)->count();

            if ($belum > 0) {
                $kurang[] = ['kalimat' => "Bagian {$satu->kode}: {$belum} butir belum dinilai.", 'bobot' => $belum];
            }
        }

        if (blank($rapor->qiraati)) {
            $kurang[] = ['kalimat' => 'Qiraati (jilid dan halaman) belum diisi.', 'bobot' => 1];
        }

        if (blank($rapor->catatan_hafalan)) {
            $kurang[] = ['kalimat' => 'Catatan guru belum diisi.', 'bobot' => 1];
        }

        return $kurang;
    }

    /**
     * Bagian hafalan kelompok dan tahun ajaran rapor beserta butir aktifnya.
     *
     * @return Collection<int, BagianHafalan>
     */
    private function bagianHafalan(Rapor $rapor): Collection
    {
        $rapor->loadMissing(['semester', 'kelas']);
        $tahunId = $rapor->semester->tahun_ajaran_id;
        $tingkatId = $rapor->kelas->tingkat_id;

        return $this->susunanHafalan["{$tahunId}:{$tingkatId}"] ??= BagianHafalan::query()->where('tahun_ajaran_id', $tahunId)->where('tingkat_id', $tingkatId)
            ->with(['butir' => fn ($b) => $b->where('aktif', true)])->orderBy('urutan')->get();
    }

    /**
     * Bagian capaian tahun ajaran beserta butir aktifnya.
     *
     * @return Collection<int, BagianCapaian>
     */
    private function bagianCapaian(int $tahunId): Collection
    {
        return $this->susunanCapaian[$tahunId] ??= BagianCapaian::query()->where('tahun_ajaran_id', $tahunId)
            ->with(['butir' => fn ($b) => $b->where('aktif', true)])->orderBy('urutan')->get();
    }

    /**
     * Isian aktif satu jenis di tahun ajaran, berurutan.
     *
     * @return Collection<int, DaftarRapor>
     */
    private function daftar(int $tahunId, JenisDaftarRapor $jenis)
    {
        return $this->susunanDaftar["{$tahunId}:{$jenis->value}"] ??= DaftarRapor::query()->where('tahun_ajaran_id', $tahunId)->aktif()->jenis($jenis)->get();
    }
}
