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
use App\Support\Pengaturan;
use App\Support\Surat\GambarSurat;
use App\Support\Surat\HtmlSurat;
use App\Support\Surat\KopSurat;
use App\Support\Surat\PenandaTangan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Jenis surat, template, kop, dan gambar tanda tangan serta stempel (spec 8.4, alur 11).
 */
class TemplateSuratTest extends TestCase
{
    use RefreshDatabase;

    private const NOMOR = '<span data-type="mergeTag" data-id="nomor_surat"></span>';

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
     * @param  array<string, mixed>  $ubahan
     * @return array<string, mixed>
     */
    private function isian(array $ubahan = []): array
    {
        return $ubahan + [
            'nama' => 'Surat Keterangan Aktif', 'kode' => 'ska', 'sumber_data' => 'murid', 'ukuran_kertas' => 'a4',
            'template' => '<p style="text-align: center">Nomor: '.self::NOMOR.'</p><p><span data-type="mergeTag" data-id="nama_murid"></span></p>',
        ];
    }

    /**
     * @param  array<string, mixed>  $ubahan
     */
    private function simpan(array $ubahan = []): JenisSurat
    {
        return app(SimpanJenisSurat::class)->handle($this->admin, $this->isian($ubahan));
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

    public function test_html_dibersihkan_dengan_daftar_putih(): void
    {
        $bersih = HtmlSurat::bersihkan('<p style="text-align: end; background: url(x)" onclick="a()">Halo <a href="javascript:x">tautan</a><img src="file:///etc/passwd"><script>alert(1)</script><span style="color:red">teks</span></p>');

        $this->assertSame('<p style="text-align: end">Halo tautanteks</p>', $bersih);
        $this->assertSame('<p>a<br/>b</p><p></p>', HtmlSurat::bersihkan('<p>a<br>b</p><p></p>'));
        $this->assertSame('<p style="text-align: right">Halo tautanteks</p>', HtmlSurat::untukCetak($bersih));
        $this->assertStringContainsString('class="bergaris"', HtmlSurat::untukCetak('<table><tbody><tr><th>No</th></tr></tbody></table>'));
        $this->assertStringNotContainsString('class=', HtmlSurat::untukCetak('<table><tbody><tr><td>No</td></tr></tbody></table>'));
    }

    public function test_tanda_isian_dibaca_dan_diisi(): void
    {
        $html = '<p>'.self::NOMOR.' <span data-type="mergeTag" data-id="nama_murid"></span> <span data-type="mergeTag" data-id="nis"></span></p>';

        $this->assertSame(['nomor_surat', 'nama_murid', 'nis'], HtmlSurat::tanda($html));
        $this->assertSame('<p>'.self::NOMOR.' &lt;Ani&gt; -</p>', HtmlSurat::isi($html, ['nama_murid' => '<Ani>', 'nis' => null]));
    }

    public function test_template_wajib_bernomor_dan_isian_sesuai_sumber_data(): void
    {
        $this->ditolak(fn () => $this->simpan(['template' => '<p>Tanpa nomor</p>']));
        $this->ditolak(fn () => $this->simpan(['sumber_data' => 'pegawai']));
        $this->ditolak(fn () => $this->simpan(['kode' => 'S K']));
        $this->assertSame(0, JenisSurat::query()->count());

        $jenis = $this->simpan();
        $this->assertSame('SKA', $jenis->kode);
        $this->ditolak(fn () => $this->simpan(['nama' => 'Lain']));
        $this->ditolak(fn () => app(SimpanJenisSurat::class)->handle($this->operator, $this->isian(['nama' => 'X', 'kode' => 'X'])));
        $this->ditolak(fn () => app(HapusJenisSurat::class)->handle($this->operator, $jenis));

        app(HapusJenisSurat::class)->handle($this->admin, $jenis);
        $this->assertModelMissing($jenis);
    }

    public function test_halaman_jenis_surat_hanya_untuk_pengatur(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(BuatJenisSurat::class)->fillForm($this->isian())->call('create')->assertHasNoFormErrors();
        $jenis = JenisSurat::query()->firstOrFail();
        $this->assertStringContainsString('data-id="nama_murid"', $jenis->template, 'Tanda isian bertahan setelah lewat editor.');

        Livewire::test(UbahJenisSurat::class, ['record' => $jenis->id])
            ->assertFormSet(['sumber_data' => 'murid', 'kode' => 'SKA'])
            ->fillForm(['nama' => 'Keterangan Aktif'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Keterangan Aktif', $jenis->fresh()->nama);
        $this->assertSame(['nomor_surat', 'nama_murid'], HtmlSurat::tanda($jenis->fresh()->template));
        Livewire::test(DaftarJenisSurat::class)->assertCanSeeTableRecords([$jenis]);

        $this->actingAs($this->operator);
        Livewire::test(DaftarJenisSurat::class)->assertForbidden();
        $this->get(route('jenis-surat.pratinjau', $jenis))->assertForbidden();
    }

    public function test_pratinjau_memuat_kop_tanpa_gambar_tanda_tangan(): void
    {
        $jenis = $this->simpan(['ukuran_kertas' => 'f4']);
        $this->atur(KunciPengaturan::NamaSekolah, 'RA Contoh');
        $this->atur(KunciPengaturan::Npsn, '12345678');
        $this->atur(KunciPengaturan::AkunPenandaTanganId, $this->kepala->id);

        $kop = app(KopSurat::class)->data();
        $this->assertSame('RA Contoh', $kop['sekolah']);
        $this->assertSame('NPSN : 12345678', $kop['identitas']);
        $this->assertSame(['id' => $this->kepala->id, 'nama' => 'Ibu Kepala', 'jabatan' => 'Kepala RA', 'nuptk' => '-'], app(PenandaTangan::class)->sekarang());

        $this->atur(KunciPengaturan::JabatanPenandaSurat, 'Kepala RA Al Kautsar Klari');
        $this->assertSame('Kepala RA Al Kautsar Klari', app(PenandaTangan::class)->sekarang()['jabatan'], 'Jabatan dibaca dari pengaturan, bukan profil pegawai.');

        $respons = $this->actingAs($this->admin)->get(route('jenis-surat.pratinjau', $jenis));
        $respons->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('/MediaBox [0.000 0.000 609.450 935.430]', (string) $respons->getContent());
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
        $aksi->handle($this->operator, 'stempel', $png());
        $gambar = app(GambarSurat::class);

        $this->assertStringStartsWith('data:image/png;base64,', (string) $gambar->tandaTangan($this->kepala->id));
        $this->assertNull($gambar->tandaTangan($this->operator->id), 'Hanya untuk pemiliknya.');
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
