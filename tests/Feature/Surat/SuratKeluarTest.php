<?php

namespace Tests\Feature\Surat;

use App\Actions\Surat\BatalkanSurat;
use App\Actions\Surat\BuatDrafSurat;
use App\Actions\Surat\GantiBerkasDraf;
use App\Actions\Surat\HapusDrafSurat;
use App\Actions\Surat\HapusJenisSurat;
use App\Actions\Surat\SimpanGambarSurat;
use App\Actions\Surat\SimpanJenisSurat;
use App\Actions\Surat\SimpanPindaianSurat;
use App\Actions\Surat\TerbitkanSurat;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Enums\Surat\StatusSurat;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Filament\Resources\Kesiswaan\Murid\RelationManagers\SuratRelationManager;
use App\Filament\Resources\Surat\Surat\Pages\BuatSurat;
use App\Filament\Resources\Surat\Surat\Pages\DaftarSurat;
use App\Filament\Resources\Surat\Surat\Pages\LihatSurat;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Pegawai;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Models\Surat\JenisSurat;
use App\Models\Surat\Surat;
use App\Support\Beranda\BerandaOperator;
use App\Support\Pengaturan;
use App\Support\Surat\BerkasWord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\BerkasWordUji;
use Tests\TestCase;

/**
 * Surat keluar dari berkas Word: Draf, penomoran, berkas terbit, pembatalan, unduhan, dan izin (alur 11, Task 14.31).
 */
class SuratKeluarTest extends TestCase
{
    use BerkasWordUji;
    use RefreshDatabase;

    private Akun $operator;

    private Akun $kepala;

    private Pegawai $pegawaiKepala;

    private Akun $admin;

    private Murid $murid;

    private JenisSurat $jenis;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        $this->travelTo('2026-12-08 09:00');

