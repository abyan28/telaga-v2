<?php

namespace Tests\Feature\Rapor;

use App\Actions\Kesiswaan\HapusTahunAjaran;
use App\Actions\Kesiswaan\SimpanPenugasanGuru;
use App\Actions\Rapor\AjukanRapor;
use App\Actions\Rapor\BuatDrafRapor;
use App\Actions\Rapor\BukaRevisiRapor;
use App\Actions\Rapor\HapusBagianHafalan;
use App\Actions\Rapor\HapusButirHafalan;
use App\Actions\Rapor\KabariRaporTerbit;
use App\Actions\Rapor\KembalikanRapor;
use App\Actions\Rapor\MintaPdfRaporKelas;
use App\Actions\Rapor\SetujuiRapor;
use App\Actions\Rapor\SiapkanTemplateHafalan;
use App\Actions\Rapor\SimpanBagianHafalan;
use App\Actions\Rapor\SimpanButirHafalan;
use App\Actions\Rapor\SimpanIsiHafalan;
use App\Actions\Rapor\SimpanIsiRapor;
use App\Actions\Rapor\SimpanLatarRapor;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Rapor\IsiRapor;
use App\Filament\Pages\Rapor\PengisianRaporHafalan;
use App\Filament\Pages\Rapor\PersetujuanRapor;
use App\Filament\Pages\Rapor\PersetujuanRaporHafalan;
use App\Filament\Resources\Rapor\ButirHafalan\Pages\ManageButirHafalan;
use App\Jobs\Rapor\BuatPdfRaporKelas;
use App\Livewire\Rapor\RaporWali;
use App\Models\Kesiswaan\PenugasanGuru;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Rapor\BagianHafalan;
use App\Models\Rapor\ButirHafalan;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Notifications\Rapor\RaporDiajukan;
use App\Notifications\Rapor\RaporDikembalikan;
use App\Notifications\Rapor\RaporTerbit;
use App\Support\Rapor\AturanRapor;
use App\Support\Rapor\IsiCetakRapor;
use App\Support\Rapor\KelengkapanRapor;
use App\Support\Rapor\PdfKelas;
use App\Support\Rapor\RaporPdf;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataRaporUji;
use Tests\TestCase;

/**
 * Rapor hafalan (spec 7.8): butir per kelompok, Guru Qiraati, pengisian, alur status, PDF, dan portal wali.
 * Semester Ganjil 2027/2028: akhir hitung 23/07/2027, pembagian 30/07/2027, hari uji 26/07/2027.
 */
class RaporHafalanTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataRaporUji;
    use RefreshDatabase;

    private Akun $qiraati;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanRapor();
        Notification::fake();
        app(SiapkanTemplateHafalan::class)->handle($this->tahun);
        $this->qiraati = $this->pendamping;
        PenugasanGuru::query()->where('akun_id', $this->qiraati->id)->update(['guru_qiraati' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Rapor hafalan versi terbaru seorang murid, dibuat dulu jika belum ada.
     */
    private function hafalan(object $murid): Rapor
    {
        app(BuatDrafRapor::class)->handle($this->qiraati, $this->kelas, $this->ganjil, JenisRapor::Hafalan);

        return Rapor::query()->jenis(JenisRapor::Hafalan)->where('murid_id', $murid->id)->orderByDesc('versi')->firstOrFail();
    }

    /**
     * Butir aktif Kelompok B tahun uji.
     *
     * @return array<int, string>
     */
    private function nilaiLengkap(string $tingkat = 'bsh'): array
    {
        return ButirHafalan::query()->aktif()
            ->whereHas('bagian', fn ($b) => $b->where('tahun_ajaran_id', $this->tahun->id)->where('tingkat_id', $this->kelas->tingkat_id))
            ->pluck('id')->mapWithKeys(fn (int $id): array => [$id => $tingkat])->all();
    }

    /**
     * Mengisi semua isian wajib rapor hafalan.
     */
    private function isiHafalan(object $murid): Rapor
    {
        return app(SimpanIsiHafalan::class)->handle($this->qiraati, $this->hafalan($murid), [
            'nilai' => $this->nilaiLengkap(),
            'qiraati' => 'Jilid 2. Hal 8.',
            'catatan_hafalan' => 'Hafalan ananda sudah baik.',
        ]);
    }

    /**
     * Mengisi, mengajukan, dan menerbitkan rapor hafalan.
     */
    private function terbitkanHafalan(object $murid): Rapor
    {
        $rapor = $this->isiHafalan($murid);
        app(AjukanRapor::class)->handle($this->qiraati, [$rapor]);
        app(SetujuiRapor::class)->handle($this->kepala, [$rapor->fresh() ?? $rapor]);

        return $rapor->fresh() ?? $rapor;
    }

    public function test_butir_bawaan_disiapkan_untuk_setiap_kelompok_dan_disalin_ke_tahun_berikutnya(): void
    {
        $kelompok = Tingkat::query()->count();
        $this->assertSame(4 * $kelompok, BagianHafalan::query()->where('tahun_ajaran_id', $this->tahun->id)->count());
        $this->assertSame(40 * $kelompok, ButirHafalan::query()->count());
        $this->assertFalse(app(SiapkanTemplateHafalan::class)->handle($this->tahun));

        $dinonaktifkan = ButirHafalan::query()->orderBy('id')->firstOrFail();
        $dinonaktifkan->update(['aktif' => false]);
        $depan = $this->buatTahun(2028, StatusTahunAjaran::Disiapkan);
        app(SiapkanTemplateHafalan::class)->handle($depan);

        $this->assertSame(40 * $kelompok - 1, ButirHafalan::query()->whereHas('bagian', fn ($b) => $b->where('tahun_ajaran_id', $depan->id))->count());

        app(HapusTahunAjaran::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), $depan);
        $this->assertSame(0, BagianHafalan::query()->where('tahun_ajaran_id', $depan->id)->count());
    }

    public function test_aturan_penanda_guru_qiraati(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $simpan = app(SimpanPenugasanGuru::class);
        $kelasLain = $this->buatKelas($this->tahun, 'A1', 'A');
        $guruBaru = $this->buatGuru('Bu Baru');
        $isian = fn (array $ganti): array => $ganti + ['kelas_id' => $kelasLain->id, 'akun_id' => $guruBaru->id, 'jenis' => 'guru_pendamping', 'tanggal_mulai' => '2027-07-12'];
        $ditolak = function (array $data, string $kunci) use ($simpan, $operator): void {
            try {
                $simpan->handle($operator, $data);
                $this->fail("Seharusnya ditolak pada {$kunci}.");
            } catch (ValidationException $galat) {
                $this->assertArrayHasKey($kunci, $galat->errors());
            }
        };

        // Satu kelas hanya satu Guru Qiraati.
        $ditolak($isian(['kelas_id' => $this->kelas->id, 'guru_qiraati' => true]), 'guru_qiraati');
        // Guru yang bertugas di kelas lain tidak dapat menjadi Guru Qiraati, juga bila ia calon wali kelas.
        $ditolak($isian(['akun_id' => $this->wali->id, 'guru_qiraati' => true]), 'guru_qiraati');
        $ditolak($isian(['akun_id' => $this->wali->id, 'jenis' => 'wali_kelas', 'guru_qiraati' => true]), 'guru_qiraati');
        // Guru Qiraati tidak dapat diberi tugas di kelas lain.
        $ditolak($isian(['akun_id' => $this->qiraati->id]), 'akun_id');

        // Wali kelas dapat ditandai Guru Qiraati.
        $penugasan = $simpan->handle($operator, $isian(['jenis' => 'wali_kelas', 'guru_qiraati' => true]));
        $this->assertTrue($penugasan->guru_qiraati);
        $this->assertSame($guruBaru->id, $kelasLain->guruQiraatiPada()?->id);
        $this->assertSame($guruBaru->id, $kelasLain->waliKelasPada()?->id);

        // Kelas itu sudah punya Guru Qiraati, jadi guru pendampingnya tidak dapat ditandai lagi.
        $ditolak($isian(['akun_id' => $this->buatGuru('Bu Lain')->id, 'guru_qiraati' => true]), 'guru_qiraati');

        // Tanda yang tidak dikirim tidak berubah, juga saat jenis penugasan diganti.
        $ubah = ['akun_id' => $guruBaru->id, 'jenis' => 'guru_pendamping', 'tanggal_mulai' => '2027-07-12'];
        $this->assertTrue($simpan->handle($operator, $ubah, $penugasan)->guru_qiraati);
        $this->assertTrue($simpan->handle($operator, ['jenis' => 'wali_kelas'] + $ubah, $penugasan)->guru_qiraati);
        $this->assertFalse($simpan->handle($operator, ['guru_qiraati' => false] + $ubah, $penugasan)->guru_qiraati);
    }

    public function test_wali_kelas_yang_juga_guru_qiraati_mengisi_mengajukan_dan_menandatangani_kedua_rapor(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $simpan = app(SimpanPenugasanGuru::class);
        $penugasan = fn (Akun $guru): PenugasanGuru => PenugasanGuru::query()->where('kelas_id', $this->kelas->id)->where('akun_id', $guru->id)->firstOrFail();
        $ubah = fn (Akun $guru, string $jenis, bool $qiraati) => $simpan->handle($operator, ['akun_id' => $guru->id, 'jenis' => $jenis, 'guru_qiraati' => $qiraati, 'tanggal_mulai' => '2027-07-12'], $penugasan($guru));

        // Tanda dipindah dari guru pendamping ke wali kelas lewat Penugasan Guru.
        $ubah($this->pendamping, 'guru_pendamping', false);
        $ubah($this->wali, 'wali_kelas', true);
        $this->qiraati = $this->wali;

        $this->assertTrue(AturanRapor::mengisi($this->wali, $this->kelas, JenisRapor::Hafalan));
        $this->assertTrue(AturanRapor::mengajukan($this->wali, $this->kelas, JenisRapor::Hafalan));
        $this->assertTrue(AturanRapor::mengajukan($this->wali, $this->kelas, JenisRapor::Utama));
        $this->assertFalse(AturanRapor::mengisi($this->pendamping, $this->kelas, JenisRapor::Hafalan));

        // Rapor hafalan: diisi, diajukan, dan ditandatangani wali kelas.
        $hafalan = $this->terbitkanHafalan($this->aisyah);
        $this->assertSame(StatusRapor::Terbit, $hafalan->status);
        $this->assertSame($this->wali->id, $hafalan->diajukan_oleh_id);
        $this->assertSame('Bu Wali, S.Pd', $hafalan->isi_terbit['pengesahan']['guru_qiraati']);

        // Rapor utama tetap diisi dan diajukan wali kelas yang sama.
        $utama = $this->lengkapi($this->aisyah);
        $this->assertSame(1, $this->ajukan($utama));
        app(SetujuiRapor::class)->handle($this->kepala, [$utama->fresh() ?? $utama]);
        $utama = $utama->fresh() ?? $utama;
        $this->assertSame(StatusRapor::Terbit, $utama->status);
        $this->assertSame('Bu Wali, S.Pd', $utama->isi_terbit['pengesahan']['wali_kelas']);

        Livewire::actingAs($this->wali)->test(PengisianRaporHafalan::class)->assertOk()->assertDontSee('Anda bukan Guru Qiraati kelas ini');
        Livewire::actingAs($this->pendamping)->test(PengisianRaporHafalan::class)->assertSee('Anda bukan Guru Qiraati kelas ini');
    }

    public function test_hanya_guru_qiraati_yang_membuat_dan_mengisi_dan_terpisah_dari_rapor_utama(): void
    {
        $this->assertThrows(fn () => app(BuatDrafRapor::class)->handle($this->wali, $this->kelas, $this->ganjil, JenisRapor::Hafalan), AuthorizationException::class);

        $rapor = $this->hafalan($this->aisyah);

        $this->assertSame(2, Rapor::query()->jenis(JenisRapor::Hafalan)->count());
        $this->assertSame(2, Rapor::query()->jenis(JenisRapor::Utama)->count());
        $this->assertNull($rapor->refleksi_guru);
        $this->assertThrows(fn () => app(SimpanIsiHafalan::class)->handle($this->wali, $rapor, ['qiraati' => 'Jilid 1']), AuthorizationException::class);
        $this->assertThrows(fn () => app(SimpanIsiRapor::class)->handle($this->wali, $rapor, ['refleksi_guru' => 'x']), ValidationException::class);
        $this->assertThrows(fn () => app(SimpanIsiHafalan::class)->handle($this->qiraati, $this->rapor($this->aisyah)->jenis === JenisRapor::Utama ? $this->rapor($this->aisyah) : Rapor::query()->jenis(JenisRapor::Utama)->firstOrFail(), ['qiraati' => 'x']), ValidationException::class);

        // Butir kelompok lain tidak berlaku.
        $butirA = ButirHafalan::query()->whereHas('bagian', fn ($b) => $b->whereHas('tingkat', fn ($t) => $t->where('kode', 'A')))->value('id');
        $this->assertThrows(fn () => app(SimpanIsiHafalan::class)->handle($this->qiraati, $rapor, ['nilai' => [$butirA => 'bsh']]), ValidationException::class);
    }

    public function test_pengajuan_memerlukan_semua_butir_qiraati_dan_catatan(): void
    {
        $rapor = $this->hafalan($this->aisyah);

        $this->assertSame(['terisi' => 0, 'total' => 42], KelengkapanRapor::kemajuan($rapor));
        app(SimpanIsiHafalan::class)->handle($this->qiraati, $rapor, ['nilai' => $this->nilaiLengkap(), 'qiraati' => 'Jilid 2. Hal 8.']);
        $this->assertSame(['Catatan guru belum diisi.'], KelengkapanRapor::kekurangan($rapor->fresh()));
        $this->assertThrows(fn () => app(AjukanRapor::class)->handle($this->qiraati, [$rapor->fresh()]), ValidationException::class);

        $lengkap = $this->isiHafalan($this->aisyah);
        $this->assertThrows(fn () => app(AjukanRapor::class)->handle($this->wali, [$lengkap]), AuthorizationException::class);
        $this->assertSame(1, app(AjukanRapor::class)->handle($this->qiraati, [$lengkap]));
        $this->assertSame(StatusRapor::Diajukan, $lengkap->fresh()->status);
        $this->assertSame(StatusRapor::Draf, Rapor::query()->jenis(JenisRapor::Utama)->where('murid_id', $this->aisyah->id)->firstOrFail()->status);
        Notification::assertSentTo($this->kepala, RaporDiajukan::class, fn (RaporDiajukan $n): bool => $n->jenisRapor === JenisRapor::Hafalan
            && str_contains($n->judul(), 'rapor hafalan') && str_contains((string) $n->url(), 'persetujuan-rapor-hafalan'));

        app(KembalikanRapor::class)->handle($this->kepala, $lengkap->fresh(), 'Perbaiki catatan.');
        Notification::assertSentTo($this->qiraati, RaporDikembalikan::class);
        Notification::assertNotSentTo($this->wali, RaporDikembalikan::class);
    }

    public function test_salinan_terbit_tetap_dan_revisi_menyalin_isian(): void
    {
        $terbit = $this->terbitkanHafalan($this->aisyah);

        $this->assertSame(StatusRapor::Terbit, $terbit->status);
        $this->assertSame('hafalan', $terbit->isi_terbit['jenis']);
        $this->assertSame('Jilid 2. Hal 8.', $terbit->isi_terbit['qiraati']);
        $this->assertSame('Bu Pendamping', $terbit->isi_terbit['pengesahan']['guru_qiraati']);
        $this->assertSame('Al Fatihah', $terbit->isi_terbit['bagian'][0]['butir'][0]['teks']);
        $this->assertSame('bsh', $terbit->isi_terbit['bagian'][0]['butir'][0]['tingkat']);

        ButirHafalan::query()->update(['teks' => 'Diganti']);
        $this->assertSame('Al Fatihah', $terbit->fresh()->isi_terbit['bagian'][0]['butir'][0]['teks']);

        $baru = app(BukaRevisiRapor::class)->handle($this->kepala, $terbit, 'Salah jilid.');
        $this->assertSame(JenisRapor::Hafalan, $baru->jenis);
        $this->assertSame(2, $baru->versi);
        $this->assertSame('Jilid 2. Hal 8.', $baru->qiraati);
        $this->assertSame(40, $baru->nilaiHafalan()->count());
        $this->assertSame(1, Rapor::query()->jenis(JenisRapor::Utama)->where('murid_id', $this->aisyah->id)->versiTerbaru()->firstOrFail()->versi);
    }

    public function test_wali_melihat_rapor_hafalan_terbit_sendiri_dan_dikabari(): void
    {
        $ibu = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->aisyah->wali()->attach($ibu);
        $terbit = $this->terbitkanHafalan($this->aisyah);

        $this->actingAs($ibu)->get(route('portal.rapor.pdf', ['rapor' => $terbit->id]))->assertNotFound();

        Carbon::setTestNow('2027-07-30 06:00:00');
        $this->assertSame(1, app(KabariRaporTerbit::class)->handle());
        Notification::assertSentTo($ibu, RaporTerbit::class, fn (RaporTerbit $n): bool => str_starts_with($n->judul(), 'Rapor Hafalan Aisyah'));

        // Rapor utama belum Terbit, rapor hafalan tetap tampil sendiri.
        Livewire::actingAs($ibu)->test(RaporWali::class)->assertSee('Rapor Hafalan Semester Ganjil 2027/2028')->assertDontSee('Belum ada rapor');
        $this->actingAs($ibu)->get(route('portal.rapor.pdf', ['rapor' => $terbit->id, 'unduh' => 1]))
            ->assertOk()->assertHeader('content-type', 'application/pdf')
            ->assertDownload('rapor-hafalan-aisyah-putri-ganjil.pdf');
    }

    public function test_pdf_hafalan_dengan_logo_qiroati_dan_tanda_pratinjau(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        app(SimpanLatarRapor::class)->handle($operator, 'qiroati', UploadedFile::fake()->image('logo.png', 900, 900));
        $rapor = $this->isiHafalan($this->aisyah);

        $isi = app(IsiCetakRapor::class)->untuk($rapor);

        $this->assertSame('hafalan', $isi['jenis']);
        $this->assertSame(IsiCetakRapor::TANDA_PRATINJAU, $isi['tanda']);
        $this->assertStringStartsWith('data:image/png;base64,', (string) $isi['sekolah']['logo_qiroati']);
        $this->assertStringStartsWith('%PDF', (string) RaporPdf::buat($isi)->output());
        $this->actingAs($this->qiraati)->get(route('rapor.unduh', $rapor))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_pdf_kelas_hafalan_terpisah_dari_rapor_utama(): void
    {
        $this->hafalan($this->aisyah);
        Queue::fake();
        app(MintaPdfRaporKelas::class)->handle($this->qiraati, $this->kelas, $this->ganjil, JenisRapor::Hafalan);

        $keadaan = app(PdfKelas::class);
        $this->assertNotNull($keadaan->keadaan($this->kelas->id, $this->ganjil->id, JenisRapor::Hafalan));
        $this->assertNull($keadaan->keadaan($this->kelas->id, $this->ganjil->id));

        $job = Queue::pushed(BuatPdfRaporKelas::class)->first();
        $job->handle(app(IsiCetakRapor::class), $keadaan);

        $this->assertSame(2, $keadaan->keadaan($this->kelas->id, $this->ganjil->id, JenisRapor::Hafalan)['jumlah']);
        $this->actingAs($this->qiraati)->get(route('rapor-kelas.unduh', ['kelas' => $this->kelas->id, 'semester' => $this->ganjil->id, 'jenis' => 'hafalan']))->assertOk();
        $this->actingAs($this->qiraati)->get(route('rapor-kelas.unduh', ['kelas' => $this->kelas->id, 'semester' => $this->ganjil->id]))->assertNotFound();
    }

    public function test_halaman_pengisian_isian_dan_persetujuan_hafalan(): void
    {
        Livewire::actingAs($this->qiraati)->test(PengisianRaporHafalan::class)->assertOk()->assertSee('Aisyah Putri')->assertDontSee('Uraian Kokurikuler Kelas');
        Livewire::actingAs($this->wali)->test(PengisianRaporHafalan::class)->assertSee('Anda bukan Guru Qiraati kelas ini');

        $rapor = $this->hafalan($this->aisyah);
        Livewire::actingAs($this->qiraati)->test(IsiRapor::class, ['rapor' => $rapor])
            ->assertSee('Surat Pendek')
            ->fillForm(['nilai' => $this->nilaiLengkap('bsb'), 'qiraati' => 'Jilid 3. Hal 1.', 'catatan_hafalan' => 'Lancar.'])
            ->call('simpan')
            ->assertHasNoFormErrors()
            ->callAction('ajukan');

        $this->assertSame(StatusRapor::Diajukan, $rapor->fresh()->status);
        $utama = Rapor::query()->jenis(JenisRapor::Utama)->get();
        Livewire::actingAs($this->kepala)->test(PersetujuanRaporHafalan::class)->loadTable()->assertCanSeeTableRecords([$rapor])->assertCanNotSeeTableRecords($utama);
        Livewire::actingAs($this->kepala)->test(PersetujuanRapor::class)->loadTable()->assertCanNotSeeTableRecords([$rapor]);
    }

    public function test_pengelolaan_butir_hafalan(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $tingkatB = $this->kelas->tingkat_id;
        $data = ['tahun_ajaran_id' => $this->tahun->id, 'tingkat_id' => $tingkatB, 'nama' => 'Asmaul Husna'];

        $this->assertThrows(fn () => app(SimpanBagianHafalan::class)->handle($this->qiraati, $data), AuthorizationException::class);
        $bagian = app(SimpanBagianHafalan::class)->handle($operator, $data);
        $this->assertSame('E', $bagian->kode);
        $butir = app(SimpanButirHafalan::class)->handle($operator, ['bagian_hafalan_id' => $bagian->id, 'teks' => 'Ar Rahman']);
        $this->assertThrows(fn () => app(HapusBagianHafalan::class)->handle($operator, $bagian), ValidationException::class);
        app(HapusButirHafalan::class)->handle($operator, $butir);
        app(HapusBagianHafalan::class)->handle($operator, $bagian);
        $this->assertNull(BagianHafalan::query()->find($bagian->id));

        $this->isiHafalan($this->aisyah);
        $dinilai = ButirHafalan::query()->findOrFail(array_key_first($this->nilaiLengkap()));
        $this->assertThrows(fn () => app(HapusButirHafalan::class)->handle($operator, $dinilai), ValidationException::class);

        Livewire::actingAs($operator)->test(ManageButirHafalan::class)->assertOk()->loadTable()->searchTable($dinilai->teks)->assertCanSeeTableRecords([$dinilai]);
    }
}
