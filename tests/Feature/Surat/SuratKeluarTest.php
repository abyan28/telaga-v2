<?php

namespace Tests\Feature\Surat;

use App\Actions\Surat\BatalkanSurat;
use App\Actions\Surat\BuatDrafSurat;
use App\Actions\Surat\HapusDrafSurat;
use App\Actions\Surat\HapusJenisSurat;
use App\Actions\Surat\SimpanJenisSurat;
use App\Actions\Surat\SimpanPindaianSurat;
use App\Actions\Surat\TerbitkanSurat;
use App\Actions\Surat\UbahDrafSurat;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Enums\Surat\StatusSurat;
use App\Enums\Surat\UkuranKertas;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Filament\Resources\Kesiswaan\Murid\RelationManagers\SuratRelationManager;
use App\Filament\Resources\Surat\Surat\Pages\BuatSurat;
use App\Filament\Resources\Surat\Surat\Pages\DaftarSurat;
use App\Filament\Resources\Surat\Surat\Pages\LihatSurat;
use App\Filament\Resources\Surat\Surat\Pages\UbahSurat;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Pegawai;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Models\Surat\JenisSurat;
use App\Models\Surat\Surat;
use App\Support\Beranda\BerandaOperator;
use App\Support\Pengaturan;
use App\Support\Surat\DokumenSurat;
use App\Support\Surat\HtmlSurat;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;
use ZipArchive;

/**
 * Surat keluar: Draf, penomoran, salinan terbit, pembatalan, unduhan, dan izin (spec 8.5, alur 11).
 */