        $this->admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create(['nama' => 'Ibu Kepala']);
        $this->pegawaiKepala = Pegawai::query()->create(['akun_id' => $this->kepala->id]);
        $this->murid = Murid::factory()->create(['nama_lengkap' => 'Ani & Adik <Contoh>', 'tempat_lahir' => 'Karawang']);
        $this->atur(KunciPengaturan::AkunPenandaTanganId, $this->kepala->id);
        $this->atur(KunciPengaturan::Kota, 'Karawang');
        $this->jenis = $this->buatJenis();
    }

    private function atur(KunciPengaturan $kunci, mixed $nilai): void
    {
        BarisPengaturan::query()->updateOrCreate(['kunci' => $kunci->value], ['nilai' => $nilai]);
        app(Pengaturan::class)->lupakan();
    }

    /**
     * Isi berkas Word surat untuk satu sumber data.
     */
    private function wordSurat(string $sumber = 'murid'): string
    {
        $isian = match ($sumber) {
            'murid' => '${nama_|murid}, lahir di ${tempat_lahir}',
            'pegawai' => '${nama_pegawai}, ${jabatan}',
            default => 'Pemberitahuan',
        };

        return $this->docx(['Nomor: ${nomor}', $isian, '${kota}, ${tanggal}', '${jabatan_penanda}', '${ttd}', '${nama_penanda}']);
    }

    private function buatJenis(string $nama = 'Keterangan Aktif', string $kode = 'SKA', string $sumber = 'murid', bool $template = true): JenisSurat
    {
        return app(SimpanJenisSurat::class)->handle($this->admin, [
            'nama' => $nama, 'kode' => $kode, 'sumber_data' => $sumber,
            'berkas_template' => $template ? $this->unggahWord($this->wordSurat($sumber)) : null,
        ]);
    }

    private function draf(?JenisSurat $jenis = null, ?UploadedFile $berkas = null): Surat
    {
        $jenis ??= $this->jenis;

        return app(BuatDrafSurat::class)->handle($this->operator, [
            'jenis_surat_id' => $jenis->id,
            'murid_id' => $this->murid->id,
            'pegawai_id' => $this->pegawaiKepala->id,
            'berkas' => $berkas,
        ]);
    }

    private function terbit(?JenisSurat $jenis = null): Surat
    {
        return app(TerbitkanSurat::class)->handle($this->operator, $this->draf($jenis));
    }

    /**
     * Menjalankan aksi yang harus ditolak dan mengembalikan pesannya.
     */
    private function ditolak(callable $aksi): string
    {
        try {
            $aksi();
        } catch (ValidationException $e) {
            return (string) collect($e->errors())->flatten()->first();
        } catch (AuthorizationException) {
            return 'izin';
        }
        $this->fail('Seharusnya ditolak.');
    }

    public function test_draf_dari_template_diisi_data_murid_dan_menyisakan_penanda_terbit(): void
    {
        $surat = $this->draf();

        $this->assertSame(StatusSurat::Draf, $surat->status);
        $this->assertNull($surat->nomor);
        $this->assertSame($this->murid->id, $surat->murid_id);
        $this->assertNull($surat->pegawai_id, 'Isian di luar sumber data diabaikan.');
        $this->assertSame(['nomor', 'nama_murid', 'tempat_lahir', 'kota', 'tanggal', 'jabatan_penanda', 'ttd', 'nama_penanda'], $surat->penanda);

        $isi = $this->wordTersimpan($surat->berkas);
        $this->assertSame(['nomor', 'tanggal', 'jabatan_penanda', 'ttd', 'nama_penanda'], app(BerkasWord::class)->penanda($isi));
        $this->assertStringContainsString('Ani &amp; Adik &lt;Contoh&gt;, lahir di Karawang', $this->teksWord($isi));
        $this->assertNotSame($this->jenis->template, $surat->berkas, 'Draf memakai salinannya sendiri.');

        $this->assertStringContainsString('murid', $this->ditolak(fn () => app(BuatDrafSurat::class)->handle($this->operator, ['jenis_surat_id' => $this->jenis->id])));
        $this->assertSame('izin', $this->ditolak(fn () => app(BuatDrafSurat::class)->handle($this->kepala, ['jenis_surat_id' => $this->jenis->id, 'murid_id' => $this->murid->id])));
    }

    public function test_surat_pegawai_dapat_dibuat_untuk_pegawai_tanpa_akun(): void
    {
        $jenis = $this->buatJenis('Keterangan Kerja', 'SKK', 'pegawai');
        $penjaga = Pegawai::query()->create(['nama' => 'Pak Penjaga', 'jabatan' => 'Penjaga Sekolah']);

        $surat = app(BuatDrafSurat::class)->handle($this->operator, ['jenis_surat_id' => $jenis->id, 'pegawai_id' => $penjaga->id]);

        $this->assertSame($penjaga->id, $surat->pegawai_id);
        $this->assertSame('Pak Penjaga', $surat->perihalNama());
        $this->assertStringContainsString('Pak Penjaga, Penjaga Sekolah', $this->teksWord($this->wordTersimpan($surat->berkas)));
        $this->ditolak(fn () => app(BuatDrafSurat::class)->handle($this->operator, ['jenis_surat_id' => $jenis->id, 'pegawai_id' => 999999]));
    }

    public function test_jenis_tanpa_template_wajib_unggah_berkas_yang_sah(): void
    {
        $jenis = $this->buatJenis('Undangan', 'UND', 'tanpa', template: false);

        $this->assertStringContainsString('Unggah berkas Word', $this->ditolak(fn () => $this->draf($jenis)));
        $this->assertStringContainsString('${nama_murid}, ${tempat_lahir} tidak dapat dipakai pada surat tanpa data', $this->ditolak(fn () => $this->draf($jenis, $this->unggahWord($this->wordSurat()))));
        $this->assertStringContainsString('${nomor}', $this->ditolak(fn () => $this->draf($jenis, $this->unggahWord($this->docx(['Tanpa nomor'])))));
        $this->assertStringContainsString('makro', $this->ditolak(fn () => $this->draf($jenis, $this->unggahWord($this->docx(['${nomor}'], tambahan: ['word/vbaProject.bin' => 'x'])))));
        $this->assertSame(0, Surat::query()->count());

        $surat = $this->draf($jenis, $this->unggahWord($this->wordSurat('tanpa')));
        $this->assertNull($surat->murid_id);
        $this->assertStringContainsString('Karawang, ${tanggal}', $this->teksWord($this->wordTersimpan($surat->berkas)));
    }

    public function test_ganti_berkas_draf_mengisi_lagi_dan_ditolak_setelah_terbit(): void
    {
        $surat = $this->draf();
        $lama = $surat->berkas;
        $aksi = app(GantiBerkasDraf::class);

        $this->assertStringContainsString('${nomor}', $this->ditolak(fn () => $aksi->handle($this->operator, $surat, $this->unggahWord($this->docx(['${nama_murid}'])))));
        $this->assertStringContainsString('${nama_pegawai}', $this->ditolak(fn () => $aksi->handle($this->operator, $surat, $this->unggahWord($this->docx(['${nomor} ${nama_pegawai}'])))));
        $this->assertSame('izin', $this->ditolak(fn () => $aksi->handle($this->kepala, $surat, $this->unggahWord($this->wordSurat()))));

        $aksi->handle($this->operator, $surat, $this->unggahWord($this->docx(['Nomor: ${nomor}', 'Ananda ${nama_murid} berlaku tiga bulan.'])));
        $surat->refresh();
        Storage::disk('local')->assertMissing($lama);
        $this->assertSame(['nomor', 'nama_murid'], $surat->penanda);
        $this->assertStringContainsString('Ananda Ani &amp; Adik &lt;Contoh&gt; berlaku tiga bulan.', $this->teksWord($this->wordTersimpan($surat->berkas)));

        app(TerbitkanSurat::class)->handle($this->operator, $surat);
        $this->assertStringContainsString('Draf', $this->ditolak(fn () => $aksi->handle($this->operator, $surat->fresh(), $this->unggahWord($this->wordSurat()))));
    }

    public function test_nomor_berurutan_lintas_jenis_mulai_lagi_1_juli_dan_batal_tidak_dipakai_lagi(): void
    {
        $umum = $this->buatJenis('Pemberitahuan', 'PB', 'tanpa');

        $pertama = $this->terbit();
        $this->assertSame('001/RA.10.15.027/SKA/XII/2026', $pertama->nomor);
        $this->assertSame('002/RA.10.15.027/PB/XII/2026', $this->terbit($umum)->nomor);

        app(BatalkanSurat::class)->handle($this->operator, $pertama, 'Salah nama');
        $this->assertSame('003/RA.10.15.027/SKA/XII/2026', $this->terbit()->nomor);

        $this->travelTo('2027-01-05 09:00');
        $this->assertSame('004/RA.10.15.027/SKA/I/2027', $this->terbit()->nomor);

        $this->travelTo('2027-07-01 09:00');
        $this->assertSame('001/RA.10.15.027/SKA/VII/2027', $this->terbit()->nomor);

        $this->atur(KunciPengaturan::FormatNomorSurat, '{kode}-{urut}-{bulan}-{tahun}');
        $this->assertSame('SKA-002-VII-2027', $this->terbit()->nomor);
        $this->assertSame('001/RA.10.15.027/SKA/XII/2026', $pertama->fresh()->nomor);
    }

    public function test_nomor_ganda_ditolak_dan_nomor_urut_serta_berkas_tidak_hangus(): void
    {
        $pertama = $this->terbit();
        $draf = $this->draf();
        $pertama->update(['nomor' => '002/RA.10.15.027/SKA/XII/2026']);
        $berkas = count(Storage::disk('local')->allFiles('surat/terbit'));

        $this->ditolak(fn () => app(TerbitkanSurat::class)->handle($this->operator, $draf));
        $this->assertSame(StatusSurat::Draf, $draf->fresh()->status);
        $this->assertCount($berkas, Storage::disk('local')->allFiles('surat/terbit'));

        $pertama->update(['nomor' => 'lain']);
        $this->assertSame('002/RA.10.15.027/SKA/XII/2026', app(TerbitkanSurat::class)->handle($this->operator, $draf)->nomor);
    }

    public function test_berkas_terbit_terisi_dan_tidak_berubah_setelahnya(): void
    {
        $surat = $this->draf();
        $this->atur(KunciPengaturan::AkunPenandaTanganId, null);
        $this->ditolak(fn () => app(TerbitkanSurat::class)->handle($this->operator, $surat));
        $this->atur(KunciPengaturan::AkunPenandaTanganId, $this->kepala->id);
        $this->atur(KunciPengaturan::JabatanPenandaSurat, 'Kepala RA Uji');
        $this->ditolak(fn () => app(TerbitkanSurat::class)->handle($this->kepala, $surat));

        $surat = app(TerbitkanSurat::class)->handle($this->operator, $surat)->fresh();
        $isi = $this->wordTersimpan($surat->berkas_terbit);
        $teks = $this->teksWord($isi);

        $this->assertSame([], app(BerkasWord::class)->penanda($isi), 'Semua penanda terisi.');
        $this->assertStringContainsString('Nomor: '.$surat->nomor, $teks);
        $this->assertStringContainsString('Karawang, 8 Desember 2026', $teks);
        $this->assertStringContainsString('Kepala RA Uji', $teks);
        $this->assertStringContainsString('Ibu Kepala', $teks);
        $this->assertSame(['penanda' => ['nama' => 'Ibu Kepala', 'jabatan' => 'Kepala RA Uji', 'nuptk' => '-'], 'gambar_ttd' => false], $surat->data_terbit);
        $this->assertSame($this->kepala->id, $surat->penanda_tangan_id);
        $this->assertStringNotContainsString('<v:imagedata', $this->bagianWord($isi, 'word/document.xml'), 'Tanpa gambar, ${ttd} menjadi ruang kosong.');

        $this->kepala->update(['nama' => 'Nama Baru']);
        $this->murid->update(['nama_lengkap' => 'Nama Lain']);
        $this->atur(KunciPengaturan::Kota, 'Bekasi');
        app(SimpanJenisSurat::class)->handle($this->admin, ['nama' => 'Keterangan Aktif', 'kode' => 'SKA', 'sumber_data' => 'murid', 'berkas_template' => $this->unggahWord($this->docx(['Berubah ${nomor}']))], $this->jenis);
        $this->assertSame($isi, $this->wordTersimpan($surat->fresh()->berkas_terbit));
        $this->get(route('surat.word', $surat))->assertRedirect();
        $this->actingAs($this->kepala)->get(route('surat.word', $surat))->assertOk();
        $this->assertSame($isi, $this->get(route('surat.word', $surat))->getContent(), 'Unduhan surat terbit adalah berkas terbitnya.');

        $this->ditolak(fn () => app(TerbitkanSurat::class)->handle($this->operator, $surat));
        $this->ditolak(fn () => app(HapusDrafSurat::class)->handle($this->operator, $surat));
        $this->ditolak(fn () => app(BatalkanSurat::class)->handle($this->operator, $surat, '  '));
        $this->ditolak(fn () => app(BatalkanSurat::class)->handle($this->kepala, $surat, 'x'));

        app(BatalkanSurat::class)->handle($this->operator, $surat, 'Salah');
        $this->assertSame(StatusSurat::Dibatalkan, $surat->fresh()->status);
        $this->assertSame($isi, $this->get(route('surat.word', $surat))->getContent(), 'Surat dibatalkan tetap diunduh dari berkas terbitnya.');
        $this->assertSame(2, LogAktivitas::query()->whereIn('aksi', ['surat.terbit', 'surat.batal'])->count());
    }

    public function test_gambar_tanda_tangan_hanya_saat_terbit_dan_bila_cocok_dengan_penanda_tangan(): void
    {
        app(SimpanGambarSurat::class)->handle($this->kepala, 'tanda_tangan', UploadedFile::fake()->image('ttd.png', 400, 200));
        app(SimpanGambarSurat::class)->handle($this->operator, 'stempel', UploadedFile::fake()->image('stempel.png', 300, 300));

        $draf = $this->draf();
        $this->assertStringNotContainsString('<v:imagedata', $this->bagianWord($this->wordTersimpan($draf->berkas), 'word/document.xml'), 'Draf tidak memuat gambar.');

        $surat = app(TerbitkanSurat::class)->handle($this->operator, $draf)->fresh();
        $xml = $this->bagianWord($this->wordTersimpan($surat->berkas_terbit), 'word/document.xml');
        $this->assertStringContainsString('<v:imagedata', $xml);
        $this->assertStringContainsString('height:2.2cm', $xml);
        $this->assertTrue($surat->data_terbit['gambar_ttd'] ?? false);

        // Penanda tangan berganti: gambar milik Kepala RA lama tidak dipakai.
        $baru = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create(['nama' => 'Bapak Kepala Baru']);
        $this->atur(KunciPengaturan::AkunPenandaTanganId, $baru->id);
        $lain = $this->terbit()->fresh();
        $this->assertStringNotContainsString('<v:imagedata', $this->bagianWord($this->wordTersimpan($lain->berkas_terbit), 'word/document.xml'));
        $this->assertFalse($lain->data_terbit['gambar_ttd'] ?? true);
        $this->assertStringContainsString('Bapak Kepala Baru', $this->teksWord($this->wordTersimpan($lain->berkas_terbit)));
    }

    public function test_jenis_yang_dipakai_tidak_dapat_dihapus_atau_diganti_sumbernya_dan_draf_dihapus_bersama_berkasnya(): void
    {
        $surat = $this->draf();

        $this->ditolak(fn () => app(HapusJenisSurat::class)->handle($this->admin, $this->jenis));
        $this->ditolak(fn () => app(SimpanJenisSurat::class)->handle($this->admin, [
            'nama' => 'Keterangan Aktif', 'kode' => 'SKA', 'sumber_data' => 'tanpa',
            'berkas_template' => $this->unggahWord($this->docx(['${nomor}'])),
        ], $this->jenis));

        app(HapusDrafSurat::class)->handle($this->operator, $surat);
        $this->assertModelMissing($surat);
        Storage::disk('local')->assertMissing($surat->berkas);
        app(HapusJenisSurat::class)->handle($this->admin, $this->jenis);
        $this->assertModelMissing($this->jenis);
        $this->assertSame([], Storage::disk('local')->allFiles('surat'));
    }

    public function test_unduhan_word_draf_dan_izinnya(): void
    {
        $draf = $this->draf();

        $this->actingAs($this->operator);
        $respons = $this->get(route('surat.word', $draf))->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')
            ->assertHeader('content-disposition', 'attachment; filename="draf-surat-'.$draf->id.'.docx"');
        $this->assertSame($this->wordTersimpan($draf->berkas), $respons->getContent());

        $surat = app(TerbitkanSurat::class)->handle($this->operator, $draf);
        $this->get(route('surat.word', $surat))->assertOk()->assertHeader('content-disposition', 'attachment; filename="surat-001-RA.10.15.027-SKA-XII-2026.docx"');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create())->get(route('surat.word', $surat))->assertForbidden();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create())->get(route('surat.word', $surat))->assertForbidden();
    }

    public function test_pindaian_hanya_untuk_surat_terbit_dan_berkasnya_privat(): void
    {
        $berkas = fn () => UploadedFile::fake()->image('pindaian.jpg', 600, 800);
        $draf = $this->draf();
        $this->ditolak(fn () => app(SimpanPindaianSurat::class)->handle($this->operator, $draf, $berkas()));

        $surat = $this->terbit();
        $this->ditolak(fn () => app(SimpanPindaianSurat::class)->handle($this->kepala, $surat, $berkas()));
        app(SimpanPindaianSurat::class)->handle($this->operator, $surat, $berkas());
        Storage::disk('local')->assertExists((string) $surat->fresh()->pindaian);

        $alamat = route('berkas', ['jenis' => 'pindaian-surat', 'id' => $surat->id]);
        $this->actingAs($this->kepala)->get($alamat)->assertOk();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create())->get($alamat)->assertForbidden();
    }

    public function test_halaman_surat_dari_buat_sampai_terbit(): void
    {
        $tanpa = $this->buatJenis('Undangan', 'UND', 'tanpa', template: false);
        $this->actingAs($this->operator);

        Livewire::test(BuatSurat::class)
            ->fillForm(['jenis_surat_id' => $tanpa->id])
            ->assertSee('Unduh Contoh Template')
            ->call('create')
            ->assertHasFormErrors(['berkas' => 'required']);

        Livewire::test(BuatSurat::class)
            ->fillForm(['jenis_surat_id' => $this->jenis->id])
            ->assertSee('${nama_murid}')
            ->fillForm(['murid_id' => $this->murid->id])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();
        $surat = Surat::query()->firstOrFail();

        Livewire::test(LihatSurat::class, ['record' => $surat->id])
            ->assertSee('${ttd}')
            ->assertSee('Diisi saat terbit')
            ->assertActionVisible('terbitkan')
            ->assertActionVisible('gantiBerkas')
            ->assertActionVisible('word')
            ->assertActionHidden('batalkan')
            ->callAction('gantiBerkas', ['berkas' => $this->unggahWord($this->docx(['${nomor}', 'Baru ${nama_murid}']))])
            ->assertHasNoActionErrors();
        $this->assertSame(['nomor', 'nama_murid'], $surat->fresh()->penanda);

        Livewire::test(LihatSurat::class, ['record' => $surat->id])->callAction('terbitkan');
        $this->assertSame(StatusSurat::Terbit, $surat->fresh()->status);

        Livewire::test(LihatSurat::class, ['record' => $surat->id])
            ->assertActionHidden('terbitkan')
            ->assertActionHidden('gantiBerkas')
            ->assertActionVisible('word')
            ->assertSee('001/RA.10.15.027/SKA/XII/2026')
            ->callAction('batalkan', ['alasan' => 'Salah']);
        $this->assertSame(StatusSurat::Dibatalkan, $surat->fresh()->status);
    }

    public function test_arsip_dapat_dicari_dan_tampil_di_halaman_murid(): void
    {
        $surat = $this->terbit();
        $lain = $this->draf($this->buatJenis('Pemberitahuan', 'PB', 'tanpa'));

        $this->actingAs($this->kepala);
        Livewire::test(DaftarSurat::class)
            ->assertCanSeeTableRecords([$surat, $lain])
            ->assertActionHidden('create')
            ->searchTable('Adik')
            ->assertCanSeeTableRecords([$surat])
            ->assertCanNotSeeTableRecords([$lain])
            ->searchTable((string) $surat->nomor)
            ->assertCanSeeTableRecords([$surat])
            ->searchTable('')
            ->filterTable('tanggal_surat', ['dari' => '2026-12-09'])
            ->assertCanNotSeeTableRecords([$surat]);

        Livewire::test(SuratRelationManager::class, ['ownerRecord' => $this->murid, 'pageClass' => LihatMurid::class])
            ->assertCanSeeTableRecords([$surat])
            ->assertCanNotSeeTableRecords([$lain]);

        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $this->actingAs($guru);
        $this->assertFalse(SuratRelationManager::canViewForRecord($this->murid, LihatMurid::class));
        Livewire::test(DaftarSurat::class)->assertForbidden();
    }

    public function test_beranda_operator_menghitung_surat_draf(): void
    {
        $this->draf();
        $this->terbit();
        $this->actingAs($this->operator);

        $butir = collect(app(BerandaOperator::class)->bagian($this->operator)?->butir)->firstWhere('label', 'Surat draf');

        $this->assertNotNull($butir);
        $this->assertSame(1, $butir->jumlah);
        $this->assertStringContainsString('tab=draf', (string) $butir->url);
    }

    public function test_tombol_surat_ada_di_kartu_bukan_di_kepala_halaman(): void
    {
        $surat = $this->draf();
        $this->actingAs($this->operator);

        // Lihat Surat: tombol di kepala kartu Rincian, kepala halaman kosong.
        Livewire::test(LihatSurat::class, ['record' => $surat->id])
            ->assertSeeHtml('telaga-aksi-kartu')
            ->assertDontSeeHtml('fi-header-actions-ctn')
            ->assertActionVisible('terbitkan');
    }
}
