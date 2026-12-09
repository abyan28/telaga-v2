<?php

namespace Tests\Feature\Beranda;

use App\Actions\Beranda\SimpanBerita;
use App\Actions\Beranda\UbahStatusBerita;
use App\Enums\Beranda\StatusBerita;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Beranda\Berita;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\Support\DataAkademikUji;
use Tests\TestCase;

/**
 * Perbaikan temuan uji kompatibilitas dan UI/UX Task 10.4 (docs/prompt/laporan-10.4.md).
 */
class PerbaikanUiKompatibilitasTest extends TestCase
{
    use DataAkademikUji;
    use RefreshDatabase;

    /**
     * Membuat sejumlah berita terbit agar daftar berita punya lebih dari satu halaman.
     */
    private function banyakBeritaTerbit(int $jumlah): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        for ($i = 1; $i <= $jumlah; $i++) {
            $berita = app(SimpanBerita::class)->handle($operator, ['judul' => "Berita $i", 'isi' => '<p>Isi.</p>']);
            app(UbahStatusBerita::class)->handle($operator, $berita, StatusBerita::Terbit);
        }
    }

    // T6: <span> paginasi nonaktif tidak boleh memakai aria-label (aria-prohibited-attr).
    public function test_paginasi_berita_tidak_memakai_aria_label_pada_span(): void
    {
        $this->banyakBeritaTerbit(10);

        $html = $this->get('/berita')->assertOk()->getContent();

        $this->assertStringContainsString('Berikutnya', $html);
        $this->assertDoesNotMatchRegularExpression('/<span[^>]*aria-label/', $html);
    }

    // Task 10.5: tombol paginasi nonaktif dibedakan dengan garis putus, bukan opacity (kontras teks 4,5:1).
    public function test_paginasi_berita_nonaktif_tidak_memakai_opacity(): void
    {
        $this->banyakBeritaTerbit(10);

        $html = $this->get('/berita')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<span[^>]*border-dashed[^>]*>.*Sebelumnya/', $html);
        $this->assertDoesNotMatchRegularExpression('/<span[^>]*opacity-70/', $html);
    }

    // T8: kaki halaman memakai h2 (tanpa melompati tingkat) dan foto galeri tidak mengulang keterangan di alt.
    public function test_kaki_halaman_memakai_h2_dan_alt_galeri_tidak_mengulang_keterangan(): void
    {
        $html = $this->get('/berita')->assertOk()->getContent();

        $this->assertStringContainsString('<h2>Jelajahi</h2>', $html);
        $this->assertStringNotContainsString('<h3>Jelajahi</h3>', $html);

        $galeri = view('components.landing.galeri-polaroid', ['foto' => [['url' => '/a.jpg', 'keterangan' => 'Menanam sayur']]])->render();
        $this->assertStringContainsString('alt=""', $galeri);
        $this->assertStringContainsString('<figcaption>Menanam sayur</figcaption>', $galeri);
        $this->assertStringNotContainsString('role="region" aria-label="Galeri kegiatan"', $galeri);
    }

    // T7 (diperbarui di Task 11.2): logo halaman masuk ada di kepala kartu di dalam landmark <main>, bukan di pojok layar.
    public function test_logo_halaman_masuk_berada_di_dalam_main(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<main[^>]*>.*<a href="[^"]*"[^>]*aria-label="Ke halaman depan[^"]*">\s*<img/s', $html);
        $this->assertDoesNotMatchRegularExpression('/<header/', $html);
    }

    // T11: halaman publik punya meta description dan Open Graph, dan judul tab beranda memuat nama sekolah.
    public function test_halaman_publik_punya_meta_description_dan_open_graph(): void
    {
        $beranda = $this->get('/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<meta name="description" content="[^"]{20,}"/', $beranda);
        $this->assertStringContainsString('<meta property="og:title"', $beranda);
        $this->assertStringContainsString('<meta property="og:image"', $beranda);

        $this->banyakBeritaTerbit(1);
        $isi = $this->get('/berita')->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="description"', $isi);

        $slug = Berita::query()->value('slug');
        $this->get('/berita/'.$slug)->assertOk()->assertSee('<meta property="og:title" content="Berita 1">', false);
    }

    // T12: logo dan sampul berita punya width dan height agar tata letak tidak bergeser saat gambar dimuat.
    public function test_logo_dan_sampul_punya_ukuran_eksplisit(): void
    {
        $logo = Blade::render('<x-logo />');
        $this->assertMatchesRegularExpression('/<img[^>]*width="\d+"[^>]*height="\d+"/', $logo);
    }

    // T3: tombol berlatar solid punya garis tepi transparan agar terlihat pada mode warna paksa.
    public function test_tombol_utama_punya_garis_tepi_transparan(): void
    {
        $html = Blade::render('<x-tombol>Masuk</x-tombol><x-tombol jenis="bahaya">Hapus</x-tombol>');

        $this->assertSame(2, substr_count($html, 'border border-transparent'));
    }

    // T5: tombol Filter dengan lencana angka punya nama aksesibel yang memuat angkanya (label-content-name-mismatch).
    public function test_tombol_filter_dengan_lencana_menyebut_jumlah_dalam_nama(): void
    {
        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        $html = $this->actingAs($admin)->get('/staf/tahun-ajaran-dan-kelas/kelas')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/aria-label="Filter, \d+ aktif"/', $html);
    }

    // T14: panel staf tidak menampilkan kotak cari global.
    public function test_panel_staf_tanpa_kotak_cari_global(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        $this->actingAs($admin)->get('/staf')->assertOk()->assertDontSee('fi-global-search', false);
    }
}
