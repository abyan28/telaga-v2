<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman formulir panjang yang bagiannya menjadi tab (Task 11.8): Pengaturan (7 bagian) dan Isi Halaman landing
 * (13 bagian), dengan tab diingat di alamat halaman dan tab yang berisi isian tak valid dibuka otomatis.
 */
class TabFormulirHalamanTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengaturan_bagiannya_menjadi_tujuh_tab(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())
            ->get('/staf/pengaturan')
            ->assertOk()
            ->assertSee('telaga-profil-tab', false)
            ->assertSeeInOrder(['Identitas Aplikasi dan Sekolah', 'Kontak Sekolah', 'Surat dan Penanda Tangan', 'Keuangan', 'Kelas dan PPDB', 'Hari Sekolah dan Rapor', 'Email'])
            // Keterangan bagian tampil di dalam tab.
            ->assertSee('Tampil di bagian atas layar, judul halaman, kaki halaman, dan surat.');
    }

    public function test_isi_halaman_bagiannya_menjadi_tiga_belas_tab(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create())
            ->get('/staf/isi-halaman')
            ->assertOk()
            ->assertSee('telaga-profil-tab', false)
            ->assertSeeInOrder(['Pembuka', 'Foto Pembuka', 'Karya Anak', 'Fakta Sekolah', 'Profil', 'Program Kelas', 'Kegiatan Belajar', 'Sehari di Sekolah', 'Pembiasaan Islami', 'Fasilitas', 'Info PPDB', 'Kontak', 'Judul Lain']);
    }

    public function test_isian_tak_valid_di_tab_tersembunyi_membuka_tab_itu(): void
    {
        $js = (string) file_get_contents(resource_path('js/validasi.js'));

        $this->assertStringContainsString("addEventListener(\n    'invalid'", $js);
        $this->assertStringContainsString('[role="tabpanel"]', $js);
        $this->assertStringContainsString('aria-labelledby', $js);
    }
}
