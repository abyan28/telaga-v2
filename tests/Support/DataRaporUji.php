<?php

namespace Tests\Support;

use App\Actions\Rapor\AjukanRapor;
use App\Actions\Rapor\BuatDrafRapor;
use App\Actions\Rapor\SiapkanTemplateRapor;
use App\Actions\Rapor\SimpanIsiRapor;
use App\Actions\Rapor\SimpanPengukuran;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Absensi\StatusAbsensi;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Rapor\JenisDaftarRapor;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Absensi\AbsensiKelas;
use App\Models\Absensi\AbsensiMurid;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\Semester;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Rapor\ButirCapaian;
use App\Models\Rapor\DaftarRapor;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Models\Sistem\ProfilPegawai;
use App\Support\Absensi\RekapAbsensi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Data uji rapor bersama (spec 7.4, 7.5, 7.7). Kelas tes juga memakai DataAkademikUji dan DataMuridUji. Semester Ganjil
 * 2027/2028 mulai 12/07/2027; tanggal akhir hitung 23/07/2027 dan tanggal pembagian 30/07/2027.
 */
trait DataRaporUji
{
    private TahunAjaran $tahun;

    private Semester $ganjil;

    private Kelas $kelas;

    private Akun $wali;

    private Akun $pendamping;

    private Akun $kepala;

    private Murid $aisyah;

    private Murid $bima;

    /**
     * Tahun ajaran 2027/2028 beserta template, satu kelas B1 dengan wali kelas, pendamping, Kepala RA, dua murid, dan
     * draf rapornya. Waktu uji dibekukan pada 26/07/2027. Dipanggil dari setUp().
     */
    private function siapkanRapor(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2027-07-26 09:00:00');
        $this->tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        app(SiapkanTemplateRapor::class)->handle($this->tahun);
        $this->ganjil = Semester::query()->where('tahun_ajaran_id', $this->tahun->id)->where('jenis', 'ganjil')->firstOrFail();
        $this->ganjil->update(['tanggal_akhir_hitung' => '2027-07-23', 'tanggal_pembagian_rapor' => '2027-07-30']);
        $this->kelas = $this->buatKelas($this->tahun, 'B1', 'B');
        $this->wali = $this->buatGuru('Bu Wali');
        $this->pendamping = $this->buatGuru('Bu Pendamping');
        $this->buatPenugasan($this->kelas, $this->wali, JenisPenugasan::WaliKelas, '2027-07-12');
        $this->buatPenugasan($this->kelas, $this->pendamping, JenisPenugasan::GuruPendamping, '2027-07-12');
        $this->kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create(['nama' => 'Erni Kepala']);
        ProfilPegawai::query()->create(['akun_id' => $this->kepala->id, 'gelar' => 'S.Ag']);
        ProfilPegawai::query()->create(['akun_id' => $this->wali->id, 'gelar' => 'S.Pd']);
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        app(SimpanPengaturan::class)->handle($admin, ['kota' => 'Karawang', 'akun_penanda_tangan_id' => $this->kepala->id, 'fase_rapor' => 'Fondasi']);
        $this->aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah Putri', 'nama_panggilan' => 'Ica', 'jenis_kelamin' => JenisKelamin::Perempuan, 'tanggal_lahir' => '2022-09-01']);
        $this->bima = $this->buatMurid(['nama_lengkap' => 'Bima', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'tanggal_lahir' => '2022-10-01']);
        $this->tempatkan($this->aisyah, $this->kelas, '2027-07-12');
        $this->tempatkan($this->bima, $this->kelas, '2027-07-12');
        app(BuatDrafRapor::class)->handle($this->wali, $this->kelas, $this->ganjil);
    }

    /**
     * Rapor versi terbaru seorang murid.
     */
    private function rapor(Murid $murid): Rapor
    {
        return Rapor::query()->where('murid_id', $murid->id)->orderByDesc('versi')->firstOrFail();
    }

    /**
     * Mengisi semua isian guru, absensi semua hari efektif sampai tanggal akhir hitung, dan satu pengukuran.
     *
     * @param  array<string, string>  $statusKhusus  tanggal => status absensi selain Hadir
     */
    private function lengkapi(Murid $murid, array $statusKhusus = [], ?int $idFoto = null): Rapor
    {
        $rapor = $this->rapor($murid);
        $id = fn (JenisDaftarRapor $j): array => DaftarRapor::query()->where('jenis', $j->value)->where('aktif', true)->orderBy('urutan')->pluck('id')->all();
        $predikat = $id(JenisDaftarRapor::PredikatPancaCinta)[0];

        app(SimpanIsiRapor::class)->handle($this->wali, $rapor, [
            'capaian' => ButirCapaian::query()->where('aktif', true)->pluck('id')->mapWithKeys(fn ($b): array => [$b => 'bsh'])->all(),
            'capaian_kokurikuler' => "Ananda {$murid->nama_lengkap} aktif.",
            'refleksi_guru' => 'Alhamdulillah.',
            'panca_cinta' => collect($id(JenisDaftarRapor::AspekPancaCinta))->mapWithKeys(fn ($a): array => [$a => ['predikat_id' => $predikat, 'deskripsi' => 'Baik sekali.']])->all(),
            'lampiran' => collect($id(JenisDaftarRapor::DimensiProfil))->mapWithKeys(fn ($d, $i): array => [$d => ['capaian' => "Capaian dimensi {$i}.", 'foto_kegiatan_id' => $i === 0 ? $idFoto : null]])->all(),
        ]);

        $this->isiAbsensi($murid, $statusKhusus);
        app(SimpanPengukuran::class)->handle($this->wali, $murid, $this->kelas, ['tanggal_ukur' => '2027-07-20', 'tinggi_badan' => 105, 'berat_badan' => 17, 'lingkar_kepala' => 49.5]);

        return $rapor->fresh() ?? $rapor;
    }

    /**
     * Menyimpan absensi kelas langsung ke database untuk setiap hari efektif sampai tanggal akhir hitung.
     *
     * @param  array<string, string>  $statusKhusus
     */
    private function isiAbsensi(Murid $murid, array $statusKhusus = [], string $sampai = '2027-07-23', string $dari = '2027-07-12'): void
    {
        foreach (app(RekapAbsensi::class)->hariEfektif(Carbon::parse($dari), Carbon::parse($sampai)) as $hari) {
            AbsensiKelas::query()->firstOrCreate(['kelas_id' => $this->kelas->id, 'tanggal' => $hari->toDateString()], ['disimpan_oleh_id' => $this->wali->id]);
            AbsensiMurid::query()->updateOrCreate(
                ['murid_id' => $murid->id, 'tanggal' => $hari->toDateString()],
                ['kelas_id' => $this->kelas->id, 'status' => $statusKhusus[$hari->toDateString()] ?? StatusAbsensi::Hadir->value, 'diubah_oleh_id' => $this->wali->id],
            );
        }
    }

    /**
     * Mengajukan rapor-rapor oleh wali kelas.
     */
    private function ajukan(Rapor ...$rapor): int
    {
        return app(AjukanRapor::class)->handle($this->wali, $rapor);
    }
}
