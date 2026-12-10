<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Sistem\EmailGagal\Pages\ListEmailGagal;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Perbaikan tampilan panel staf Task 11.4: pemulihan CSS yang terpotong, jarak menu, ikon tabel kosong, kotak unggah,
 * dan kepala kartu berikon. Tampilan dilihat lewat Playwright; di sini dijaga aturan dan sambungannya.
 */
class PerbaikanCssPanelTest extends TestCase
{
    use RefreshDatabase;

    private function tema(): string
    {
        return (string) file_get_contents(resource_path('css/filament/staf/theme.css'));
    }

    public function test_penanda_kelengkapan_css_menjadi_aturan_paling_akhir_di_tema(): void
    {
        $this->assertMatchesRegularExpression('/:root\s*\{\s*--telaga-css-lengkap:\s*1;\s*\}\s*$/', $this->tema());
    }

    public function test_skrip_pemulihan_css_membaca_penanda_dan_dipasang_di_panel_dan_build(): void
    {
        $skrip = (string) file_get_contents(resource_path('js/pulih-css.js'));
        $this->assertStringContainsString('--telaga-css-lengkap', $skrip);
        $this->assertStringContainsString('livewire:navigated', $skrip);

        $this->assertStringContainsString('resources/js/pulih-css.js', (string) file_get_contents(base_path('vite.config.js')));
        $this->assertStringContainsString('resources/js/pulih-css.js', (string) file_get_contents(app_path('Providers/Filament/StafPanelProvider.php')));
    }

    public function test_jarak_antar_menu_utama_sidebar_dirapatkan(): void
    {
        $this->assertMatchesRegularExpression('/\.fi-sidebar-nav-groups\s*\{[^}]*row-gap:\s*0\.75rem;/', $this->tema());
    }

    public function test_kotak_unggah_berkas_panel_berikon(): void
    {
        $this->assertMatchesRegularExpression('/\.fi-fo-file-upload \.filepond--drop-label label::before\s*\{[^}]*mask:/', $this->tema());
        $this->assertStringContainsString('--telaga-ikon-unggah', $this->tema());
    }

    public function test_kepala_kartu_berikon_menaruh_ikon_di_tengah_dan_menyejajarkan_judul_dengan_keterangan(): void
    {
        $tema = $this->tema();

        $this->assertMatchesRegularExpression('/\.fi-section-header:has\(> \.fi-icon\)\s*\{[^}]*display:\s*grid;/', $tema);
        $this->assertMatchesRegularExpression('/\.fi-section-header-description\s*\{[^}]*grid-column:\s*2 \/ -1;/', $tema);
        $this->assertMatchesRegularExpression('/\.fi-section-header:has\(> \.fi-icon\) > \.fi-icon\s*\{[^}]*grid-row:\s*1 \/ span 2;[^}]*align-self:\s*center;/', $tema);
        $this->assertMatchesRegularExpression('/\.fi-input\s*\{[^}]*padding-inline:\s*0\.75rem;/', $tema);
    }

    /**
     * Pembungkus tombol aksi tidak lagi ikut membagi sisa ruang dengan pengisi bilah alat (jarak ke ikon unduh dulu terlalu jauh), Task 11.5.
     */
    public function test_tombol_aksi_bilah_alat_rapat_dengan_ikon_di_sebelahnya(): void
    {
        $this->assertMatchesRegularExpression('/\.telaga-dt-tambah\s*\{[^}]*margin-inline-start:\s*auto;/', $this->tema());
        $this->assertDoesNotMatchRegularExpression('/\.telaga-dt-tambah\s*\{[^}]*flex-grow:\s*1;/', $this->tema());
    }

    /**
     * Ikon cari yang diklik melebar ke kiri sebagai lapisan di atas bilah alat, bukan mendorong tombol di kanannya, Task 11.5.
     */
    public function test_ikon_cari_melebar_ke_kiri_tanpa_mendorong_tombol_di_kanannya(): void
    {
        $tema = $this->tema();

        $this->assertMatchesRegularExpression("/data-mode='ikon'\]\) \.fi-ta-search-field\s*\{[^}]*position:\s*relative;[^}]*width:\s*2\.25rem;/", $tema);
        $this->assertMatchesRegularExpression("/data-mode='ikon'\]\) \.fi-ta-search-field \.fi-input-wrp\s*\{[^}]*position:\s*absolute;[^}]*inset-inline-end:\s*0;/", $tema);
    }

    public function test_tabel_kosong_memakai_ikon_kotak_masuk_bukan_silang(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create());

        $halaman = Livewire::test(ListEmailGagal::class)->instance();
        $this->assertInstanceOf(ListEmailGagal::class, $halaman);

        $this->assertSame('lucide-inbox', $halaman->getTable()->getEmptyStateIcon());
    }
}
