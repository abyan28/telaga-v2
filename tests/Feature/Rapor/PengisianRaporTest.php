<?php

namespace Tests\Feature\Rapor;

use App\Actions\Rapor\BuatDrafRapor;
use App\Actions\Rapor\HapusButirCapaian;
use App\Actions\Rapor\HapusFotoKegiatan;
use App\Actions\Rapor\SalinKokurikulerKelas;
use App\Actions\Rapor\SiapkanTemplateRapor;
use App\Actions\Rapor\SimpanIsiRapor;
use App\Actions\Rapor\SimpanJadwalRapor;
use App\Actions\Rapor\SimpanKokurikulerKelas;
use App\Actions\Rapor\UnggahFotoKegiatan;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Rapor\JenisDaftarRapor;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Rapor\FotoKegiatan as HalamanFoto;
use App\Filament\Pages\Rapor\IsiRapor;
use App\Filament\Pages\Rapor\JadwalRapor;
use App\Filament\Pages\Rapor\KokurikulerKelas as HalamanKokurikuler;
use App\Filament\Pages\Rapor\PengisianRapor;
use App\Filament\Resources\Rapor\ButirCapaian\Pages\ManageButirCapaian;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\PenugasanGuru;
use App\Models\Kesiswaan\Semester;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Rapor\ButirCapaian;
use App\Models\Rapor\DaftarRapor;
use App\Models\Rapor\FotoKegiatan;
use App\Models\Rapor\KokurikulerKelas;
use App\Models\Rapor\Rapor;
use App\Models\Rapor\RaporCapaian;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Beranda\BerandaGuru;
use App\Support\Rapor\AturanRapor;
use App\Support\Rapor\KelengkapanRapor;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Pengisian rapor (spec 7.3): draf, isian, kelengkapan, foto kegiatan, kokurikuler kelas, jadwal rapor, dan halamannya.
 * Waktu uji: 18/08/2027, semester Ganjil 2027/2028 (12/07 sampai 18/12/2027).
 */
