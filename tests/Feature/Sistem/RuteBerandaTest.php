<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Rute di kanan kartu judul selalu diawali "Beranda" (T5 uji akhir).
 */
class RuteBerandaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function halaman(): array
    {
        return [
            'pengaturan' => ['/staf/pengaturan'],
            'profil' => ['/staf/profil'],
            'impor murid' => ['/staf/impor-murid'],
            'tambah murid' => ['/staf/murid/tambah'],
        ];
    }

    #[DataProvider('halaman')]
    public function test_rute_halaman_staf_diawali_beranda(string $alamat): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create());

        $html = $this->get($alamat)->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/fi-breadcrumbs.*?Beranda/s', (string) $html);
        $this->assertSame(1, preg_match('/<nav[^>]*fi-breadcrumbs.*?<\/nav>/s', (string) $html, $nav));
        $this->assertStringContainsString('Beranda', strip_tags($nav[0]));
    }
}
