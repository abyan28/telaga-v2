<?php

namespace App\Support\Rapor;

use App\Enums\Kesiswaan\JenisImunisasi;
use App\Enums\Kesiswaan\JenisSemester;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\JenisBerkas;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Rapor\PemeriksaanKesehatan;
use App\Models\Rapor\Pengukuran;
use App\Models\Rapor\Rapor;
use App\Support\Pengaturan;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Menyusun isi buku induk satu anak (alur 9, Buku induk; spec 7.9): lembar profil dua halaman, lalu rapor dan rapor
 * hafalan yang sudah Terbit pada tahun ajaran itu.
 */
class SusunBukuInduk
{
    /** Sisi terpanjang foto kegiatan di buku induk, dalam piksel. */
    public const SISI_FOTO = 800;

    public function __construct(private Pengaturan $pengaturan, private SusunIsiRapor $susun) {}

    /**
     * Id murid yang masuk buku induk tahun itu: pernah ditempatkan di salah satu kelasnya (termasuk yang pindah atau
     * keluar di tengah tahun), bukan lagi calon. Berurut NIS; yang belum punya NIS di akhir, berurut nama.
     *
     * @return list<int>
     */
    public static function daftarMurid(TahunAjaran $tahun): array
    {
        return array_values(Murid::query()
            ->where('status', '!=', StatusMurid::Calon->value)
            ->whereIn('id', PenempatanKelas::query()->select('murid_id')->whereRelation('kelas', 'tahun_ajaran_id', $tahun->id))
            ->orderByRaw('nis is null')->orderBy('nis')->orderBy('nama_lengkap')->orderBy('id')
            ->pluck('id')->map(fn (mixed $id): int => (int) $id)->all());
    }

    /**
     * Isi PDF setiap dokumen anak itu, sesuai urutan di buku.
     *
     * @return iterable<string>
     */
    public function dokumen(Murid $murid, TahunAjaran $tahun, int $nomorUrut): iterable
    {
        File::ensureDirectoryExists(storage_path('fonts'));

        yield (string) Pdf::loadView('cetak.buku-induk', ['isi' => $this->profil($murid, $tahun, $nomorUrut)])
            ->setPaper('a4', 'portrait')->setOption('isFontSubsettingEnabled', true)->output();

        foreach ($this->raporTerbit($murid, $tahun) as $rapor) {
            $isi = $this->susun->siapCetak((array) $rapor->isi_terbit, self::SISI_FOTO);

            yield (string) RaporPdf::buat([...$isi, 'tanpa_latar' => true])->output();
        }
    }

    /**
     * Tahun ajaran yang dipakai lembar Biodata satu anak (Task 14.21): tahun kelas terakhirnya, atau tahun Aktif, atau
     * tahun terbaru bila anak belum pernah ditempatkan. Null bila belum ada tahun ajaran sama sekali.
     */
    public function tahunBiodata(Murid $murid): ?TahunAjaran
    {
        $terakhir = PenempatanKelas::query()->where('murid_id', $murid->id)->with('kelas.tahunAjaran')
            ->orderByDesc('tanggal_mulai')->orderByDesc('id')->first();

        return $terakhir?->kelas->tahunAjaran
            ?? TahunAjaran::aktif()
            ?? TahunAjaran::query()->orderByDesc('tanggal_mulai')->first();
    }

    /**
     * PDF lembar Biodata satu anak (Task 14.21): dua halaman profil buku induk tanpa nomor urut dan tanpa lembar rapor,
     * dibuat langsung tanpa antrean.
     */
    public function biodata(Murid $murid, TahunAjaran $tahun): string
    {
        File::ensureDirectoryExists(storage_path('fonts'));

        return (string) Pdf::loadView('cetak.buku-induk', ['isi' => [...$this->profil($murid, $tahun, 0), 'biodata' => true]])
            ->setPaper('a4', 'portrait')->setOption('isFontSubsettingEnabled', true)->output();
    }

    /**
     * Versi Terbit terakhir setiap rapor anak itu pada tahun ajaran itu: per semester, rapor utama lalu rapor hafalan.
     *
     * @return list<Rapor>
     */
    public function raporTerbit(Murid $murid, TahunAjaran $tahun): array
    {
        $semua = Rapor::query()->where('murid_id', $murid->id)->where('status', StatusRapor::Terbit)->whereNotNull('isi_terbit')
            ->whereRelation('semester', 'tahun_ajaran_id', $tahun->id)->orderByDesc('versi')->get();
        $hasil = [];

        foreach ($this->semester($tahun) as $semester) {
            foreach ([JenisRapor::Utama, JenisRapor::Hafalan] as $jenis) {
                $rapor = $semua->first(fn (Rapor $satu): bool => $satu->semester_id === $semester->id && $satu->jenis === $jenis);

                if ($rapor !== null) {
                    $hasil[] = $rapor;
                }
            }
        }

        return $hasil;
    }

