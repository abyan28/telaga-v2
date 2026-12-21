<?php

namespace Tests\Feature\Beranda;

use App\Actions\Beranda\HapusBerita;
use App\Actions\Beranda\HapusFotoGaleri;
use App\Actions\Beranda\SimpanBerita;
use App\Actions\Beranda\SimpanKaryaAnak;
use App\Actions\Beranda\UbahStatusBerita;
use App\Actions\Beranda\UnggahFotoGaleri;
use App\Enums\Beranda\StatusBerita;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Beranda\IsiHalaman;
use App\Filament\Resources\Beranda\Berita\BeritaResource;
use App\Filament\Resources\Beranda\Berita\Pages\BuatBerita;
use App\Filament\Resources\Beranda\Berita\Pages\DaftarBerita;
use App\Filament\Resources\Beranda\Berita\Pages\UbahBerita;
use App\Filament\Resources\Beranda\FotoGaleri\FotoGaleriResource;
use App\Filament\Resources\Beranda\FotoGaleri\Pages\DaftarFotoGaleri;
use App\Models\Beranda\Berita;
use App\Models\Beranda\FotoGaleri;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Beranda\IsiSitus;
use App\Support\Pengaturan;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Berita, galeri, dan karya anak di situs web (spec 9.3, alur 13).
 */
class BeritaGaleriTest extends TestCase
{
    use RefreshDatabase;

    private Akun $operator;

