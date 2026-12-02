<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\JenisToken;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\TokenAkun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Sesi (arsi 4) dan penghapusan tautan kedaluwarsa (arsi 3).
 */
class SesiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sesi_berakhir_setelah_2_jam_dan_disimpan_di_database(): void
    {
        $this->assertSame(120, config('session.lifetime'));
        $this->assertStringContainsString('SESSION_DRIVER=database', (string) file_get_contents(base_path('.env.example')));
        $this->assertStringContainsString('SESSION_LIFETIME=120', (string) file_get_contents(base_path('.env.example')));
    }

    public function test_akun_yang_dinonaktifkan_saat_masuk_dikeluarkan_dari_panel(): void
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->actingAs($akun)->get('/staf')->assertOk();

        $akun->forceFill(['status' => Akun::STATUS_NONAKTIF, 'nonaktif_karena' => Akun::NONAKTIF_MANUAL])->save();

        $this->get('/staf')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_akun_yang_dinonaktifkan_saat_masuk_dikeluarkan_dari_portal(): void
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->actingAs($akun)->get('/portal')->assertOk();

        $akun->forceFill(['status' => Akun::STATUS_NONAKTIF, 'nonaktif_karena' => Akun::NONAKTIF_OTOMATIS])->save();

        $this->get('/portal')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/login')->assertSee('Akun Anda tidak aktif lagi');
    }

    public function test_portal_menampilkan_tautan_panel_staf_untuk_akun_staf(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create())->get('/portal')->assertDontSee('Panel staf');
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create())->get('/portal')->assertSee('Panel staf');
    }

    public function test_hanya_tautan_kedaluwarsa_yang_dihapus(): void
    {
        $akun = Akun::factory()->belumAktif()->create();
        $akunLain = Akun::factory()->create();
        TokenAkun::buat($akun, JenisToken::Aktivasi);
        TokenAkun::buat($akunLain, JenisToken::GantiEmail, 'baru@contoh.test');
        DB::table('password_reset_tokens')->insert([
            ['email' => 'lama@contoh.test', 'token' => 'x', 'created_at' => now()->subHours(2)],
            ['email' => 'baru@contoh.test', 'token' => 'y', 'created_at' => now()],
        ]);

        $this->travel(2)->days();
        $this->artisan('telaga:hapus-tautan-kedaluwarsa')->assertSuccessful();

        $this->assertDatabaseHas('token_akun', ['akun_id' => $akun->id]);
        $this->assertDatabaseMissing('token_akun', ['akun_id' => $akunLain->id]);
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_penghapusan_tautan_dijadwalkan_harian(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('telaga:hapus-tautan-kedaluwarsa')->assertSuccessful();
    }
}
