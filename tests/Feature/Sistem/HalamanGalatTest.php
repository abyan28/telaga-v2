<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Halaman galat (403, 404, dan lainnya) berbahasa Indonesia dan memberi jalan kembali (docs/ui-ux.md bagian 3).
 */
class HalamanGalatTest extends TestCase
{
    use RefreshDatabase;

    public function test_akses_ditolak_berbahasa_indonesia(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create());

        $this->get('/staf')
            ->assertForbidden()
            ->assertSee('Akses ditolak')
            ->assertSee('Kembali ke halaman awal')
            ->assertDontSee('Forbidden');
    }

    public function test_halaman_tidak_ditemukan_berbahasa_indonesia(): void
    {
        $this->get('/alamat-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Kembali ke halaman awal')
            ->assertDontSee('Not Found');
    }

    public function test_pesan_izin_dari_policy_diterjemahkan(): void
    {
        $this->assertSame('Anda tidak punya izin untuk tindakan ini.', __('This action is unauthorized.'));
    }

    public function test_halaman_galat_lain_berbahasa_indonesia(): void
    {
        Route::get('/uji-galat/{kode}', fn (int $kode) => abort($kode));

        foreach ([419 => 'Sesi berakhir', 429 => 'Terlalu banyak permintaan', 500 => 'Terjadi kesalahan', 503 => 'Sedang dalam perawatan'] as $kode => $judul) {
            $this->get("/uji-galat/{$kode}")->assertStatus($kode)->assertSee($judul);
        }
    }
}