    /**
     * Data lembar profil. Isian yang kosong berupa teks kosong agar tercetak sebagai garis titik-titik.
     *
     * @return array<string, mixed>
     */
    public function profil(Murid $murid, TahunAjaran $tahun, int $nomorUrut): array
    {
        $penempatan = PenempatanKelas::query()->where('murid_id', $murid->id)->with(['kelas.tingkat', 'kelas.tahunAjaran'])
            ->orderBy('tanggal_mulai')->orderBy('id')->get();
        $tahunIni = $penempatan->filter(fn (PenempatanKelas $p): bool => $p->kelas->tahun_ajaran_id === $tahun->id)->last();
        $wilayah = $this->teks(KunciPengaturan::KodeWilayahSekolah);
        $tingkatTerakhir = (string) $penempatan->last()?->kelas->tingkat->kode;

        return [
            'nomor_urut' => $nomorUrut,
            'sekolah' => $this->pengaturan->namaSekolah(),
            'kode_kabupaten' => $wilayah,
            'kode_provinsi' => $wilayah === '' ? '' : explode('.', $wilayah)[0],
            'nis' => (string) $murid->nis,
            'kelompok' => (string) $tahunIni?->kelas->tingkat->kode,
            'kelas' => (string) $tahunIni?->kelas->nama,
            'tahun_pelajaran' => $tahun->nama,
            'foto' => $this->foto($murid),
            'nama' => $murid->nama_lengkap,
            'panggilan' => (string) $murid->nama_panggilan,
            'tempat_lahir' => (string) $murid->tempat_lahir,
            'tanggal_lahir' => $this->tanggal($murid->tanggal_lahir),
            'jenis_kelamin' => $murid->jenis_kelamin->value,
            'agama' => (string) $murid->agama?->label(),
            'kewarganegaraan' => (string) $murid->kewarganegaraan?->value,
            'saudara_kandung' => (string) $murid->jumlah_saudara,
            'saudara_tiri' => (string) $murid->saudara_tiri,
            'saudara_angkat' => (string) $murid->saudara_angkat,
            'yatim_piatu' => self::yatimPiatu($murid),
            'bahasa' => (string) $murid->bahasa_sehari_hari,
            'golongan_darah' => (string) $murid->golongan_darah?->value,
            'imunisasi' => implode(', ', array_map(fn (string $kode): string => JenisImunisasi::tryFrom($kode)?->label() ?? $kode, $murid->imunisasi ?? [])),
            'ciri_khusus' => (string) $murid->ciri_khusus,
            'alamat' => $this->alamat($murid),
            'telepon' => (string) ($murid->ibu_no_hp ?: $murid->ayah_no_hp ?: $murid->wali_no_hp),
            'tinggal_pada' => (string) $murid->status_tempat_tinggal?->label(),
            'jarak' => (string) $murid->jarak_ke_sekolah?->label(),
            'transportasi' => (string) $murid->transportasi?->label(),
            'ayah' => ['nama' => (string) $murid->ayah_nama, 'pekerjaan' => (string) ($murid->ayah_pekerjaan_lainnya ?: $murid->ayah_pekerjaan?->label()), 'pendidikan' => (string) $murid->ayah_pendidikan?->label()],
            'ibu' => ['nama' => (string) $murid->ibu_nama, 'pekerjaan' => (string) ($murid->ibu_pekerjaan_lainnya ?: $murid->ibu_pekerjaan?->label()), 'pendidikan' => (string) $murid->ibu_pendidikan?->label()],
            'wali' => ['nama' => (string) $murid->wali_nama, 'pekerjaan' => (string) $murid->wali_pekerjaan?->label(), 'pendidikan' => (string) $murid->wali_pendidikan?->label()],
            'diterima' => $this->tanggal($murid->tanggal_aktif),
            'ditempatkan' => (string) $penempatan->first()?->kelas->tingkat->kode,
            'asal_ra_tk' => (string) $murid->asal_ra_tk,
            'meninggalkan' => $this->tanggal($murid->tanggal_keluar),
            'tamat' => $murid->status === StatusMurid::Lulus ? [
                'tanggal' => $this->tanggal($murid->tanggal_ijazah ?? $murid->tanggal_keluar),
                'tahun' => (string) ($murid->tanggal_ijazah ?? $murid->tanggal_keluar)?->year,
                'ijazah' => trim($murid->no_ijazah.($murid->tanggal_ijazah === null ? '' : ' ('.$this->tanggal($murid->tanggal_ijazah).')')),
                'lanjutan' => (string) $murid->sekolah_lanjutan,
            ] : null,
            'pindah' => $murid->status === StatusMurid::Pindah ? [
                'tingkat' => $tingkatTerakhir,
                'sekolah' => (string) $murid->sekolah_tujuan,
                'tanggal' => $this->tanggal($murid->tanggal_keluar),
            ] : null,
            'keluar' => $murid->status === StatusMurid::Keluar ? [
                'tanggal' => $this->tanggal($murid->tanggal_keluar),
                'alasan' => trim(($murid->alasan_keluar?->label() ?? '').($murid->keterangan_keluar ? ' - '.$murid->keterangan_keluar : '')),
                'tingkat' => $tingkatTerakhir,
            ] : null,
            'kesehatan' => $this->kesehatan($murid, $tahun, $penempatan),
        ];
    }

