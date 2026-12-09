<?php

namespace Tests\Feature\Beranda;

use App\Actions\Beranda\SimpanBerita;
use App\Actions\Beranda\UbahStatusBerita;
use App\Enums\Beranda\StatusBerita;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Perbaikan temuan uji kompatibilitas dan UI/UX Task 10.4 (docs/prompt/laporan-10.4.md).
 */
class PerbaikanUiKompatibilitasTest extends TestCase
{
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

    // T7: logo di halaman masuk berada di dalam landmark <header>, bukan di luar landmark.
    public function test_logo_halaman_masuk_berada_di_dalam_header(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<header[^>]*>\s*<a href="[^"]*" class="absolute left-4 top-4/', $html);
    }
}