class SuratKeluarTest extends TestCase
{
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
        $this->jenis = $this->buatJenis();
    }

    private function atur(KunciPengaturan $kunci, mixed $nilai): void
    {
        BarisPengaturan::query()->updateOrCreate(['kunci' => $kunci->value], ['nilai' => $nilai]);
        app(Pengaturan::class)->lupakan();
    }

    private function buatJenis(string $nama = 'Keterangan Aktif', string $kode = 'SKA', string $sumber = 'murid'): JenisSurat
    {
        $tanda = fn (string $kunci): string => '<span data-type="mergeTag" data-id="'.$kunci.'"></span>';
        $isian = match ($sumber) {
            'murid' => $tanda('nama_murid').', lahir di '.$tanda('tempat_lahir'),
            'pegawai' => $tanda('nama_pegawai'),
            default => 'Pemberitahuan',
        };

        return app(SimpanJenisSurat::class)->handle($this->admin, [
            'nama' => $nama, 'kode' => $kode, 'sumber_data' => $sumber, 'ukuran_kertas' => 'a4',
            'template' => '<p>Nomor: '.$tanda('nomor_surat').'</p><p>'.$isian.'</p>'
                .'<table><tbody><tr><th>Kepala</th><td>'.$tanda('nama_kepala').' pada '.$tanda('tanggal_surat').'</td></tr></tbody></table>',
        ]);
    }

    private function draf(?JenisSurat $jenis = null): Surat
    {
        $jenis ??= $this->jenis;

        return app(BuatDrafSurat::class)->handle($this->operator, [
            'jenis_surat_id' => $jenis->id,
            'murid_id' => $this->murid->id,
            'pegawai_id' => $this->pegawaiKepala->id,
        ]);
    }

    private function terbit(?JenisSurat $jenis = null): Surat
    {
        return app(TerbitkanSurat::class)->handle($this->operator, $this->draf($jenis));
    }

    private function ditolak(callable $aksi): void
    {
        try {
            $aksi();
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException|AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_tabel_tanpa_garis_dua_kolom_memberi_kolom_label_tetap(): void
    {
        $html = '<table><tbody><tr><td>Nama</td><td>: Ani</td></tr></tbody></table>'
            .'<table><tbody><tr><th>No</th><th>Nama</th></tr><tr><td>1</td><td>Ani</td></tr></tbody></table>'
            .'<table><tbody><tr><td>a</td><td>b</td><td>c</td></tr></tbody></table>';

        $hasil = HtmlSurat::untukCetak($html);

        $this->assertSame(1, substr_count($hasil, 'kolom-label'), 'Hanya tabel tanpa garis dengan dua sel per baris yang ditandai.');
        $this->assertStringContainsString('<td class="kolom-label">Nama</td>', $hasil);
    }

    public function test_surat_pegawai_dapat_dibuat_untuk_pegawai_tanpa_akun(): void
    {
        $jenis = $this->buatJenis('Keterangan Kerja', 'SKK', 'pegawai');
        $penjaga = Pegawai::query()->create(['nama' => 'Pak Penjaga', 'jabatan' => 'Penjaga Sekolah']);

        $surat = app(BuatDrafSurat::class)->handle($this->operator, ['jenis_surat_id' => $jenis->id, 'pegawai_id' => $penjaga->id]);

        $this->assertSame($penjaga->id, $surat->pegawai_id);
        $this->assertSame('Pak Penjaga', $surat->perihalNama());
        $this->assertStringContainsString('Pak Penjaga', $surat->isi);
        $this->ditolak(fn () => app(BuatDrafSurat::class)->handle($this->operator, ['jenis_surat_id' => $jenis->id, 'pegawai_id' => 999999]));
    }

    public function test_draf_diisi_data_dan_menyisakan_isian_terbit(): void
    {
        $surat = $this->draf();

        $this->assertSame(StatusSurat::Draf, $surat->status);
        $this->assertNull($surat->nomor);
        $this->assertSame($this->murid->id, $surat->murid_id);
        $this->assertNull($surat->pegawai_id, 'Isian di luar sumber data diabaikan.');
        $this->assertSame(['nomor_surat', 'nama_kepala', 'tanggal_surat'], HtmlSurat::tanda($surat->isi));
        $this->assertStringContainsString('Ani &amp; Adik &lt;Contoh&gt;, lahir di Karawang', $surat->isi);

        $this->ditolak(fn () => app(BuatDrafSurat::class)->handle($this->operator, ['jenis_surat_id' => $this->jenis->id]));
        $this->ditolak(fn () => app(BuatDrafSurat::class)->handle($this->kepala, ['jenis_surat_id' => $this->jenis->id, 'murid_id' => $this->murid->id]));
    }

    public function test_ubah_draf_wajib_tetap_memuat_nomor(): void
    {
        $surat = $this->draf();
        $aksi = app(UbahDrafSurat::class);

        $this->ditolak(fn () => $aksi->handle($this->operator, $surat, ['isi' => '<p>Tanpa nomor</p>', 'ukuran_kertas' => 'a4']));
        $this->ditolak(fn () => $aksi->handle($this->operator, $surat, ['isi' => $surat->isi.'<p><span data-type="mergeTag" data-id="nama_pegawai"></span></p>', 'ukuran_kertas' => 'a4']));

        $aksi->handle($this->operator, $surat, ['isi' => $surat->isi.'<p>Tambahan</p><script>x</script>', 'ukuran_kertas' => 'f4']);
        $surat->refresh();
        $this->assertSame(UkuranKertas::F4, $surat->ukuran_kertas);
        $this->assertStringContainsString('Tambahan', $surat->isi);
        $this->assertStringNotContainsString('script', $surat->isi);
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

    public function test_nomor_ganda_ditolak_dan_nomor_urut_tidak_hangus(): void
    {
        $pertama = $this->terbit();
        $draf = $this->draf();
        $pertama->update(['nomor' => '002/RA.10.15.027/SKA/XII/2026']);

        $this->ditolak(fn () => app(TerbitkanSurat::class)->handle($this->operator, $draf));
        $this->assertSame(StatusSurat::Draf, $draf->fresh()->status);

        $pertama->update(['nomor' => 'lain']);
        $this->assertSame('002/RA.10.15.027/SKA/XII/2026', app(TerbitkanSurat::class)->handle($this->operator, $draf)->nomor);
    }

    public function test_salinan_terbit_tidak_berubah_dan_status_dijaga(): void
    {
        $surat = $this->draf();
        $this->atur(KunciPengaturan::AkunPenandaTanganId, null);
        $this->ditolak(fn () => app(TerbitkanSurat::class)->handle($this->operator, $surat));
        $this->atur(KunciPengaturan::AkunPenandaTanganId, $this->kepala->id);
        $this->ditolak(fn () => app(TerbitkanSurat::class)->handle($this->kepala, $surat));

        $surat = app(TerbitkanSurat::class)->handle($this->operator, $surat)->fresh();
        $isi = (string) ($surat->isi_terbit['isi'] ?? '');

        $this->assertSame([], HtmlSurat::tanda($isi));
        $this->assertStringContainsString('Nomor: '.$surat->nomor, $isi);
        $this->assertStringContainsString('Ibu Kepala pada 8 Desember 2026', $isi);
        $this->assertSame(['nama' => 'Ibu Kepala', 'jabatan' => 'Kepala RA', 'nuptk' => '-'], $surat->isi_terbit['penanda'] ?? null);
        $this->assertSame($this->kepala->id, $surat->penanda_tangan_id);

        $this->kepala->update(['nama' => 'Nama Baru']);
        $this->jenis->update(['template' => '<p>Berubah</p>']);
        [$cetak] = app(DokumenSurat::class)->susun($surat->fresh());
        $this->assertSame($isi, $cetak['isi']);
        $this->assertSame('Ibu Kepala', $cetak['penanda']['nama'] ?? null);

        $this->ditolak(fn () => app(TerbitkanSurat::class)->handle($this->operator, $surat));
        $this->ditolak(fn () => app(UbahDrafSurat::class)->handle($this->operator, $surat, ['isi' => $surat->isi, 'ukuran_kertas' => 'a4']));
        $this->ditolak(fn () => app(HapusDrafSurat::class)->handle($this->operator, $surat));
        $this->ditolak(fn () => app(BatalkanSurat::class)->handle($this->operator, $surat, '  '));
        $this->ditolak(fn () => app(BatalkanSurat::class)->handle($this->kepala, $surat, 'x'));

        app(BatalkanSurat::class)->handle($this->operator, $surat, 'Salah');
        $this->assertSame(StatusSurat::Dibatalkan, $surat->fresh()->status);
        $this->assertSame(2, LogAktivitas::query()->whereIn('aksi', ['surat.terbit', 'surat.batal'])->count());
    }

    public function test_jenis_yang_dipakai_tidak_dapat_dihapus_atau_diganti_sumbernya(): void
    {
        $surat = $this->draf();

        $this->ditolak(fn () => app(HapusJenisSurat::class)->handle($this->admin, $this->jenis));
        $this->ditolak(fn () => app(SimpanJenisSurat::class)->handle($this->admin, [
            'nama' => 'Keterangan Aktif', 'kode' => 'SKA', 'sumber_data' => 'tanpa', 'ukuran_kertas' => 'a4',
            'template' => '<p><span data-type="mergeTag" data-id="nomor_surat"></span></p>',
        ], $this->jenis));

        app(HapusDrafSurat::class)->handle($this->operator, $surat);
        $this->assertModelMissing($surat);
        app(HapusJenisSurat::class)->handle($this->admin, $this->jenis);
        $this->assertModelMissing($this->jenis);
    }

    public function test_unduhan_pdf_dan_word_serta_gambar_hanya_pada_surat_terbit(): void
    {
        Storage::disk('local')->put('stempel/s.png', (string) UploadedFile::fake()->image('s.png', 100, 100)->getContent());
        $this->atur(KunciPengaturan::GambarStempel, 'stempel/s.png');
        $draf = $this->draf();

        $this->actingAs($this->operator);
        $this->get(route('surat.pdf', $draf))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('surat.word', $draf))->assertNotFound();
        [$cetak] = app(DokumenSurat::class)->susun($draf);
        $this->assertSame('DRAF', $cetak['cap']);
        $this->assertNull($cetak['stempel']);

        $surat = app(TerbitkanSurat::class)->handle($this->operator, $draf);
        $surat->update(['isi_terbit' => ['ukuran_kertas' => 'f4'] + (array) $surat->isi_terbit]);
        [$cetak] = app(DokumenSurat::class)->susun($surat);
        $this->assertNull($cetak['cap']);
        $this->assertNotNull($cetak['stempel']);

        $pdf = $this->actingAs($this->kepala)->get(route('surat.pdf', $surat))->assertOk();
        $this->assertStringContainsString('/MediaBox [0.000 0.000 609.450 935.430]', (string) $pdf->getContent());

        $word = $this->get(route('surat.word', $surat))->assertOk()->assertDownload('surat-001-RA.10.15.027-SKA-XII-2026.docx');
        $zip = new ZipArchive;
        $respons = $word->baseResponse;
        $this->assertInstanceOf(BinaryFileResponse::class, $respons);
        $this->assertTrue($zip->open($respons->getFile()->getPathname()) === true);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertNotFalse(simplexml_load_string($xml), 'Berkas Word harus XML yang sah walau nama memuat & dan <.');
        $teks = html_entity_decode(strip_tags($xml));
        foreach (['Ani & Adik <Contoh>', $surat->nomor, 'Ibu Kepala', 'Kepala'] as $cari) {
            $this->assertStringContainsString((string) $cari, $teks);
        }
        $this->assertStringNotContainsString('NIP.', $teks, 'Baris NIP tidak dicetak di blok tanda tangan.');
        $this->assertStringContainsString('w:w="12188" w:h="18708"', $xml, 'Kertas F4.');
        $this->assertStringNotContainsString('<w:noWrap/>', $xml);

        app(BatalkanSurat::class)->handle($this->operator, $surat, 'Salah');
        [$cetak] = app(DokumenSurat::class)->susun($surat->fresh());
        $this->assertSame('DIBATALKAN', $cetak['cap']);
        $this->assertNull($cetak['stempel']);

        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $this->actingAs($guru)->get(route('surat.pdf', $surat))->assertForbidden();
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
        $this->actingAs($this->operator);

        Livewire::test(BuatSurat::class)
            ->fillForm(['jenis_surat_id' => $this->jenis->id])
            ->fillForm(['murid_id' => $this->murid->id])
            ->call('create')
            ->assertHasNoFormErrors();
        $surat = Surat::query()->firstOrFail();

        Livewire::test(UbahSurat::class, ['record' => $surat->id])
            ->fillForm(['ukuran_kertas' => 'f4'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(UkuranKertas::F4, $surat->fresh()->ukuran_kertas);
        $this->assertSame(['nomor_surat', 'nama_kepala', 'tanggal_surat'], HtmlSurat::tanda($surat->fresh()->isi), 'Tanda isian bertahan setelah lewat editor.');

        Livewire::test(LihatSurat::class, ['record' => $surat->id])
            ->assertActionVisible('terbitkan')
            ->assertActionHidden('batalkan')
            ->assertActionHidden('word')
            ->callAction('terbitkan');
        $this->assertSame(StatusSurat::Terbit, $surat->fresh()->status);

        Livewire::test(UbahSurat::class, ['record' => $surat->id])->assertForbidden();
        Livewire::test(LihatSurat::class, ['record' => $surat->id])
            ->assertActionHidden('terbitkan')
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

        // Ubah Surat: Pratinjau PDF di bawah formulir, tidak di kepala halaman.
        $ubah = Livewire::test(UbahSurat::class, ['record' => $surat->id])
            ->assertDontSeeHtml('fi-header-actions-ctn')
            ->assertSee('Pratinjau PDF');
        $halaman = $ubah->instance();
        $this->assertInstanceOf(UbahSurat::class, $halaman);
        $this->assertSame([], $halaman->getCachedHeaderActions());
    }
}
