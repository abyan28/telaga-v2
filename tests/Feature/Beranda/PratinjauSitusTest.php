<?php

namespace Tests\Feature\Beranda;

use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Beranda\IsiHalaman;
use App\Filament\Resources\Beranda\Berita\Pages\BuatBerita;
use App\Models\Beranda\Berita;
use App\Models\Sistem\Akun;
use App\Support\Beranda\PratinjauSitus;
use App\Support\Pengaturan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Panel Pratinjau di Isi Halaman dan Berita (Task 12.21): memakai isian yang belum disimpan dan tidak menyimpan apa pun.
 */
class PratinjauSitusTest extends TestCase
{
    use RefreshDatabase;

    private Akun $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->actingAs($this->operator);
    }

    public function test_pratinjau_memakai_ketikan_yang_belum_disimpan_dan_pengunjung_melihat_isi_tersimpan(): void
    {
        $halaman = Livewire::test(IsiHalaman::class)->fillForm([
            'situs_profil' => 'Profil yang masih diketik.',
            'situs_misi' => [['teks' => 'Misi draf']],
            'situs_fakta' => [['nilai' => '2002', 'keterangan' => 'berdiri sejak']],
        ])->instance();

        $this->assertInstanceOf(IsiHalaman::class, $halaman);
        $html = $halaman->htmlPratinjau();

        $this->assertStringContainsString('Profil yang masih diketik.', $html);
        $this->assertStringContainsString('Misi draf', $html);
        $this->assertStringContainsString('berdiri sejak', $html);
        $this->assertStringContainsString('data-pratinjau', $html);
        $this->assertStringNotContainsString('<script', $html);

        $this->assertNull(app(Pengaturan::class)->tersimpan(KunciPengaturan::SitusProfil));
        $this->get('/')->assertOk()->assertDontSee('Profil yang masih diketik.')->assertDontSee('data-pratinjau', false);
    }

    public function test_bagian_kosong_ditandai_hanya_di_pratinjau(): void
    {
        $html = app(PratinjauSitus::class)->landing([]);

        $this->assertStringContainsString('Belum tampil karena belum diisi.', $html);
        $this->assertStringContainsString('data-bagian="fasilitas"', $html);
        $this->assertStringContainsString('Fakta sekolah: belum tampil karena belum diisi.', $html);
        $this->get('/')->assertOk()->assertDontSee('belum tampil', false)->assertDontSee('Belum tampil');
    }

    public function test_baris_yang_belum_lengkap_tetap_dapat_digambar(): void
    {
        $html = app(PratinjauSitus::class)->landing([
            'situs_kegiatan' => [['ikon' => null, 'judul' => 'Menanam', 'keterangan' => null]],
            'situs_pembiasaan' => [['gambar' => null, 'judul' => 'Memberi salam']],
            'situs_fasilitas' => [['gambar' => null, 'nama' => 'Ruang baca']],
            'situs_jadwal_harian' => [['jam' => null, 'kegiatan' => 'Ikrar pagi']],
            'situs_program_kelas' => [['nama' => null, 'usia' => 'Usia 4 tahun']],
            'kontak_whatsapp' => '026712345678',
            'titik_peta' => ['lintang' => '-6.3', 'bujur' => null],
        ]);

        foreach (['Menanam', 'Memberi salam', 'Ruang baca', 'Ikrar pagi', 'Usia 4 tahun', '0267-1234-5678', 'Peta Google Maps tampil di situs.'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
    }

    public function test_pratinjau_berita_memakai_ketikan_dan_tidak_menyimpan(): void
    {
        $halaman = Livewire::test(BuatBerita::class)->fillForm([
            'judul' => 'Panen sayur di kebun sekolah',
            'isi' => '<p>Anak memetik bayam.</p><script>alert(1)</script>',
        ])->instance();

        $this->assertInstanceOf(BuatBerita::class, $halaman);
        $html = $halaman->htmlPratinjau();

        $this->assertStringContainsString('Panen sayur di kebun sekolah', $html);
        $this->assertStringContainsString('Anak memetik bayam.', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
        $this->assertSame(0, Berita::query()->count());
    }

    public function test_pratinjau_ditolak_tanpa_izin_situs(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create());

        $this->expectException(AuthorizationException::class);
        app(PratinjauSitus::class)->landing([]);
    }

    public function test_pratinjau_berita_ditolak_tanpa_izin_situs(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create());

        $this->expectException(AuthorizationException::class);
        app(PratinjauSitus::class)->berita('Judul', '<p>Isi</p>', null);
    }
}