    /**
     * Yatim (ayah meninggal), Piatu (ibu meninggal), Yatim Piatu, atau "-" jika keduanya masih hidup.
     */
    public static function yatimPiatu(Murid $murid): string
    {
        $ayah = $murid->ayah_status === StatusOrangTua::Meninggal;
        $ibu = $murid->ibu_status === StatusOrangTua::Meninggal;

        return match (true) {
            $ayah && $ibu => 'Yatim Piatu',
            $ayah => 'Yatim',
            $ibu => 'Piatu',
            default => '-',
        };
    }

    /**
     * Isi tabel kesehatan per kolom "tingkat.semester" (misalnya "A.ganjil"), sampai tahun ajaran buku ini. Berat dan
     * tinggi badan memakai pengukuran terakhir di semester itu.
     *
     * @param  Collection<int, PenempatanKelas>  $penempatan
     * @return array<string, array<string, string>>
     */
    private function kesehatan(Murid $murid, TahunAjaran $tahun, Collection $penempatan): array
    {
        $hasil = [];

        foreach ($penempatan as $satu) {
            $kelas = $satu->kelas;

            if ($kelas->tahunAjaran->tanggal_mulai->gt($tahun->tanggal_mulai)) {
                continue;
            }

            foreach ($this->semester($kelas->tahunAjaran) as $semester) {
                $kolom = $kelas->tingkat->kode.'.'.($semester->jenis === JenisSemester::Ganjil ? 'ganjil' : 'genap');
                $periksa = PemeriksaanKesehatan::query()->where('murid_id', $murid->id)->where('semester_id', $semester->id)->where('kelas_id', $kelas->id)->first();
                $ukur = Pengukuran::query()->where('murid_id', $murid->id)->where('kelas_id', $kelas->id)
                    ->whereDate('tanggal_ukur', '>=', $semester->tanggal_mulai->toDateString())
                    ->whereDate('tanggal_ukur', '<=', $semester->tanggal_selesai->toDateString())
                    ->orderByDesc('tanggal_ukur')->first();

                if ($periksa !== null) {
                    foreach (array_keys(PemeriksaanKesehatan::BAGIAN) as $bagian) {
                        $hasil[$kolom][$bagian] = $periksa->{$bagian}->value;
                    }

                    $hasil[$kolom]['catatan'] = (string) $periksa->catatan;
                }

                if ($ukur !== null) {
                    $hasil[$kolom]['berat'] = Pengukuran::angka((float) $ukur->berat_badan).' kg';
                    $hasil[$kolom]['tinggi'] = Pengukuran::angka((float) $ukur->tinggi_badan).' cm';
                }
            }
        }

        return $hasil;
    }

    /**
     * Semester tahun ajaran itu, berurut waktu.
     *
     * @return Collection<int, Semester>
     */
    private function semester(TahunAjaran $tahun): Collection
    {
        return Semester::query()->where('tahun_ajaran_id', $tahun->id)->orderBy('tanggal_mulai')->get();
    }

    /**
     * Alamat anak dalam satu baris.
     */
    private function alamat(Murid $murid): string
    {
        $rt = $murid->alamat_rt || $murid->alamat_rw ? 'RT '.($murid->alamat_rt ?: '-').'/RW '.($murid->alamat_rw ?: '-') : '';

        return implode(', ', array_filter([(string) $murid->alamat_jalan, $rt, (string) $murid->kode_pos]));
    }

    /**
     * Foto anak yang sudah dikecilkan, atau null jika tidak ada.
     */
    private function foto(Murid $murid): ?string
    {
        $disk = Storage::disk(JenisBerkas::FotoAnak->disk());

        return $murid->foto !== null && $disk->exists($murid->foto)
            ? GambarKecil::uri((string) $disk->get($murid->foto), 400)
            : null;
    }

    /**
     * Tanggal seperti "16 Desember 2019", atau teks kosong.
     */
    private function tanggal(?DateTimeInterface $tanggal): string
    {
        return $tanggal === null ? '' : Carbon::instance($tanggal)->locale('id')->translatedFormat('j F Y');
    }

    /**
     * Pengaturan berbentuk teks, atau teks kosong.
     */
    private function teks(KunciPengaturan $kunci): string
    {
        $nilai = $this->pengaturan->ambil($kunci);

        return is_string($nilai) ? $nilai : '';
    }
}