class PengisianRaporTest extends TestCase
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

    private Murid $aisyah;

    private Murid $bima;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Carbon::setTestNow('2027-08-18 09:00:00');
        $this->tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        app(SiapkanTemplateRapor::class)->handle($this->tahun);
        $this->ganjil = $this->semester($this->tahun, 'ganjil');
        $this->kelas = $this->buatKelas($this->tahun, 'A1');
        $this->wali = $this->buatGuru('Bu Wali');
        $this->pendamping = $this->buatGuru('Bu Pendamping');
        $this->buatPenugasan($this->kelas, $this->wali, JenisPenugasan::WaliKelas, '2027-07-12');
        $this->buatPenugasan($this->kelas, $this->pendamping, JenisPenugasan::GuruPendamping, '2027-07-12');
        $this->aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $this->bima = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $this->tempatkan($this->aisyah, $this->kelas, '2027-07-12');
        $this->tempatkan($this->bima, $this->kelas, '2027-07-12');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Semester Ganjil atau Genap sebuah tahun ajaran.
     */
    private function semester(TahunAjaran $tahun, string $jenis): Semester
    {
        return Semester::query()->where('tahun_ajaran_id', $tahun->id)->where('jenis', $jenis)->firstOrFail();
    }

    /**
     * Membuat draf kelas ini lewat action dan mengembalikan rapor Aisyah.
     */
    private function drafAisyah(): Rapor
    {
        app(BuatDrafRapor::class)->handle($this->wali, $this->kelas, $this->ganjil);

        return Rapor::query()->where('murid_id', $this->aisyah->id)->firstOrFail();
    }

    /**
     * Menyimpan isian rapor, secara bawaan oleh wali kelas.
     *
     * @param  array<string, mixed>  $data
     */
    private function simpanIsi(Rapor $rapor, array $data, ?Akun $pelaku = null): Rapor
    {
        return app(SimpanIsiRapor::class)->handle($pelaku ?? $this->wali, $rapor, $data);
    }

    /**
     * Mengunggah satu foto contoh ke galeri sebuah kelas.
     */
    private function foto(?Kelas $kelas = null, ?Akun $oleh = null): FotoKegiatan
    {
        return app(UnggahFotoKegiatan::class)->handle(
            $oleh ?? $this->wali,
            $kelas ?? $this->kelas,
            $this->ganjil,
            UploadedFile::fake()->createWithContent('kegiatan.jpg', $this->jpeg(1600, 1200)),
            'Menanam',
        );
    }

    /**
     * Id isian daftar rapor aktif satu jenis.
     *
     * @return list<int>
     */
    private function idDaftar(JenisDaftarRapor $jenis): array
    {
        return DaftarRapor::query()->where('jenis', $jenis->value)->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    // --- BuatDrafRapor ---

    public function test_draf_dibuat_untuk_setiap_murid_dan_tidak_ganda(): void
    {
        $dibuat = app(BuatDrafRapor::class)->handle($this->wali, $this->kelas, $this->ganjil);
        $ulang = app(BuatDrafRapor::class)->handle($this->wali, $this->kelas, $this->ganjil);

        $this->assertSame(2, $dibuat);
        $this->assertSame(0, $ulang);
        $this->assertSame(2, Rapor::query()->count());
        $this->assertSame(StatusRapor::Draf, Rapor::query()->firstOrFail()->status);
        $this->assertSame(1, Rapor::query()->firstOrFail()->versi);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::RaporBuatDraf->value)->count());
    }

    public function test_murid_calon_atau_pindah_sekolah_sebelum_akhir_hitung_tidak_dibuatkan(): void
    {
        $calon = $this->buatMurid(['nama_lengkap' => 'Calon']);
        $calon->update(['status' => StatusMurid::Calon]);
        $this->tempatkan($calon, $this->kelas, '2027-07-12');

        $pergi = $this->buatMurid(['nama_lengkap' => 'Pergi']);
        $this->tempatkan($pergi, $this->kelas, '2027-07-12', '2027-09-30');

        $dibuat = app(BuatDrafRapor::class)->handle($this->wali, $this->kelas, $this->ganjil);

        $this->assertSame(2, $dibuat);
        $this->assertSame(0, Rapor::query()->where('murid_id', $calon->id)->count());
        $this->assertSame(0, Rapor::query()->where('murid_id', $pergi->id)->count());
    }

    public function test_murid_yang_pindah_kelas_mengikuti_kelas_pada_tanggal_akhir_hitung(): void
    {
        $kelasB = $this->buatKelas($this->tahun, 'A2');
        $waliB = $this->buatGuru('Bu B');
        $this->buatPenugasan($kelasB, $waliB, JenisPenugasan::WaliKelas, '2027-07-12');

        $draf = $this->drafAisyah();
        $this->assertSame($this->kelas->id, $draf->kelas_id);

        PenempatanKelas::query()->where('murid_id', $this->aisyah->id)->where('kelas_id', $this->kelas->id)->update(['tanggal_selesai' => '2027-09-30']);
        $this->tempatkan($this->aisyah, $kelasB, '2027-10-01');

        $this->assertSame(0, app(BuatDrafRapor::class)->handle(
            $waliB, $kelasB, $this->ganjil,
        ));

        $this->assertSame($kelasB->id, $draf->fresh()->kelas_id);
        $this->assertSame(1, Rapor::query()->where('murid_id', $this->aisyah->id)->count());
    }

    public function test_draf_hanya_dibuat_oleh_pengampu_kelas(): void
    {
        $this->expectException(AuthorizationException::class);

        app(BuatDrafRapor::class)->handle($this->buatGuru('Bu Lain'), $this->kelas, $this->ganjil);
    }

    public function test_draf_membawa_refleksi_bawaan_dari_pengaturan(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        app(SimpanPengaturan::class)->handle($admin, ['refleksi_guru_bawaan' => 'Alhamdulillah, ananda tumbuh baik.']);

        $this->assertSame('Alhamdulillah, ananda tumbuh baik.', $this->drafAisyah()->refleksi_guru);
    }

    // --- SimpanIsiRapor ---

    public function test_wali_dan_pendamping_dapat_mengisi_draf(): void
    {
        $rapor = $this->drafAisyah();
        $butir = ButirCapaian::query()->where('aktif', true)->firstOrFail();

        $this->simpanIsi($rapor, ['capaian' => [$butir->id => 'bsh']], $this->wali);
        $this->simpanIsi($rapor, ['refleksi_guru' => 'Baik sekali.'], $this->pendamping);

        $this->assertSame('bsh', RaporCapaian::query()->where('rapor_id', $rapor->id)->firstOrFail()->tingkat->value);
        $this->assertSame('Baik sekali.', $rapor->fresh()->refleksi_guru);
    }

    public function test_penyimpanan_sebagian_tidak_mengubah_kunci_yang_tidak_dikirim(): void
    {
        $rapor = $this->drafAisyah();
        $this->simpanIsi($rapor, ['capaian_kokurikuler' => 'Aktif menanam.', 'refleksi_guru' => 'Baik.']);
        $this->simpanIsi($rapor, ['refleksi_guru' => 'Sangat baik.']);

        $this->assertSame('Aktif menanam.', $rapor->fresh()->capaian_kokurikuler);
        $this->assertSame('Sangat baik.', $rapor->fresh()->refleksi_guru);
    }

    public function test_nilai_kosong_menghapus_penilaian_butir(): void
    {
        $rapor = $this->drafAisyah();
        $butir = ButirCapaian::query()->where('aktif', true)->firstOrFail();
        $this->simpanIsi($rapor, ['capaian' => [$butir->id => 'mb']]);
        $this->simpanIsi($rapor, ['capaian' => [$butir->id => null]]);

        $this->assertSame(0, RaporCapaian::query()->where('rapor_id', $rapor->id)->count());
    }

    public function test_guru_kelas_lain_operator_kepala_ra_dan_wali_ditolak(): void
    {
        $rapor = $this->drafAisyah();
        $penolak = [
            $this->buatGuru('Bu Lain'),
            Akun::factory()->berperan(PeranBawaan::Operator)->create(),
            Akun::factory()->berperan(PeranBawaan::KepalaRa)->create(),
            Akun::factory()->berperan(PeranBawaan::Wali)->create(),
        ];

        foreach ($penolak as $akun) {
            try {
                $this->simpanIsi($rapor, ['refleksi_guru' => 'Coba'], $akun);
                $this->fail('Seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->assertNotSame('Coba', $rapor->fresh()->refleksi_guru);
            }
        }
    }

    public function test_guru_yang_penugasannya_selesai_tidak_dapat_mengisi(): void
    {
        $rapor = $this->drafAisyah();
        PenugasanGuru::query()->where('akun_id', $this->wali->id)->update(['tanggal_selesai' => '2027-08-01']);

        $this->expectException(AuthorizationException::class);
        $this->simpanIsi($rapor, ['refleksi_guru' => 'Terlambat']);
    }

    #[DataProvider('statusTerkunci')]
    public function test_rapor_diajukan_atau_terbit_tidak_dapat_diubah(StatusRapor $status): void
    {
        $rapor = $this->drafAisyah();
        $rapor->update(['status' => $status]);

        $this->expectException(ValidationException::class);
        $this->simpanIsi($rapor, ['refleksi_guru' => 'Ubah']);
    }

    /**
     * @return array<string, array{StatusRapor}>
     */
    public static function statusTerkunci(): array
    {
        return ['diajukan' => [StatusRapor::Diajukan], 'terbit' => [StatusRapor::Terbit]];
    }

    public function test_rapor_dikembalikan_dapat_diubah(): void
    {
        $rapor = $this->drafAisyah();
        $rapor->update(['status' => StatusRapor::Dikembalikan]);

        $this->simpanIsi($rapor, ['refleksi_guru' => 'Sudah diperbaiki.']);

        $this->assertSame('Sudah diperbaiki.', $rapor->fresh()->refleksi_guru);
    }

    public function test_tahun_selesai_terkunci(): void
    {
        $rapor = $this->drafAisyah();
        $this->tahun->update(['status' => StatusTahunAjaran::Selesai]);

        $this->expectException(ValidationException::class);
        $this->simpanIsi($rapor, ['refleksi_guru' => 'Ubah']);
    }

    public function test_butir_nonaktif_atau_tahun_lain_dan_tingkat_tidak_sah_ditolak(): void
    {
        $rapor = $this->drafAisyah();
        $butir = ButirCapaian::query()->where('aktif', true)->firstOrFail();
        $nonaktif = ButirCapaian::query()->where('aktif', true)->where('id', '!=', $butir->id)->firstOrFail();
        $nonaktif->update(['aktif' => false]);

        $tahunLain = $this->buatTahun(2030);
        app(SiapkanTemplateRapor::class)->handle($tahunLain);
        $butirLain = ButirCapaian::query()->whereHas('bagian', fn ($b) => $b->where('tahun_ajaran_id', $tahunLain->id))->firstOrFail();

        foreach ([[$nonaktif->id => 'bsh'], [$butirLain->id => 'bsh'], [$butir->id => 'sempurna']] as $capaian) {
            try {
                $this->simpanIsi($rapor, ['capaian' => $capaian]);
                $this->fail('Seharusnya ditolak.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('capaian', $e->errors());
            }
        }

        $this->assertSame(0, RaporCapaian::query()->count());
    }

    public function test_panca_cinta_dan_lampiran_diperiksa_terhadap_template_dan_galeri(): void
    {
        $rapor = $this->drafAisyah();
        $aspek = $this->idDaftar(JenisDaftarRapor::AspekPancaCinta)[0];
        $predikat = $this->idDaftar(JenisDaftarRapor::PredikatPancaCinta)[0];
        $dimensi = $this->idDaftar(JenisDaftarRapor::DimensiProfil)[0];
        $fotoSendiri = $this->foto();
        $kelasLain = $this->buatKelas($this->tahun, 'B1');
        $waliLain = $this->buatGuru('Bu B1');
        $this->buatPenugasan($kelasLain, $waliLain, JenisPenugasan::WaliKelas, '2027-07-12');
        $fotoLain = $this->foto($kelasLain, $waliLain);

        $this->simpanIsi($rapor, [
            'panca_cinta' => [$aspek => ['predikat_id' => $predikat, 'deskripsi' => 'Rajin berdoa.']],
            'lampiran' => [$dimensi => ['capaian' => 'Mampu bekerja sama.', 'foto_kegiatan_id' => $fotoSendiri->id]],
        ]);

        $this->assertSame('Rajin berdoa.', $rapor->pancaCinta()->firstOrFail()->deskripsi);
        $this->assertSame($fotoSendiri->id, $rapor->lampiran()->firstOrFail()->foto_kegiatan_id);

        $this->expectException(ValidationException::class);
        $this->simpanIsi($rapor, ['lampiran' => [$dimensi => ['capaian' => 'x', 'foto_kegiatan_id' => $fotoLain->id]]]);
    }

    public function test_predikat_dari_jenis_lain_ditolak(): void
    {
        $rapor = $this->drafAisyah();
        $aspek = $this->idDaftar(JenisDaftarRapor::AspekPancaCinta)[0];
        $dimensi = $this->idDaftar(JenisDaftarRapor::DimensiProfil)[0];

        $this->expectException(ValidationException::class);
        $this->simpanIsi($rapor, ['panca_cinta' => [$aspek => ['predikat_id' => $dimensi, 'deskripsi' => 'x']]]);
    }

    public function test_teks_terlalu_panjang_ditolak(): void
    {
        $rapor = $this->drafAisyah();

        $this->expectException(ValidationException::class);
        $this->simpanIsi($rapor, ['refleksi_guru' => str_repeat('a', 5001)]);
    }

    // --- KelengkapanRapor ---

    public function test_draf_kosong_mencantumkan_semua_kekurangan_dan_foto_tidak_wajib(): void
    {
        $rapor = $this->drafAisyah();
        $rapor->update(['refleksi_guru' => null]);

        $kurang = implode("\n", KelengkapanRapor::kekurangan($rapor->fresh()));

        $this->assertStringContainsString('Bagian A: 6 butir belum dinilai', $kurang);
        $this->assertStringContainsString('Bagian B: 7 butir', $kurang);
        $this->assertStringContainsString('Bagian C: 7 butir', $kurang);
        $this->assertStringContainsString('Capaian kokurikuler anak', $kurang);
        $this->assertStringContainsString('Panca Cinta', $kurang);
        $this->assertStringContainsString('Refleksi guru', $kurang);
        $this->assertStringContainsString('Lampiran', $kurang);
        $this->assertStringNotContainsString('foto', mb_strtolower($kurang));
    }

    public function test_rapor_yang_terisi_lengkap_tidak_punya_kekurangan(): void
    {
        $rapor = $this->drafAisyah();
        $capaian = ButirCapaian::query()->where('aktif', true)->pluck('id')->mapWithKeys(fn ($id): array => [$id => 'bsb'])->all();
        $predikat = $this->idDaftar(JenisDaftarRapor::PredikatPancaCinta)[0];
        $panca = collect($this->idDaftar(JenisDaftarRapor::AspekPancaCinta))->mapWithKeys(fn (int $id): array => [$id => ['predikat_id' => $predikat, 'deskripsi' => 'Baik.']])->all();
        $lampiran = collect($this->idDaftar(JenisDaftarRapor::DimensiProfil))->mapWithKeys(fn (int $id): array => [$id => ['capaian' => 'Baik.']])->all();

        $this->simpanIsi($rapor, ['capaian' => $capaian, 'capaian_kokurikuler' => 'Aktif.', 'refleksi_guru' => 'Baik.', 'panca_cinta' => $panca, 'lampiran' => $lampiran]);

        // Isian guru lengkap; yang tersisa hanya kehadiran dan pengukuran (syarat spec 7.4, dites di PengajuanRaporTest).
        $segar = $rapor->fresh();
        $this->assertSame(['Absensi: 28 hari Belum diisi sampai 18/08/2027.', 'Pengukuran tumbuh kembang semester ini belum dicatat.'], KelengkapanRapor::kekurangan($segar));
        $kemajuan = KelengkapanRapor::kemajuan($segar);
        $this->assertSame($kemajuan['total'] - 2, $kemajuan['terisi']);
        $this->assertSame(20 + 5 + 8 + 4, $kemajuan['total']);
    }

    public function test_butir_nonaktif_tidak_dihitung_kekurangan(): void
    {
        $rapor = $this->drafAisyah();
        ButirCapaian::query()->whereHas('bagian', fn ($b) => $b->where('kode', 'A'))->update(['aktif' => false]);

        $this->assertStringNotContainsString('Bagian A', implode("\n", KelengkapanRapor::kekurangan($rapor->fresh())));
    }

    // --- Foto kegiatan ---

    public function test_unggah_foto_dikecilkan_privat_dan_tercatat(): void
    {
        $foto = $this->foto();

        Storage::disk('local')->assertExists($foto->berkas);
        $this->assertSame('Menanam', $foto->keterangan);
        $this->assertSame($this->wali->id, $foto->diunggah_oleh_id);
        $ukuran = getimagesizefromstring(Storage::disk('local')->get($foto->berkas));
        $this->assertIsArray($ukuran);
        $this->assertSame(1280, $ukuran[0]);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::FotoKegiatanUnggah->value)->count());
    }

    public function test_berkas_selain_gambar_ditolak(): void
    {
        $this->expectException(ValidationException::class);

        app(UnggahFotoKegiatan::class)->handle($this->wali, $this->kelas, $this->ganjil, UploadedFile::fake()->createWithContent('a.jpg', $this->pdf()));
    }

    public function test_unggah_hanya_oleh_pengampu_kelas(): void
    {
        $this->expectException(AuthorizationException::class);

        $this->foto(oleh: $this->buatGuru('Bu Lain'));
    }

    public function test_foto_diakses_lewat_rute_berkas_hanya_oleh_yang_berhak(): void
    {
        $foto = $this->foto();
        $alamat = route('berkas', ['jenis' => 'foto-kegiatan', 'id' => $foto->id]);

        $this->actingAs($this->wali)->get($alamat)->assertOk();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create())->get($alamat)->assertOk();
        $this->actingAs($this->buatGuru('Bu Lain'))->get($alamat)->assertForbidden();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create())->get($alamat)->assertForbidden();
    }

    public function test_foto_yang_dipakai_rapor_terbit_tidak_dapat_dihapus(): void
    {
        $rapor = $this->drafAisyah();
        $dimensi = $this->idDaftar(JenisDaftarRapor::DimensiProfil)[0];
        $foto = $this->foto();
        $this->simpanIsi($rapor, ['lampiran' => [$dimensi => ['capaian' => 'Baik.', 'foto_kegiatan_id' => $foto->id]]]);
        $rapor->update(['status' => StatusRapor::Terbit]);

        try {
            app(HapusFotoKegiatan::class)->handle($this->wali, $foto);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
            Storage::disk('local')->assertExists($foto->berkas);
            $this->assertTrue(FotoKegiatan::query()->whereKey($foto->id)->exists());
        }
    }

    public function test_foto_draf_dihapus_dan_pilihan_di_draf_menjadi_kosong(): void
    {
        $rapor = $this->drafAisyah();
        $dimensi = $this->idDaftar(JenisDaftarRapor::DimensiProfil)[0];
        $foto = $this->foto();
        $berkas = $foto->berkas;
        $this->simpanIsi($rapor, ['lampiran' => [$dimensi => ['capaian' => 'Baik.', 'foto_kegiatan_id' => $foto->id]]]);

        app(HapusFotoKegiatan::class)->handle($this->wali, $foto);

        Storage::disk('local')->assertMissing($berkas);
        $this->assertNull($rapor->lampiran()->firstOrFail()->foto_kegiatan_id);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::FotoKegiatanHapus->value)->count());
    }

    // --- Kokurikuler ---

    public function test_kokurikuler_disimpan_diubah_dan_dicatat(): void
    {
        app(SimpanKokurikulerKelas::class)->handle($this->wali, $this->kelas, $this->ganjil, 'Menanam sayur.');
        app(SimpanKokurikulerKelas::class)->handle($this->pendamping, $this->kelas, $this->ganjil, 'Menanam bunga.');

        $this->assertSame(1, KokurikulerKelas::query()->count());
        $this->assertSame('Menanam bunga.', KokurikulerKelas::query()->firstOrFail()->uraian);
        $this->assertSame(2, LogAktivitas::query()->where('aksi', AksiLog::KokurikulerSimpan->value)->count());
    }

    public function test_kokurikuler_kosong_dan_kelas_lain_ditolak(): void
    {
        try {
            app(SimpanKokurikulerKelas::class)->handle($this->wali, $this->kelas, $this->ganjil, '   ');
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('uraian', $e->errors());
        }

        $this->expectException(AuthorizationException::class);
        app(SimpanKokurikulerKelas::class)->handle($this->buatGuru('Bu Lain'), $this->kelas, $this->ganjil, 'Coba');
    }

    public function test_kokurikuler_disalin_dari_kelas_yang_boleh_dibaca(): void
    {
        $sumber = app(SimpanKokurikulerKelas::class)->handle($this->wali, $this->kelas, $this->ganjil, 'Menanam sayur.');
        $genap = $this->semester($this->tahun, 'genap');

        $hasil = app(SalinKokurikulerKelas::class)->handle($this->wali, $sumber, $this->kelas, $genap);

        $this->assertSame('Menanam sayur.', $hasil->uraian);
        $this->assertSame($genap->id, $hasil->semester_id);

        $lain = $this->buatGuru('Bu Lain');
        $kelasLain = $this->buatKelas($this->tahun, 'B1');
        $this->buatPenugasan($kelasLain, $lain, JenisPenugasan::WaliKelas, '2027-07-12');

        $this->expectException(AuthorizationException::class);
        app(SalinKokurikulerKelas::class)->handle($lain, $sumber, $kelasLain, $this->ganjil);
    }

    public function test_semester_dari_tahun_lain_ditolak(): void
    {
        $tahunLain = $this->buatTahun(2030);

        $this->expectException(ValidationException::class);
        app(SimpanKokurikulerKelas::class)->handle($this->wali, $this->kelas, $this->semester($tahunLain, 'ganjil'), 'Uraian');
    }

    // --- Jadwal rapor ---

    public function test_jadwal_hanya_untuk_pemegang_izin_dan_dicatat(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        app(SimpanJadwalRapor::class)->handle($operator, $this->ganjil, ['tanggal_akhir_hitung' => '2027-12-10', 'tanggal_pembagian_rapor' => '2027-12-20']);

        $segar = $this->ganjil->fresh();
        $this->assertNotNull($segar);
        $this->assertSame('2027-12-10', $segar->tanggal_akhir_hitung?->toDateString());
        $this->assertSame('2027-12-20', $segar->tanggal_pembagian_rapor?->toDateString());
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::JadwalRaporSimpan->value)->count());

        $this->expectException(AuthorizationException::class);
        app(SimpanJadwalRapor::class)->handle($this->wali, $this->ganjil, ['tanggal_akhir_hitung' => '2027-12-10']);
    }

    public function test_tanggal_akhir_hitung_di_luar_semester_ditolak_dan_kosong_berarti_akhir_semester(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        try {
            app(SimpanJadwalRapor::class)->handle($admin, $this->ganjil, ['tanggal_akhir_hitung' => '2028-01-05']);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tanggal_akhir_hitung', $e->errors());
        }

        app(SimpanJadwalRapor::class)->handle($admin, $this->ganjil, ['tanggal_akhir_hitung' => null, 'tanggal_pembagian_rapor' => null]);

        $this->assertSame('2027-12-18', AturanRapor::akhirHitung($this->ganjil->fresh() ?? $this->ganjil)->toDateString());
    }

    /**
     * Tanggal pembagian rapor tidak boleh sebelum semester mulai dan paling lambat 60 hari setelah semester selesai.
     */
    public function test_tanggal_pembagian_rapor_dibatasi_di_sekitar_semester(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $paling = $this->ganjil->tanggal_selesai->copy()->addDays(SimpanJadwalRapor::BATAS_HARI_PEMBAGIAN);

        foreach (['2025-01-01', $this->ganjil->tanggal_mulai->copy()->subDay()->toDateString(), $paling->copy()->addDay()->toDateString()] as $tanggal) {
            try {
                app(SimpanJadwalRapor::class)->handle($admin, $this->ganjil, ['tanggal_pembagian_rapor' => $tanggal]);
                $this->fail("Tanggal {$tanggal} seharusnya ditolak.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('tanggal_pembagian_rapor', $e->errors());
            }
        }

        $this->assertNull($this->ganjil->fresh()?->tanggal_pembagian_rapor);

        foreach ([$this->ganjil->tanggal_mulai->toDateString(), $paling->toDateString()] as $tanggal) {
            app(SimpanJadwalRapor::class)->handle($admin, $this->ganjil, ['tanggal_pembagian_rapor' => $tanggal]);
            $this->assertSame($tanggal, $this->ganjil->fresh()?->tanggal_pembagian_rapor?->toDateString());
        }
    }

    public function test_jadwal_tahun_selesai_terkunci(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->tahun->update(['status' => StatusTahunAjaran::Selesai]);

        $this->expectException(ValidationException::class);
        app(SimpanJadwalRapor::class)->handle($admin, $this->ganjil, ['tanggal_akhir_hitung' => '2027-12-10']);
    }

    public function test_tanggal_akhir_hitung_menentukan_kelas_murid(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $baru = $this->buatMurid(['nama_lengkap' => 'Cahya']);
        $this->tempatkan($baru, $this->kelas, '2027-11-01');

        app(SimpanJadwalRapor::class)->handle($admin, $this->ganjil, ['tanggal_akhir_hitung' => '2027-10-15']);
        $this->assertSame(2, BuatDrafRapor::muridKelas($this->kelas, $this->ganjil->fresh() ?? $this->ganjil)->count());

        app(SimpanJadwalRapor::class)->handle($admin, $this->ganjil, ['tanggal_akhir_hitung' => '2027-12-01']);
        $this->assertSame(3, BuatDrafRapor::muridKelas($this->kelas, $this->ganjil->fresh() ?? $this->ganjil)->count());
    }

    // --- Hapus butir capaian ---

    public function test_butir_yang_belum_dinilai_dapat_dihapus_dan_yang_sudah_dinilai_tidak(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $rapor = $this->drafAisyah();
        $dinilai = ButirCapaian::query()->where('aktif', true)->firstOrFail();
        $kosong = ButirCapaian::query()->where('aktif', true)->where('id', '!=', $dinilai->id)->firstOrFail();
        $this->simpanIsi($rapor, ['capaian' => [$dinilai->id => 'bsh']]);

        app(HapusButirCapaian::class)->handle($admin, $kosong);
        $this->assertFalse(ButirCapaian::query()->whereKey($kosong->id)->exists());
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::ButirCapaianHapus->value)->count());

        $this->expectException(ValidationException::class);
        app(HapusButirCapaian::class)->handle($admin, $dinilai);
    }

    public function test_halaman_template_menghapus_butir_yang_belum_dinilai(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->actingAs($admin);
        $butir = ButirCapaian::query()->where('aktif', true)->firstOrFail();

        Livewire::test(ManageButirCapaian::class)
            ->callTableAction('hapus', $butir);

        $this->assertFalse(ButirCapaian::query()->whereKey($butir->id)->exists());
    }

    public function test_hapus_butir_butuh_izin_atur_rapor(): void
    {
        $butir = ButirCapaian::query()->firstOrFail();

        $this->expectException(AuthorizationException::class);
        app(HapusButirCapaian::class)->handle($this->wali, $butir);
    }

    // --- Halaman ---

    public function test_halaman_pengisian_membuat_draf_dan_menampilkan_murid(): void
    {
        $this->actingAs($this->wali);

        Livewire::withQueryParams(['kelas' => $this->kelas->id])
            ->test(PengisianRapor::class)
            ->assertSee('Aisyah')
            ->assertSee('Bima')
            ->assertSee('Draf');

        $this->assertSame(2, Rapor::query()->count());
    }

    public function test_pemegang_lihat_tidak_membuat_draf_dan_hanya_membaca(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());

        Livewire::withQueryParams(['kelas' => $this->kelas->id])
            ->test(PengisianRapor::class)
            ->assertSee('hanya dapat dilihat');

        $this->assertSame(0, Rapor::query()->count());
    }

    public function test_isi_rapor_menyimpan_lewat_halaman(): void
    {
        $rapor = $this->drafAisyah();
        $this->actingAs($this->wali);

        Livewire::test(IsiRapor::class, ['rapor' => $rapor])
            ->fillForm(['capaian_kokurikuler' => 'Aktif menanam.', 'refleksi_guru' => 'Baik sekali.'])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->assertSame('Aktif menanam.', $rapor->fresh()?->capaian_kokurikuler);
    }

    public function test_isi_rapor_ditolak_untuk_guru_kelas_lain_dan_wali(): void
    {
        $rapor = $this->drafAisyah();

        $this->actingAs($this->buatGuru('Bu Lain'));
        Livewire::test(IsiRapor::class, ['rapor' => $rapor])->assertForbidden();

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create());
        Livewire::test(IsiRapor::class, ['rapor' => $rapor])->assertForbidden();
    }

    public function test_isi_rapor_hanya_dibaca_oleh_operator(): void
    {
        $rapor = $this->drafAisyah();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());

        $komponen = Livewire::test(IsiRapor::class, ['rapor' => $rapor]);

        $this->assertInstanceOf(IsiRapor::class, $komponen->instance());
        $this->assertFalse($komponen->instance()->dapatDiubah());
    }

    public function test_halaman_kokurikuler_menyimpan_uraian(): void
    {
        $this->actingAs($this->wali);

        Livewire::withQueryParams(['kelas' => $this->kelas->id, 'semester' => $this->ganjil->id])
            ->test(HalamanKokurikuler::class)
            ->fillForm(['uraian' => 'Menanam sayur bersama.'])
            ->call('simpan');

        $this->assertSame('Menanam sayur bersama.', KokurikulerKelas::query()->firstOrFail()->uraian);
    }

    public function test_halaman_foto_menampilkan_dan_menghapus_foto(): void
    {
        $foto = $this->foto();
        $this->actingAs($this->wali);

        Livewire::withQueryParams(['kelas' => $this->kelas->id, 'semester' => $this->ganjil->id])
            ->test(HalamanFoto::class)
            ->assertSee('Menanam')
            ->call('hapus', $foto->id);

        $this->assertFalse(FotoKegiatan::query()->whereKey($foto->id)->exists());
    }

    /** Satu foto yang dipakai di dua dimensi pada rapor yang sama dihitung sebagai satu rapor, bukan dua. */
    public function test_galeri_menghitung_rapor_yang_memakai_foto_tanpa_menghitung_ganda(): void
    {
        $rapor = $this->drafAisyah();
        $foto = $this->foto();
        $dimensi = $this->idDaftar(JenisDaftarRapor::DimensiProfil);

        $this->simpanIsi($rapor, ['lampiran' => [
            $dimensi[0] => ['capaian' => 'Satu.', 'foto_kegiatan_id' => $foto->id],
            $dimensi[1] => ['capaian' => 'Dua.', 'foto_kegiatan_id' => $foto->id],
        ]]);

        $this->assertSame(2, $foto->dipakai()->count());
        $this->actingAs($this->wali);

        $halaman = Livewire::withQueryParams(['kelas' => $this->kelas->id, 'semester' => $this->ganjil->id])
            ->test(HalamanFoto::class)
            ->instance();
        $this->assertInstanceOf(HalamanFoto::class, $halaman);
        $galeri = $halaman->galeri();

        $this->assertSame(1, $galeri['foto'][0]['dipakai']);
    }

    public function test_halaman_foto_menolak_hapus_oleh_guru_lain(): void
    {
        $foto = $this->foto();
        $this->actingAs($this->buatGuru('Bu Lain'));

        Livewire::test(HalamanFoto::class)->call('hapus', $foto->id);

        $this->assertTrue(FotoKegiatan::query()->whereKey($foto->id)->exists());
    }

    public function test_halaman_jadwal_menyimpan_untuk_operator(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());

        Livewire::test(JadwalRapor::class)
            ->fillForm(['tahun_ajaran_id' => $this->tahun->id, 'semester_id' => $this->ganjil->id, 'tanggal_akhir_hitung' => '2027-12-10', 'tanggal_pembagian_rapor' => '2027-12-20'])
            ->call('simpan');

        $this->assertSame('2027-12-10', $this->ganjil->fresh()?->tanggal_akhir_hitung?->toDateString());
    }

    public function test_beranda_guru_menampilkan_jumlah_draf_rapor_kelasnya(): void
    {
        $this->drafAisyah();
        $this->actingAs($this->wali);

        $bagian = app(BerandaGuru::class)->bagian($this->wali);

        $this->assertNotNull($bagian);
        $butir = collect($bagian->butir)->firstWhere('label', 'Draf rapor');
        $this->assertNotNull($butir);
        $this->assertSame(2, $butir->jumlah);
    }

    public function test_halaman_jadwal_tertutup_bagi_guru(): void
    {
        $this->actingAs($this->wali);

        $this->get(JadwalRapor::getUrl())->assertForbidden();
    }
}
