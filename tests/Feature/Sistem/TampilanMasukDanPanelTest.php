<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Kerangka tampilan Task 1.10: latar gradien halaman masuk dan sejenisnya, serta sakelar mode di panel staf.
 */
class TampilanMasukDanPanelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function halamanSejenisMasuk(): array
    {
        return [
            'Masuk' => ['/login'],
            'Lupa Kata Sandi' => ['/lupa-kata-sandi'],
            'Buat Kata Sandi Baru' => ['/atur-ulang-kata-sandi/token-apa-saja'],
            'Aktivasi Akun' => ['/aktivasi/token-apa-saja'],
            'Konfirmasi Email' => ['/konfirmasi-email/token-apa-saja'],
        ];
    }

    #[DataProvider('halamanSejenisMasuk')]
    public function test_halaman_sejenis_masuk_berlatar_gradien_dengan_sakelar_mode(string $alamat): void
    {
        $this->get($alamat)
            ->assertOk()
            ->assertSee('latar-masuk', false)
            ->assertSee('data-gradien', false)
            ->assertSee('aria-label="Mode gelap"', false)
            ->assertSee('kartu-kaca', false);
    }

    public function test_halaman_masuk_tetap_berisi_formulir(): void
    {
        $this->get('/login')
            ->assertSee('Email atau Username')
            ->assertSee('Kata Sandi')
            ->assertSee('Lupa Kata Sandi?');
    }

    /**
     * `scrollbar-gutter: stable` di html menyisakan pita kosong selebar bilah gulir di tepi kanan latar gradien,
     * padahal halaman masuk tidak digulir (temuan setelah gerbang 2.8). Tampilan tidak dites di peramban, jadi
     * aturan CSS-nya dijaga di sini.
     */
    public function test_latar_gradien_halaman_masuk_tanpa_ruang_bilah_gulir_di_tepi_kanan(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        $this->assertMatchesRegularExpression('/html:has\(\.latar-masuk\)\s*\{[^}]*scrollbar-gutter:\s*auto;/', $css);
    }

    public function test_kontrol_bawaan_peramban_mengikuti_mode_situs_bukan_mode_sistem_operasi(): void
    {
        // Tanpa ini, kotak centang, bilah gulir, dan pemilih bulan tampil gelap di halaman terang saat sistem operasi bermode gelap.
        $css = (string) file_get_contents(resource_path('css/telaga/token.css'));

        $this->assertMatchesRegularExpression('/:root\s*\{[^}]*color-scheme:\s*light;/', $css);
        $this->assertMatchesRegularExpression('/\.dark\s*\{[^}]*color-scheme:\s*dark;/', $css);
    }

    public function test_bilah_gulir_sidebar_tipis_tanpa_jalur_dan_hanya_tampil_saat_disentuh(): void
    {
        // Meniru SimpleBar di demo shadcn: tanpa panah, jalur menyatu dengan sidebar, pegangan muncul saat sidebar disentuh.
        $css = (string) file_get_contents(resource_path('css/filament/staf/theme.css'));

        $this->assertMatchesRegularExpression('/\.fi-sidebar-nav\s*\{[^}]*scrollbar-width:\s*thin;[^}]*scrollbar-color:\s*transparent transparent;/', $css);
        $this->assertMatchesRegularExpression('/\.fi-sidebar-nav:hover[^{]*\{[^}]*scrollbar-color:[^;]*transparent;/', $css);
    }

    public function test_panel_staf_punya_satu_sakelar_mode_di_bilah_atas(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())
            ->get('/staf')
            ->assertOk()
            ->assertSee('telaga-sakelar-mode', false)
            ->assertSee('aria-label="Mode Gelap"', false)
            // Tiga pilihan bawaan Filament di menu akun dimatikan.
            ->assertDontSee('fi-theme-switcher', false);
    }

    public function test_panel_staf_memakai_kerangka_inset_tanpa_bilah_atas_bawaan(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())
            ->get('/staf')
            ->assertOk()
            // Bilah atas bawaan Filament mati; bilah atas buatan sendiri ada di dalam kartu isi.
            ->assertDontSee('fi-topbar', false)
            ->assertSee('telaga-bilah-atas', false)
            // Menu akun tetap di bilah atas di samping lonceng, bukan di kaki sidebar.
            ->assertSee('fi-user-menu', false)
            ->assertDontSee('fi-sidebar-footer', false);
    }

    public function test_panel_staf_berjalan_dalam_mode_spa(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())
            ->get('/staf')
            ->assertOk()
            ->assertSee('wire:navigate', false);
    }

    public function test_daftar_tabel_lebar_berkolom_aksi_berjudul_dan_menu_tiga_titik(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())
            ->get('/staf/manajemen-akun')
            ->assertOk()
            // Kolom aksi berjudul "Aksi"; tabel lebar dengan banyak aksi memakai menu tiga titik.
            ->assertSeeInOrder(['Login Terakhir', 'Aksi'])
            ->assertSee('Aksi Lainnya', false);
    }

    public function test_logo_ra_sementara_dan_favicon_terpasang_di_halaman_masuk(): void
    {
        foreach (['images/logo-ra.png', 'favicon.ico', 'favicon-32.png', 'apple-touch-icon.png'] as $berkas) {
            $this->assertFileExists(public_path($berkas));
        }

        $this->get('/login')
            ->assertOk()
            ->assertSee('rel="icon"', false)
            ->assertSee('favicon.ico', false)
            ->assertSee('images/logo-ra.png', false);
    }

    public function test_panel_staf_memuat_logo_ikon_sidebar_ciut_dan_sorotan_menu(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())
            ->get('/staf')
            ->assertOk()
            ->assertSee('telaga-merek', false)
            ->assertSee('telaga-logo-ciut', false)
            ->assertSee('images/logo-ra.png', false)
            ->assertSee('favicon.ico', false)
            ->assertSee('sidebar-geser', false);
    }

    public function test_sub_halaman_kelompok_menjadi_tab_di_bawah_judul(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())
            ->get('/staf/tahun-ajaran-dan-kelas/tahun-ajaran')
            ->assertOk()
            ->assertSee('fi-page-has-sub-navigation-top', false)
            ->assertSee('fi-page-sub-navigation-tabs', false)
            ->assertSee('Penugasan Guru');
    }

    /**
     * Temuan cek ulang 4.7 (U2): `.fi-icon-btn` Filament bermargin -8 px, sehingga area sentuh sakelar mode masih
     * berimpitan dengan lonceng meski jaraknya 8 px. Tombol ikon di sisi kanan bilah atas tidak bermargin negatif.
     */
    public function test_tombol_ikon_kanan_bilah_atas_tanpa_margin_negatif(): void
    {
        $tema = (string) file_get_contents(resource_path('css/filament/staf/theme.css'));

        $this->assertMatchesRegularExpression('/\.telaga-bilah-atas-kanan \.telaga-tombol-ikon\s*\{[^}]*margin:\s*0;/', $tema);
    }

    /**
     * Temuan gerbang 3.11 (T5): ikon tombol utama memakai variabel warna teks Filament (--text), jadi variabel itu
     * ditimpa agar ikon putih seperti hurufnya (gelap: hijau tua seperti hurufnya).
     */
    public function test_ikon_tombol_utama_sewarna_dengan_hurufnya(): void
    {
        $tema = (string) file_get_contents(resource_path('css/filament/staf/theme.css'));

        $this->assertMatchesRegularExpression('/\.fi-btn\.fi-color-primary:not\(\.fi-outlined\)\s*\{[^}]*--text:\s*white;[^}]*--hover-text:\s*white;[^}]*--dark-text:\s*#0b1f1c;[^}]*--dark-hover-text:\s*#0b1f1c;/', $tema);
    }
}
