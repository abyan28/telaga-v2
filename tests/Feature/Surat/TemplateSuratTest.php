<?php

namespace Tests\Feature\Surat;

use App\Actions\Surat\HapusJenisSurat;
use App\Actions\Surat\SimpanGambarSurat;
use App\Actions\Surat\SimpanJenisSurat;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Sistem\TandaTanganStempel;
use App\Filament\Resources\Surat\JenisSurat\Pages\BuatJenisSurat;
use App\Filament\Resources\Surat\JenisSurat\Pages\DaftarJenisSurat;
use App\Filament\Resources\Surat\JenisSurat\Pages\UbahJenisSurat;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Models\Surat\JenisSurat;
use App\Support\Beranda\HtmlBerita;
use App\Support\Pengaturan;
use App\Support\Surat\GambarSurat;
use App\Support\Surat\PenandaTangan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\BerkasWordUji;
use Tests\TestCase;

/**
 * Jenis surat dengan template Word, penanda tangan, serta gambar tanda tangan dan stempel (alur 11, Task 14.31).
 */
class TemplateSuratTest extends TestCase
{
    use BerkasWordUji;
    use RefreshDatabase;

    private Akun $admin;

    private Akun $operator;

    private Akun $kepala;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        $this->admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create(['nama' => 'Ibu Kepala']);
    }

    private function atur(KunciPengaturan $kunci, mixed $nilai): void
    {
        BarisPengaturan::query()->updateOrCreate(['kunci' => $kunci->value], ['nilai' => $nilai]);
        app(Pengaturan::class)->lupakan();
    }

    /**
     * Template Word surat murid yang sah.
     */
    private function template(string $nama = 'template.docx'): UploadedFile
    {
        return $this->unggahWord($this->docx(['Nomor: ${nomor}', 'Nama: ${nama_murid}', '${ttd}']), $nama);
    }

    /**
     * @param  array<string, mixed>  $ubahan
     * @return array<string, mixed>
     */
    private function isian(array $ubahan = []): array
    {
        return $ubahan + ['nama' => 'Surat Keterangan Aktif', 'kode' => 'ska', 'sumber_data' => 'murid', 'berkas_template' => $this->template()];
    }

    /**
     * @param  array<string, mixed>  $ubahan
     */
    private function simpan(array $ubahan = [], ?JenisSurat $jenis = null): JenisSurat
    {
        return app(SimpanJenisSurat::class)->handle($this->admin, $this->isian($ubahan), $jenis);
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

    public function test_html_berita_dibersihkan_dengan_daftar_putih(): void
    {
        $bersih = HtmlBerita::bersihkan('<p style="text-align: end; background: url(x)" onclick="a()">Halo <a href="javascript:x">tautan</a><img src="file:///etc/passwd"><script>alert(1)</script><span style="color:red">teks</span></p>');

        $this->assertSame('<p style="text-align: end">Halo tautanteks</p>', $bersih);
        $this->assertSame('<p>a<br/>b</p><p></p>', HtmlBerita::bersihkan('<p>a<br>b</p><p></p>'));
    }

    public function test_template_wajib_bernomor_dan_penanda_sesuai_sumber_data(): void
    {
        $tanpaNomor = $this->unggahWord($this->docx(['Nama: ${nama_murid}']));
        $this->assertStringContainsString('${nomor}', $this->ditolak(fn () => $this->simpan(['berkas_template' => $tanpaNomor])));
        $asing = $this->unggahWord($this->docx(['${nomor} ${nama_siswa}']));
        $this->assertStringContainsString('${nama_siswa}', $this->ditolak(fn () => $this->simpan(['berkas_template' => $asing])));
        $this->assertStringContainsString('${nama_murid} tidak dapat dipakai pada surat pegawai', $this->ditolak(fn () => $this->simpan(['sumber_data' => 'pegawai'])));
        $this->assertStringContainsString('.docx', $this->ditolak(fn () => $this->simpan(['berkas_template' => $this->template('template.docm')])));
        $this->ditolak(fn () => $this->simpan(['kode' => 'S K']));
        $this->assertSame(0, JenisSurat::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles(), 'Template yang ditolak tidak tertinggal di disk.');

        $jenis = $this->simpan();
        $this->assertSame('SKA', $jenis->kode);
        $this->assertSame(['nomor', 'nama_murid', 'ttd'], $jenis->penanda);
        $this->assertSame('Nomor: ${nomor}', explode("\n", $this->teksWord($this->wordTersimpan($jenis->template)))[0]);
        $this->ditolak(fn () => $this->simpan(['nama' => 'Lain']));
        $this->assertSame('izin', $this->ditolak(fn () => app(SimpanJenisSurat::class)->handle($this->operator, $this->isian(['nama' => 'X', 'kode' => 'X']))));
        $this->assertSame('izin', $this->ditolak(fn () => app(HapusJenisSurat::class)->handle($this->operator, $jenis)));

        $this->assertStringContainsString('surat tanpa data', $this->ditolak(fn () => $this->simpan(['sumber_data' => 'tanpa', 'berkas_template' => null], $jenis)), 'Template lama diperiksa ulang saat sumber data diganti.');

        app(HapusJenisSurat::class)->handle($this->admin, $jenis);
        $this->assertModelMissing($jenis);
        $this->assertSame([], Storage::disk('local')->allFiles(), 'Template ikut terhapus.');
    }

    public function test_template_tidak_wajib_dapat_diganti_dan_dihapus(): void
    {
        $tanpa = $this->simpan(['nama' => 'Undangan', 'kode' => 'UND', 'sumber_data' => 'tanpa', 'berkas_template' => null]);
        $this->assertNull($tanpa->template);
        $this->assertNull($tanpa->penanda);

        $jenis = $this->simpan();
        $lama = (string) $jenis->template;
        $jenis = $this->simpan(['berkas_template' => $this->unggahWord($this->docx(['${nomor}', '${kelas}']))], $jenis);
        $this->assertSame(['nomor', 'kelas'], $jenis->penanda);
        Storage::disk('local')->assertMissing($lama);
        Storage::disk('local')->assertExists((string) $jenis->template);

        $tetap = $this->simpan(['nama' => 'Keterangan Aktif', 'berkas_template' => null], $jenis);
        $this->assertSame($jenis->template, $tetap->template, 'Tanpa unggahan, template lama tetap dipakai.');

        $baru = (string) $tetap->template;
        $kosong = $this->simpan(['berkas_template' => null, 'hapus_template' => true], $tetap);
        $this->assertNull($kosong->template);
        Storage::disk('local')->assertMissing($baru);
    }

    public function test_halaman_jenis_surat_dan_unduhan_template(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(BuatJenisSurat::class)
            ->fillForm(['nama' => 'Surat Keterangan Aktif', 'kode' => 'SKA', 'sumber_data' => 'murid', 'berkas_template' => $this->template()])
            ->assertSee('${nama_murid}')
            ->assertSee('Unduh Contoh Template')
            ->call('create')->assertHasNoFormErrors();
        $jenis = JenisSurat::query()->firstOrFail();
        $this->assertSame(['nomor', 'nama_murid', 'ttd'], $jenis->penanda);

        Livewire::test(UbahJenisSurat::class, ['record' => $jenis->id])
            ->assertFormSet(['sumber_data' => 'murid', 'kode' => 'SKA'])
            ->assertActionVisible('unduhTemplate')
            ->fillForm(['nama' => 'Keterangan Aktif'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Keterangan Aktif', $jenis->fresh()->nama);
        $this->assertNotNull($jenis->fresh()->template);
        Livewire::test(DaftarJenisSurat::class)->assertCanSeeTableRecords([$jenis]);

        $this->get(route('jenis-surat.template', $jenis))->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="template-ska.docx"');
        $contoh = $this->get(route('jenis-surat.contoh', 'pegawai'))->assertOk();
        $this->assertStringContainsString('${nama_pegawai}', $this->teksWord((string) $contoh->getContent()));
        $this->get(route('jenis-surat.contoh', 'lain'))->assertNotFound();

        Livewire::test(UbahJenisSurat::class, ['record' => $jenis->id])->callAction('hapusTemplate');
        $this->assertNull($jenis->fresh()->template);
        $this->get(route('jenis-surat.template', $jenis))->assertNotFound();

        $this->actingAs($this->operator);
        Livewire::test(DaftarJenisSurat::class)->assertForbidden();
        $this->get(route('jenis-surat.contoh', 'murid'))->assertOk();

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create());
        $this->get(route('jenis-surat.contoh', 'murid'))->assertForbidden();
        $this->get(route('jenis-surat.template', $jenis))->assertForbidden();
    }

    public function test_penanda_tangan_dari_pengaturan(): void
    {
        $this->atur(KunciPengaturan::AkunPenandaTanganId, $this->kepala->id);
        $this->assertSame(['id' => $this->kepala->id, 'nama' => 'Ibu Kepala', 'jabatan' => 'Kepala RA', 'nuptk' => '-'], app(PenandaTangan::class)->sekarang());

        $this->atur(KunciPengaturan::JabatanPenandaSurat, 'Kepala RA Al Kautsar Klari');
        $this->assertSame('Kepala RA Al Kautsar Klari', app(PenandaTangan::class)->sekarang()['jabatan'], 'Jabatan dibaca dari pengaturan, bukan profil pegawai.');
    }

    public function test_gambar_tanda_tangan_dan_stempel(): void
    {
        $png = fn () => UploadedFile::fake()->image('ttd.png', 400, 200);
        $aksi = app(SimpanGambarSurat::class);

        $this->ditolak(fn () => $aksi->handle($this->operator, 'tanda_tangan', $png()));
        $this->atur(KunciPengaturan::AkunPenandaTanganId, $this->kepala->id);
        $this->ditolak(fn () => $aksi->handle(Akun::factory()->berperan(PeranBawaan::Guru)->create(), 'stempel', $png()));
        $this->ditolak(fn () => $aksi->handle($this->operator, 'stempel', UploadedFile::fake()->image('s.jpg')));

        $aksi->handle($this->kepala, 'tanda_tangan', $png());
        $gambar = app(GambarSurat::class);
        $sendiri = (string) $gambar->gabungan($this->kepala->id);
        $this->assertSame([600, 300], array_slice((array) getimagesize($sendiri), 0, 2), 'Tanpa stempel, gambar hanya tanda tangan setinggi 300 px.');
        @unlink($sendiri);

        $aksi->handle($this->operator, 'stempel', UploadedFile::fake()->image('stempel.png', 300, 300));
        $gambar = app(GambarSurat::class);

        $this->assertStringStartsWith('data:image/png;base64,', (string) $gambar->tandaTangan($this->kepala->id));
        $this->assertNull($gambar->tandaTangan($this->operator->id), 'Hanya untuk pemiliknya.');
        $this->assertNull($gambar->gabungan($this->operator->id), 'Gambar gabungan hanya untuk pemiliknya.');
        $gabungan = (string) $gambar->gabungan($this->kepala->id);
        // Stempel 300 px setinggi tanda tangan, lalu tanda tangan 600 px mulai dari tengah stempel.
        $this->assertSame([750, 300], array_slice((array) getimagesize($gabungan), 0, 2));
        @unlink($gabungan);
        $this->assertNotNull($gambar->stempel());
        $this->assertCount(1, Storage::disk('local')->allFiles('stempel'));
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->actingAs($this->operator);
        Livewire::test(TandaTanganStempel::class)->assertOk()->assertSee('Ibu Kepala')->assertActionVisible('hapusStempel')->callAction('hapusStempel');
        $this->assertNull(app(GambarSurat::class)->stempel());
        $this->assertSame([], Storage::disk('local')->allFiles('stempel'));

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create());
        Livewire::test(TandaTanganStempel::class)->assertForbidden();
    }
}
