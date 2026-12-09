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
}