    private Akun $guru;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
    }

    /**
     * @param  array<string, mixed>  $ubahan
     */
    private function berita(array $ubahan = [], bool $terbit = false): Berita
    {
        $berita = app(SimpanBerita::class)->handle($this->operator, $ubahan + ['judul' => 'Lomba Mewarnai', 'isi' => '<p>Isi berita.</p>']);

        return $terbit ? app(UbahStatusBerita::class)->handle($this->operator, $berita, StatusBerita::Terbit) : $berita;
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

    public function test_menu_hanya_untuk_pemegang_izin_situs(): void
    {
        foreach ([BeritaResource::getUrl(), BeritaResource::getUrl('create'), FotoGaleriResource::getUrl()] as $url) {
            $this->actingAs($this->operator)->get($url)->assertOk();
            $this->actingAs($this->guru)->get($url)->assertForbidden();
        }
    }

    public function test_peran_lain_ditolak_oleh_semua_action(): void
    {
        $berita = $this->berita();
        $foto = app(UnggahFotoGaleri::class)->handle($this->operator, [UploadedFile::fake()->image('a.jpg')], 'Senam')[0];

        $this->ditolak(fn () => app(SimpanBerita::class)->handle($this->guru, ['judul' => 'X', 'isi' => '<p>x</p>']));
        $this->ditolak(fn () => app(UbahStatusBerita::class)->handle($this->guru, $berita, StatusBerita::Terbit));
        $this->ditolak(fn () => app(HapusBerita::class)->handle($this->guru, $berita));
        $this->ditolak(fn () => app(UnggahFotoGaleri::class)->handle($this->guru, [UploadedFile::fake()->image('b.jpg')], 'Senam'));
        $this->ditolak(fn () => app(HapusFotoGaleri::class)->handle($this->guru, $foto));
        $this->ditolak(fn () => app(SimpanKaryaAnak::class)->tambah($this->guru, UploadedFile::fake()->image('c.png')));
        $this->ditolak(fn () => app(SimpanKaryaAnak::class)->hapus($this->guru, 'karya_anak/x.png'));
    }

    public function test_slug_unik_dan_tetap_setelah_pernah_terbit(): void
    {
        $satu = $this->berita();
        $dua = $this->berita();
        $this->assertSame('lomba-mewarnai', $satu->slug);
        $this->assertSame('lomba-mewarnai-2', $dua->slug);

        // Selama belum pernah terbit, slug mengikuti judul.
        $dua = app(SimpanBerita::class)->handle($this->operator, ['judul' => 'Pentas Seni', 'isi' => '<p>a</p>'], $dua);
        $this->assertSame('pentas-seni', $dua->slug);

        $satu = app(UbahStatusBerita::class)->handle($this->operator, $satu, StatusBerita::Terbit);
        $satu = app(UbahStatusBerita::class)->handle($this->operator, $satu, StatusBerita::Draf);
        $satu = app(SimpanBerita::class)->handle($this->operator, ['judul' => 'Judul Baru', 'isi' => '<p>a</p>'], $satu);
        $this->assertSame('lomba-mewarnai', $satu->slug);

        $this->assertSame('berita', $this->berita(['judul' => '!!!'])->slug);
    }

    public function test_isi_dibersihkan_dan_isi_kosong_ditolak(): void
    {
        $berita = $this->berita(['isi' => '<p onclick="x()">Halo <script>alert(1)</script><a href="javascript:x">tautan</a></p><iframe src="x"></iframe>']);

        $this->assertSame('<p>Halo tautan</p>', $berita->isi);

        $this->ditolak(fn () => $this->berita(['isi' => '<p> </p><p></p>']));
        $this->ditolak(fn () => $this->berita(['judul' => '  ']));
        $this->ditolak(fn () => $this->berita(['judul' => str_repeat('a', 151)]));
    }

    public function test_hanya_berita_terbit_yang_tampil_terbaru_di_atas(): void
    {
        $this->travelTo(now()->subDays(2));
        $lama = $this->berita(['judul' => 'Berita Lama'], terbit: true);
        $this->travelBack();
        $baru = $this->berita(['judul' => 'Berita Baru'], terbit: true);
        $draf = $this->berita(['judul' => 'Berita Rahasia']);

        $this->get(route('berita.daftar'))->assertOk()->assertSeeInOrder(['Berita Baru', 'Berita Lama'])->assertDontSee('Berita Rahasia');
        $this->get('/')->assertSee('data-bagian="berita"', false)->assertSeeInOrder(['Berita Baru', 'Berita Lama'])->assertDontSee('Berita Rahasia');
        $this->get(route('berita.isi', $baru->slug))->assertOk()->assertSee('Isi berita.');
        $this->get(route('berita.isi', $draf->slug))->assertNotFound();
        $this->actingAs($this->operator)->get(route('berita.isi', $draf->slug))->assertNotFound();
        $this->get(route('berita.isi', 'tidak-ada'))->assertNotFound();

        // Menjadikan draf lalu terbit lagi tidak memindahkan urutannya.
        app(UbahStatusBerita::class)->handle($this->operator, $lama, StatusBerita::Draf);
        app(UbahStatusBerita::class)->handle($this->operator, $lama, StatusBerita::Terbit);
        $this->get(route('berita.daftar'))->assertSeeInOrder(['Berita Baru', 'Berita Lama']);
    }

    public function test_landing_page_memuat_satu_utama_dan_tiga_judul(): void
    {
        foreach (range(1, 5) as $ke) {
            $this->berita(['judul' => "Kabar {$ke}"], terbit: true);
        }

        $this->assertSame(['Kabar 5', 'Kabar 4', 'Kabar 3', 'Kabar 2'], app(IsiSitus::class)->berita()->pluck('judul')->all());
    }

    public function test_operator_membuat_menerbitkan_dan_menghapus_dari_panel(): void
    {
        $this->actingAs($this->operator);

        Livewire::test(BuatBerita::class)
            ->fillForm(['judul' => 'Dari Panel', 'isi' => '<p>Halo.</p>', 'foto_sampul' => UploadedFile::fake()->image('s.jpg', 2000, 1000)])
            ->call('create')
            ->assertHasNoFormErrors();

        $berita = Berita::query()->where('judul', 'Dari Panel')->sole();
        $this->assertSame(StatusBerita::Draf, $berita->status);
        $sampul = $berita->foto_sampul;
        Storage::disk('public')->assertExists($sampul);

        // Menyimpan tanpa mengganti sampul mempertahankannya.
        Livewire::test(UbahBerita::class, ['record' => $berita->id])
            ->fillForm(['judul' => 'Dari Panel Diubah'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame($sampul, $berita->refresh()->foto_sampul);
        Storage::disk('public')->assertExists($sampul);

        Livewire::test(DaftarBerita::class)->callAction(TestAction::make('terbitkan')->table($berita));
        $this->assertSame(StatusBerita::Terbit, $berita->refresh()->status);

        Livewire::test(DaftarBerita::class)->callAction(TestAction::make('delete')->table($berita));
        $this->assertModelMissing($berita);
        Storage::disk('public')->assertMissing($sampul);

        foreach ([AksiLog::BeritaSimpan, AksiLog::BeritaTerbit, AksiLog::BeritaHapus] as $aksi) {
            $this->assertTrue(LogAktivitas::query()->where('aksi', $aksi->value)->exists(), $aksi->value);
        }
    }

    public function test_sampul_diganti_atau_dibuang_dan_lokasi_asing_diabaikan(): void
    {
        $berita = $this->berita(['foto_sampul' => UploadedFile::fake()->image('a.jpg')]);
        $pertama = $berita->foto_sampul;

        $berita = app(SimpanBerita::class)->handle($this->operator, ['judul' => 'A', 'isi' => '<p>a</p>', 'foto_sampul' => UploadedFile::fake()->image('b.jpg')], $berita);
        Storage::disk('public')->assertMissing($pertama);
        $kedua = $berita->foto_sampul;

        $berita = app(SimpanBerita::class)->handle($this->operator, ['judul' => 'A', 'isi' => '<p>a</p>', 'foto_sampul' => 'logo/punya-orang.png'], $berita);
        $this->assertNull($berita->foto_sampul);
        Storage::disk('public')->assertMissing($kedua);
    }

    public function test_galeri_diunggah_beberapa_sekaligus_dan_dihapus(): void
    {
        $this->actingAs($this->operator);

        Livewire::test(DaftarFotoGaleri::class)
            ->callAction('unggah', [
                'berkas' => [UploadedFile::fake()->image('a.jpg', 3000, 2000), UploadedFile::fake()->image('b.png')],
                'nama_kegiatan' => 'Manasik Haji',
            ])
            ->assertHasNoActionErrors();

        $this->assertSame(2, FotoGaleri::query()->where('nama_kegiatan', 'Manasik Haji')->count());
        $foto = FotoGaleri::query()->orderBy('id')->firstOrFail();
        $this->get('/')->assertSee('data-bagian="galeri"', false)->assertSee('Manasik Haji')->assertSee('/storage/'.$foto->berkas, false);

        Livewire::test(DaftarFotoGaleri::class)->callAction(TestAction::make('delete')->table($foto));
        $this->assertModelMissing($foto);
        Storage::disk('public')->assertMissing($foto->berkas);
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::GaleriHapus->value)->exists());
    }

    public function test_satu_foto_ditolak_membatalkan_semuanya(): void
    {
        $this->ditolak(fn () => app(UnggahFotoGaleri::class)->handle(
            $this->operator, [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->create('b.pdf', 5, 'application/pdf')], 'Senam',
        ));
        $this->ditolak(fn () => app(UnggahFotoGaleri::class)->handle($this->operator, [UploadedFile::fake()->image('a.jpg')], ' '));

        $this->assertSame(0, FotoGaleri::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_landing_page_memuat_dua_belas_foto_terbaru(): void
    {
        foreach (range(1, 14) as $ke) {
            $foto = new FotoGaleri([
                'berkas' => "foto_situs/{$ke}.jpg", 'ukuran' => 1, 'nama_kegiatan' => "Kegiatan {$ke}", 'diunggah_oleh_id' => $this->operator->id,
            ]);
            $foto->created_at = now()->subDays(14 - $ke);
            $foto->save();
        }

        $nama = array_column(app(IsiSitus::class)->galeri(), 'keterangan');
        $this->assertCount(12, $nama);
        $this->assertSame('Kegiatan 14', $nama[0]);
        $this->assertSame('Kegiatan 3', $nama[11]);
    }

    /**
     * Task 14.30: foto dari satu kali unggahan tetap berurutan seperti saat dipilih, dan unggahan yang lebih baru tampil lebih dulu.
     */
    public function test_galeri_diurutkan_menurut_waktu_unggah_dan_satu_unggahan_tetap_berurutan(): void
    {
        $unggah = app(UnggahFotoGaleri::class);

        $this->travelTo(now()->subDay());
        $unggah->handle($this->operator, [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')], 'Kemarin');
        $this->travelBack();
        $unggah->handle($this->operator, [UploadedFile::fake()->image('c.jpg'), UploadedFile::fake()->image('d.jpg')], 'Hari Ini');

        $urutan = FotoGaleri::query()->orderBy('id')->get();
        $this->assertCount(1, $urutan->where('nama_kegiatan', 'Hari Ini')->pluck('created_at')->unique());
        $this->assertSame(
            ['Hari Ini', 'Hari Ini', 'Kemarin', 'Kemarin'],
            array_column(app(IsiSitus::class)->galeri(), 'keterangan'),
        );
        $hariIni = $urutan->where('nama_kegiatan', 'Hari Ini')->pluck('berkas')->values();
        $this->assertSame($hariIni->map(fn (string $b): string => Storage::disk('public')->url($b))->all(), array_slice(array_column(app(IsiSitus::class)->galeri(), 'url'), 0, 2));
    }

    public function test_tabel_galeri_tidak_punya_isian_dan_kolom_tanggal_kegiatan(): void
    {
        $this->assertFalse(Schema::hasColumn('foto_galeri', 'tanggal_kegiatan'));
        $this->actingAs($this->operator);

        Livewire::test(DaftarFotoGaleri::class)
            ->assertTableColumnExists('created_at')
            ->assertTableColumnDoesNotExist('tanggal_kegiatan');
    }

    public function test_karya_anak_paling_banyak_empat_dan_dapat_dihapus(): void
    {
        $this->actingAs($this->operator);

        Livewire::test(IsiHalaman::class)
            ->callAction(TestAction::make('unggahKarya')->schemaComponent('karya', 'form'), ['berkas' => UploadedFile::fake()->image('k.png', 1200, 900)])
            ->assertHasNoActionErrors();

        foreach (range(2, 4) as $ke) {
            app(SimpanKaryaAnak::class)->tambah($this->operator, UploadedFile::fake()->image("k{$ke}.png"));
        }

        $this->ditolak(fn () => app(SimpanKaryaAnak::class)->tambah($this->operator, UploadedFile::fake()->image('k5.png')));
        $karya = app(Pengaturan::class)->ambil(KunciPengaturan::SitusKaryaAnak);
        $this->assertCount(4, $karya);
        $this->assertCount(4, Storage::disk('public')->allFiles());
        $this->assertStringEndsWith('.png', $karya[0]);
        $this->get('/')->assertSee('data-karya', false)->assertSee('/storage/'.$karya[0], false);

        Livewire::test(IsiHalaman::class)->callAction('hapusKarya', arguments: ['lokasi' => $karya[0]]);
        Storage::disk('public')->assertMissing($karya[0]);
        $this->assertSame(array_slice($karya, 1), app(Pengaturan::class)->ambil(KunciPengaturan::SitusKaryaAnak));
        $this->ditolak(fn () => app(SimpanKaryaAnak::class)->hapus($this->operator, $karya[0]));
    }

    public function test_bagian_berita_galeri_dan_karya_tidak_tampil_saat_kosong(): void
    {
        $this->berita(); // Draf tidak memunculkan bagian Berita.

        $this->get('/')->assertOk()
            ->assertDontSee('data-bagian="berita"', false)
            ->assertDontSee('data-bagian="galeri"', false)
            ->assertDontSee('data-karya', false);
        $this->get(route('berita.daftar'))->assertOk()->assertSee('Belum ada berita');
    }

    public function test_simpan_dan_terbitkan_ada_di_bawah_formulir_dan_hanya_untuk_draf(): void
    {
        $this->actingAs($this->operator);
        $berita = Berita::query()->create([
            'judul' => 'Berita Draf', 'slug' => 'berita-draf', 'isi' => '<p>Halo.</p>', 'status' => StatusBerita::Draf, 'dibuat_oleh_id' => $this->operator->id,
        ]);

        $uji = Livewire::test(UbahBerita::class, ['record' => $berita->id])
            ->assertDontSeeHtml('fi-header-actions-ctn')
            ->assertSee('Simpan dan Terbitkan');
        $halaman = $uji->instance();
        $this->assertInstanceOf(UbahBerita::class, $halaman);
        $this->assertSame([], $halaman->getCachedHeaderActions());

        $uji->callAction('terbitkan');
        $this->assertSame(StatusBerita::Terbit, $berita->refresh()->status);

        // Berita yang sudah terbit tidak menawarkan Simpan dan Terbitkan lagi.
        Livewire::test(UbahBerita::class, ['record' => $berita->id])->assertDontSee('Simpan dan Terbitkan');
    }
}
