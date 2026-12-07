<?php

namespace Tests\Feature\Rapor;

use App\Actions\Rapor\AjukanRapor;
use App\Actions\Rapor\BuatDrafRapor;
use App\Actions\Rapor\BukaRevisiRapor;
use App\Actions\Rapor\HapusFotoKegiatan;
use App\Actions\Rapor\KembalikanRapor;
use App\Actions\Rapor\SetujuiRapor;
use App\Actions\Rapor\SiapkanTemplateRapor;
use App\Actions\Rapor\SimpanIsiRapor;
use App\Actions\Rapor\SimpanPengukuran;
use App\Actions\Rapor\UnggahFotoKegiatan;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Absensi\StatusAbsensi;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Rapor\JenisDaftarRapor;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Rapor\IsiRapor;
use App\Filament\Pages\Rapor\PengisianRapor;
use App\Filament\Pages\Rapor\PersetujuanRapor;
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
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\ProfilPegawai;
use App\Notifications\Rapor\RaporDiajukan;
use App\Notifications\Rapor\RaporDikembalikan;
use App\Support\Absensi\RekapAbsensi;
use App\Support\Rapor\KelengkapanRapor;
use App\Support\Rapor\RaporPdf;
use App\Support\Rapor\SusunIsiRapor;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Pengajuan, persetujuan, penerbitan, dan revisi rapor (spec 7.4). Semester Ganjil 2027/2028 mulai 12/07/2027; tanggal
 * akhir hitung diatur 23/07/2027 dan tanggal pembagian 30/07/2027 agar rentang kehadiran pendek. Waktu uji 26/07/2027.
 */
class PengajuanRaporTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use GambarUji;
    use RefreshDatabase;

    private TahunAjaran $tahun;

    private Semester $ganjil;

    private Kelas $kelas;

    private Akun $wali;

    private Akun $pendamping;

    private Akun $kepala;

    private Murid $aisyah;

    private Murid $bima;

    protected function setUp(): void
    {
        parent::setUp();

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

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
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

    // ---- Kelengkapan ----

    public function test_hari_belum_diisi_dan_pengukuran_kosong_menghalangi_pengajuan(): void
    {
        $rapor = $this->rapor($this->aisyah);
        $kurang = KelengkapanRapor::kekurangan($rapor);

        $this->assertContains('Absensi: 10 hari Belum diisi sampai 23/07/2027.', $kurang);
        $this->assertContains('Pengukuran tumbuh kembang semester ini belum dicatat.', $kurang);

        $lengkap = $this->lengkapi($this->aisyah);
        $this->assertSame([], KelengkapanRapor::kekurangan($lengkap));
    }

    // ---- SusunIsiRapor ----

    public function test_isi_rapor_disusun_dalam_bentuk_spec_7_1(): void
    {
        $isi = app(SusunIsiRapor::class)->dari($this->lengkapi($this->aisyah, ['2027-07-13' => 'sakit', '2027-07-14' => 'izin', '2027-07-15' => 'alpa', '2027-07-16' => 'alpa']));

        $this->assertSame(['sekolah', 'tahun_pelajaran', 'semester', 'murid', 'kelompok', 'fase', 'bagian', 'kokurikuler', 'panca_cinta', 'refleksi_guru', 'kehadiran', 'pengukuran', 'pengesahan', 'lampiran'], array_keys($isi));
        $this->assertSame(['nama' => 'Aisyah Putri', 'sapaan' => 'Ica'], $isi['murid']);
        $this->assertSame('2027/2028', $isi['tahun_pelajaran']);
        $this->assertSame('Ganjil', $isi['semester']);
        $this->assertSame('B', $isi['kelompok']);
        $this->assertSame('FONDASI', $isi['fase']);
        $this->assertSame(['A', 'B', 'C'], array_column($isi['bagian'], 'kode'));
        $this->assertSame('Berkembang Sesuai Harapan', $isi['bagian'][0]['butir'][0]['tingkat']);
        $this->assertSame(['sakit' => 1, 'izin' => 1, 'tanpa_keterangan' => 2], $isi['kehadiran']);
        $this->assertSame(['tb' => '105 Cm/Normal', 'bb' => '17 Kg/Normal', 'lk' => '49,5 Cm/Normal'], $isi['pengukuran']);
        $this->assertSame(['tempat' => 'Karawang', 'tanggal' => '2027-07-30', 'wali_kelas' => 'Bu Wali, S.Pd', 'kepala_ra' => 'Erni Kepala, S.Ag'], $isi['pengesahan']);
        $this->assertCount(8, $isi['lampiran']);
        $this->assertNull($isi['sekolah']['logo']);
    }

    public function test_kehadiran_dihitung_sampai_tanggal_akhir_hitung_saja_dan_mencakup_kelas_lama(): void
    {
        $kelasLama = $this->buatKelas($this->tahun, 'B2', 'B');
        $dodi = $this->buatMurid(['nama_lengkap' => 'Dodi', 'tanggal_lahir' => '2022-10-01']);
        $this->tempatkan($dodi, $kelasLama, '2027-07-12', '2027-07-16');
        $this->tempatkan($dodi, $this->kelas, '2027-07-19');
        app(BuatDrafRapor::class)->handle($this->wali, $this->kelas, $this->ganjil);

        // Sakit di kelas lama, alpa di kelas baru, dan alpa setelah tanggal akhir hitung yang tidak dihitung.
        AbsensiKelas::query()->create(['kelas_id' => $kelasLama->id, 'tanggal' => '2027-07-13', 'disimpan_oleh_id' => $this->wali->id]);
        AbsensiMurid::query()->create(['murid_id' => $dodi->id, 'tanggal' => '2027-07-13', 'kelas_id' => $kelasLama->id, 'status' => 'sakit', 'diubah_oleh_id' => $this->wali->id]);
        $this->isiAbsensi($dodi, ['2027-07-20' => 'alpa', '2027-07-26' => 'alpa'], '2027-07-26', '2027-07-19');

        $isi = app(SusunIsiRapor::class)->dari($this->rapor($dodi));
        $this->assertSame(['sakit' => 1, 'izin' => 0, 'tanpa_keterangan' => 1], $isi['kehadiran']);
    }

    public function test_isi_siap_cetak_menjadi_pdf_beserta_foto(): void
    {
        $foto = app(UnggahFotoKegiatan::class)->handle($this->wali, $this->kelas, $this->ganjil, UploadedFile::fake()->createWithContent('a.jpg', $this->jpeg(1600, 1200)), 'Menanam');
        $isi = app(SusunIsiRapor::class)->dari($this->lengkapi($this->aisyah, idFoto: $foto->id));

        $this->assertSame($foto->berkas, $isi['lampiran'][0]['foto']['berkas']);
        $this->assertSame([1280, 960], [$isi['lampiran'][0]['foto']['lebar'], $isi['lampiran'][0]['foto']['tinggi']]);

        $cetak = app(SusunIsiRapor::class)->siapCetak($isi);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $cetak['lampiran'][0]['foto']['uri']);
        $this->assertNull($cetak['lampiran'][1]['foto']);
        $this->assertStringStartsWith('%PDF', RaporPdf::buat($cetak)->output());
    }

    // ---- AjukanRapor ----

    public function test_wali_kelas_mengajukan_dan_kepala_ra_dikabari_sekali(): void
    {
        Notification::fake();
        $a = $this->lengkapi($this->aisyah);
        $b = $this->lengkapi($this->bima);

        $this->assertSame(2, $this->ajukan($a, $b));

        $a->refresh();
        $this->assertSame(StatusRapor::Diajukan, $a->status);
        $this->assertSame($this->wali->id, $a->diajukan_oleh_id);
        $this->assertNotNull($a->diajukan_pada);
        $this->assertFalse($a->dapatDiubah());
        $this->assertSame(2, LogAktivitas::query()->where('aksi', AksiLog::RaporAjukan->value)->count());
        Notification::assertSentTo($this->kepala, RaporDiajukan::class, fn (RaporDiajukan $n): bool => $n->jumlah === 2 && $n->namaKelas === 'B1');
        Notification::assertSentTimes(RaporDiajukan::class, 1);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pengajuDitolak(): array
    {
        return ['guru pendamping' => ['pendamping'], 'guru kelas lain' => ['guru_lain'], 'Operator' => ['operator'], 'Kepala RA' => ['kepala']];
    }

    #[DataProvider('pengajuDitolak')]
    public function test_selain_wali_kelas_tidak_dapat_mengajukan(string $siapa): void
    {
        $rapor = $this->lengkapi($this->aisyah);
        $pelaku = match ($siapa) {
            'pendamping' => $this->pendamping,
            'guru_lain' => tap($this->buatGuru('Guru Lain'), fn (Akun $g) => $this->buatPenugasan($this->buatKelas($this->tahun, 'B2', 'B'), $g, JenisPenugasan::WaliKelas, '2027-07-12')),
            'operator' => Akun::factory()->berperan(PeranBawaan::Operator)->create(),
            default => $this->kepala,
        };

        $this->expectException(AuthorizationException::class);
        app(AjukanRapor::class)->handle($pelaku, [$rapor]);
    }

    public function test_satu_rapor_belum_lengkap_menggagalkan_seluruh_pengajuan(): void
    {
        $a = $this->lengkapi($this->aisyah);

        try {
            $this->ajukan($a, $this->rapor($this->bima));
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Bima', $e->errors()['rapor'][0]);
        }

        $this->assertSame(StatusRapor::Draf, $a->fresh()?->status);
    }

    public function test_rapor_yang_sudah_diajukan_atau_dari_dua_kelas_ditolak(): void
    {
        $a = $this->lengkapi($this->aisyah);
        $this->ajukan($a);

        $this->expectException(ValidationException::class);
        $this->ajukan($a->fresh() ?? $a);
    }

    // ---- KembalikanRapor ----

    public function test_kepala_ra_mengembalikan_dengan_catatan_lalu_wali_kelas_mengajukan_ulang(): void
    {
        Notification::fake();
        $a = $this->lengkapi($this->aisyah);
        $this->ajukan($a);

        try {
            app(KembalikanRapor::class)->handle($this->kepala, $a, '  ');
            $this->fail('Catatan kosong seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('catatan', $e->errors());
        }

        app(KembalikanRapor::class)->handle($this->kepala, $a, 'Refleksi guru terlalu singkat');
        $a->refresh();
        $this->assertSame(StatusRapor::Dikembalikan, $a->status);
        $this->assertSame('Refleksi guru terlalu singkat', $a->catatan_pengembalian);
        Notification::assertSentTo($this->wali, RaporDikembalikan::class, fn (RaporDikembalikan $n): bool => $n->idRapor === $a->id);
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::RaporKembalikan->value)->exists());

        app(SimpanIsiRapor::class)->handle($this->wali, $a, ['refleksi_guru' => 'Alhamdulillah, ananda tumbuh dengan sangat baik.']);
        $this->assertSame(1, $this->ajukan($a->fresh() ?? $a));
    }

    public function test_kembalikan_hanya_dari_diajukan_dan_hanya_kepala_ra(): void
    {
        $a = $this->lengkapi($this->aisyah);

        try {
            app(KembalikanRapor::class)->handle($this->kepala, $a, 'Perbaiki.');
            $this->fail('Draf seharusnya tidak dapat dikembalikan.');
        } catch (ValidationException) {
        }

        $this->ajukan($a);
        $this->expectException(AuthorizationException::class);
        app(KembalikanRapor::class)->handle(Akun::factory()->berperan(PeranBawaan::Operator)->create(), $a, 'Perbaiki.');
    }

    // ---- SetujuiRapor ----

    public function test_setujui_menerbitkan_dan_menyalin_isi_yang_tidak_berubah_lagi(): void
    {
        $a = $this->lengkapi($this->aisyah, ['2027-07-13' => 'sakit']);
        $b = $this->lengkapi($this->bima);
        $this->ajukan($a, $b);

        $this->assertSame(2, app(SetujuiRapor::class)->handle($this->kepala, [$a, $b]));

        $a->refresh();
        $this->assertSame(StatusRapor::Terbit, $a->status);
        $this->assertSame($this->kepala->id, $a->disetujui_oleh_id);
        $this->assertNotNull($a->terbit_pada);
        $salinan = $a->isi_terbit;
        $this->assertSame(1, $salinan['kehadiran']['sakit']);
        $this->assertSame(2, LogAktivitas::query()->where('aksi', AksiLog::RaporTerbitkan->value)->count());

        // Data sumber berubah sesudah terbit: absensi, pengukuran, butir, pengaturan, dan nama.
        AbsensiMurid::query()->where('murid_id', $this->aisyah->id)->update(['status' => 'hadir']);
        app(SimpanPengukuran::class)->handle($this->wali, $this->aisyah, $this->kelas, ['tanggal_ukur' => '2027-07-21', 'tinggi_badan' => 90, 'berat_badan' => 10, 'lingkar_kepala' => 49.5]);
        ButirCapaian::query()->update(['teks' => 'Teks baru']);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['fase_rapor' => 'Lanjutan', 'kota' => 'Bekasi']);
        $this->aisyah->update(['nama_lengkap' => 'Nama Lain']);

        $this->assertSame($salinan, $a->fresh()?->isi_terbit);
        $this->assertFalse($a->fresh()?->dapatDiubah());
    }

    public function test_setujui_baru_dapat_mulai_tanggal_akhir_hitung(): void
    {
        $this->ganjil->update(['tanggal_akhir_hitung' => '2027-07-28']);
        $this->isiAbsensi($this->aisyah, sampai: '2027-07-28');
        $a = $this->lengkapi($this->aisyah);
        // Pengajuan sebelum tanggal akhir hitung boleh: hari sesudah hari ini belum dihitung Belum diisi.
        $this->ajukan($a);

        try {
            app(SetujuiRapor::class)->handle($this->kepala, [$a]);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('baru dapat disetujui mulai 28/07/2027', $e->errors()['rapor'][0]);
        }

        // Pada tanggal akhir hitung, hari yang belum diisi sejak pengajuan membuat rapor tidak lengkap.
        Carbon::setTestNow('2027-07-28 09:00:00');

        try {
            app(SetujuiRapor::class)->handle($this->kepala, [$a]);
            $this->fail('Seharusnya ditolak karena absensi belum diisi.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('menjadi belum lengkap', $e->errors()['rapor'][0]);
        }

        $this->isiAbsensi($this->aisyah, sampai: '2027-07-28');
        $this->assertSame(1, app(SetujuiRapor::class)->handle($this->kepala, [$a]));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function syaratTerbit(): array
    {
        return [
            'tanggal pembagian belum diatur' => ['pembagian', 'Tanggal pembagian rapor'],
            'penanda tangan belum diatur' => ['penanda', 'Penanda tangan Kepala RA'],
        ];
    }

    #[DataProvider('syaratTerbit')]
    public function test_setujui_mensyaratkan_tanggal_pembagian_dan_penanda_tangan(string $kosong, string $pesan): void
    {
        $a = $this->lengkapi($this->aisyah);
        $this->ajukan($a);

        if ($kosong === 'pembagian') {
            $this->ganjil->update(['tanggal_pembagian_rapor' => null]);
        } else {
            app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['akun_penanda_tangan_id' => null]);
        }

        try {
            app(SetujuiRapor::class)->handle($this->kepala, [$a]);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString($pesan, $e->errors()['rapor'][0]);
        }

        $this->assertSame(StatusRapor::Diajukan, $a->fresh()?->status);
    }

    public function test_setujui_hanya_rapor_diajukan_dan_hanya_kepala_ra(): void
    {
        $a = $this->lengkapi($this->aisyah);

        try {
            app(SetujuiRapor::class)->handle($this->kepala, [$a]);
            $this->fail('Draf seharusnya tidak dapat disetujui.');
        } catch (ValidationException) {
        }

        $this->ajukan($a);
        $this->expectException(AuthorizationException::class);
        app(SetujuiRapor::class)->handle($this->wali, [$a]);
    }

    public function test_tahun_selesai_tidak_dapat_disetujui(): void
    {
        $a = $this->lengkapi($this->aisyah);
        $this->ajukan($a);
        $this->tahun->update(['status' => StatusTahunAjaran::Selesai]);

        $this->expectException(ValidationException::class);
        app(SetujuiRapor::class)->handle($this->kepala, [$a]);
    }

    // ---- BukaRevisiRapor ----

    public function test_revisi_membuat_versi_baru_berisi_salinan_dan_melewati_alur_yang_sama(): void
    {
        $a = $this->lengkapi($this->aisyah);
        $this->ajukan($a);
        app(SetujuiRapor::class)->handle($this->kepala, [$a]);

        $v2 = app(BukaRevisiRapor::class)->handle($this->kepala, $a, 'Salah ketik nama kegiatan');

        $this->assertSame(2, $v2->versi);
        $this->assertSame(StatusRapor::Draf, $v2->status);
        $this->assertSame('Salah ketik nama kegiatan', $v2->alasan_revisi);
        $this->assertSame($this->kepala->id, $v2->dibuka_oleh_id);
        $this->assertSame($a->capaian()->count(), $v2->capaian()->count());
        $this->assertSame(5, $v2->pancaCinta()->count());
        $this->assertSame(8, $v2->lampiran()->count());
        $this->assertSame(StatusRapor::Terbit, $a->fresh()?->status);
        $this->assertSame([], KelengkapanRapor::kekurangan($v2));
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::RaporBukaRevisi->value)->exists());

        // Versi lama tidak dapat dibuka lagi selama ada versi yang lebih baru.
        try {
            app(BukaRevisiRapor::class)->handle($this->kepala, $a, 'Lagi');
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
        }

        app(SimpanIsiRapor::class)->handle($this->wali, $v2, ['capaian_kokurikuler' => 'Capaian sudah dibetulkan.']);
        $this->ajukan($v2);
        app(SetujuiRapor::class)->handle($this->kepala, [$v2]);
        $v2->refresh();
        $a->refresh();
        $this->assertSame('Capaian sudah dibetulkan.', $v2->isi_terbit['kokurikuler']['capaian']);
        $this->assertSame("Ananda {$this->aisyah->nama_lengkap} aktif.", $a->isi_terbit['kokurikuler']['capaian']);
    }

    public function test_revisi_menolak_alasan_kosong_draf_dan_tahun_selesai(): void
    {
        $a = $this->lengkapi($this->aisyah);

        try {
            app(BukaRevisiRapor::class)->handle($this->kepala, $a, 'Alasan');
            $this->fail('Draf seharusnya tidak dapat dibuka kembali.');
        } catch (ValidationException) {
        }

        $this->ajukan($a);
        app(SetujuiRapor::class)->handle($this->kepala, [$a]);

        try {
            app(BukaRevisiRapor::class)->handle($this->kepala, $a, '');
            $this->fail('Alasan kosong seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('alasan', $e->errors());
        }

        $this->tahun->update(['status' => StatusTahunAjaran::Selesai]);
        $this->expectException(ValidationException::class);
        app(BukaRevisiRapor::class)->handle($this->kepala, $a, 'Alasan');
    }

    public function test_foto_yang_dipakai_rapor_terbit_tetap_tidak_dapat_dihapus(): void
    {
        $foto = app(UnggahFotoKegiatan::class)->handle($this->wali, $this->kelas, $this->ganjil, UploadedFile::fake()->createWithContent('a.jpg', $this->jpeg(800, 600)), null);
        $a = $this->lengkapi($this->aisyah, idFoto: $foto->id);
        $this->ajukan($a);
        app(SetujuiRapor::class)->handle($this->kepala, [$a]);

        $this->expectException(ValidationException::class);
        app(HapusFotoKegiatan::class)->handle($this->wali, $foto);
    }

    // ---- Halaman ----

    public function test_kepala_ra_menyetujui_massal_dan_mengembalikan_di_halaman_persetujuan(): void
    {
        $a = $this->lengkapi($this->aisyah);
        $b = $this->lengkapi($this->bima);
        $this->ajukan($a, $b);
        $this->actingAs($this->kepala);

        Livewire::withQueryParams(['kelas' => $this->kelas->id, 'semester' => $this->ganjil->id])->test(PersetujuanRapor::class)
            ->assertCanSeeTableRecords([$a, $b])
            ->callTableAction('kembalikan', $b, ['catatan' => 'Lengkapi deskripsi'])
            ->assertHasNoTableActionErrors()
            ->callTableBulkAction('setujuiMassal', [$a])
            ->assertNotified('1 rapor terbit.');

        $this->assertSame(StatusRapor::Terbit, $a->fresh()?->status);
        $this->assertSame(StatusRapor::Dikembalikan, $b->fresh()?->status);

        Livewire::test(PersetujuanRapor::class)
            ->filterTable('status', StatusRapor::Terbit->value)
            ->assertCanSeeTableRecords([$a])
            ->callTableAction('bukaRevisi', $a, ['alasan' => 'Perbaikan nama'])
            ->assertHasNoTableActionErrors();

        $this->assertSame(2, $this->rapor($this->aisyah)->versi);
    }

    public function test_halaman_persetujuan_hanya_untuk_pemegang_rapor_setujui(): void
    {
        foreach ([$this->wali, Akun::factory()->berperan(PeranBawaan::Operator)->create()] as $akun) {
            $this->actingAs($akun)->get(PersetujuanRapor::getUrl())->assertForbidden();
        }

        $this->actingAs($this->kepala)->get(PersetujuanRapor::getUrl())->assertOk();
    }

    public function test_wali_kelas_mengajukan_dari_halaman_isi_rapor(): void
    {
        $a = $this->lengkapi($this->aisyah);
        $this->actingAs($this->pendamping);
        Livewire::test(IsiRapor::class, ['rapor' => $a])->assertActionHidden('ajukan');

        $this->actingAs($this->wali);
        Livewire::test(IsiRapor::class, ['rapor' => $a])
            ->assertActionVisible('ajukan')
            ->assertActionHidden('setujui')
            ->callAction('ajukan')
            ->assertNotified('Rapor diajukan ke Kepala RA.');

        $this->assertSame(StatusRapor::Diajukan, $a->fresh()?->status);

        $this->actingAs($this->kepala);
        Livewire::test(IsiRapor::class, ['rapor' => $a->fresh()])
            ->assertActionVisible('setujui')
            ->callAction('kembalikan', ['catatan' => 'Periksa lagi bagian C'])
            ->assertSee('Periksa lagi bagian C');
    }

    public function test_ajukan_semua_yang_lengkap_dari_halaman_pengisian(): void
    {
        $this->lengkapi($this->aisyah);
        $this->actingAs($this->wali);

        Livewire::withQueryParams(['kelas' => $this->kelas->id, 'semester' => $this->ganjil->id])->test(PengisianRapor::class)
            ->callAction('ajukanSemua')
            ->assertNotified('1 rapor diajukan ke Kepala RA.');

        $this->assertSame(StatusRapor::Diajukan, $this->rapor($this->aisyah)->status);
        $this->assertSame(StatusRapor::Draf, $this->rapor($this->bima)->status);

        $this->actingAs($this->pendamping);
        Livewire::withQueryParams(['kelas' => $this->kelas->id, 'semester' => $this->ganjil->id])->test(PengisianRapor::class)
            ->assertActionHidden('ajukanSemua');
    }

    public function test_tombol_revisi_di_isi_rapor_membuka_versi_baru(): void
    {
        $a = $this->lengkapi($this->aisyah);
        $this->ajukan($a);
        app(SetujuiRapor::class)->handle($this->kepala, [$a]);
        $this->actingAs($this->kepala);

        Livewire::test(IsiRapor::class, ['rapor' => $a->fresh()])
            ->assertActionVisible('bukaRevisi')
            ->callAction(TestAction::make('bukaRevisi'), ['alasan' => 'Nama kegiatan salah'])
            ->assertRedirect(IsiRapor::getUrl(['rapor' => $this->rapor($this->aisyah)->id]));

        $this->actingAs($this->wali);
        Livewire::test(IsiRapor::class, ['rapor' => $this->rapor($this->aisyah)])
            ->assertSee('Revisi dibuka dengan alasan: Nama kegiatan salah');
    }

    public function test_notifikasi_membuka_halaman_tujuan(): void
    {
        $diajukan = new RaporDiajukan($this->kelas->id, $this->ganjil->id, 'B1', 'Ganjil', 2, 'Bu Wali');
        $this->assertStringContainsString('persetujuan-rapor?kelas='.$this->kelas->id, (string) $diajukan->url());

        $rapor = $this->rapor($this->aisyah);
        $kembali = new RaporDikembalikan($rapor->id, 'Aisyah', 'Perbaiki refleksi');
        $this->assertStringContainsString('isi-rapor/'.$rapor->id, (string) $kembali->url());
        $this->assertSame('Catatan Kepala RA: Perbaiki refleksi. Perbaiki rapornya, lalu ajukan ulang.', $kembali->pesan());
    }
}
