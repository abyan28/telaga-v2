<?php

namespace Tests\Feature\Beranda;

use App\Actions\Beranda\SusunBeranda;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Support\Beranda\BerandaAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Beranda panel staf per peran (spec 1.8, ui 7): bagian dari penyedia setiap peran yang dipegang akun.
 */
class BerandaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Mencatat email yang tetap gagal terkirim, sebanyak $jumlah.
     */
    private function gagalkanEmail(int $jumlah): void
    {
        for ($i = 0; $i < $jumlah; $i++) {
            DB::table('failed_jobs')->insert([
                'uuid' => "uuid-email-{$i}",
                'connection' => 'database',
                'queue' => 'penting',
                'payload' => '{"displayName":"Illuminate\\\\Notifications\\\\SendQueuedNotifications"}',
                'exception' => 'RuntimeException: gagal',
                'failed_at' => now(),
            ]);
        }
    }

    public function test_beranda_admin_menampilkan_jumlah_email_gagal_dan_akun_staf_belum_aktif(): void
    {
        $this->gagalkanEmail(3);
        Akun::factory()->belumAktif()->berperan(PeranBawaan::Guru)->count(2)->create();
        // Wali yang belum aktif bukan akun staf, jadi tidak dihitung.
        Akun::factory()->belumAktif()->berperan(PeranBawaan::Wali)->create();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create());

        $respons = $this->get('/staf')->assertOk();

        $respons->assertSee('Email gagal terkirim')->assertSee('Akun staf belum aktif');
        $bagian = app(SusunBeranda::class)->handle(auth()->user());
        $this->assertCount(1, $bagian);
        $this->assertSame('Admin', $bagian[0]->judul);
        $this->assertSame([3, 2], array_map(fn ($butir) => $butir->jumlah, $bagian[0]->butir));
        $this->assertStringContainsString('/staf/email-gagal', (string) $bagian[0]->butir[0]->url);
        $this->assertStringContainsString('/staf/manajemen-akun', (string) $bagian[0]->butir[1]->url);
    }

    public function test_tautan_akun_belum_aktif_membuka_daftar_yang_sudah_tersaring(): void
    {
        Akun::factory()->belumAktif()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Belum Aktif']);
        Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Sudah Aktif']);
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create(['nama' => 'Admin Uji']));

        $url = app(SusunBeranda::class)->handle(auth()->user())[0]->butir[1]->url;

        $this->get((string) $url)->assertOk()->assertSee('Bu Belum Aktif')->assertDontSee('Bu Sudah Aktif');
    }

    public function test_jumlah_nol_tetap_tampil_untuk_admin(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create());

        $bagian = app(SusunBeranda::class)->handle(auth()->user());

        $this->assertSame([0, 0], array_map(fn ($butir) => $butir->jumlah, $bagian[0]->butir));
    }

    /**
     * @return array<string, array{PeranBawaan}>
     */
    public static function perananTanpaPenyedia(): array
    {
        return [
            'Operator' => [PeranBawaan::Operator],
            'Kepala RA' => [PeranBawaan::KepalaRa],
            'Bendahara' => [PeranBawaan::Bendahara],
            'Guru' => [PeranBawaan::Guru],
        ];
    }

    #[DataProvider('perananTanpaPenyedia')]
    public function test_peran_tanpa_penyedia_mendapat_sapaan_tanpa_angka_palsu(PeranBawaan $peran): void
    {
        $this->gagalkanEmail(2);
        $this->actingAs(Akun::factory()->berperan($peran)->create());

        $this->get('/staf')->assertOk()
            ->assertSee('Selamat datang')
            ->assertDontSee('Email gagal terkirim')
            ->assertDontSee('Akun staf belum aktif');
        $this->assertSame([], app(SusunBeranda::class)->handle(auth()->user()));
    }

    public function test_akun_berperan_ganda_mendapat_bagian_perannya_yang_punya_penyedia(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin, PeranBawaan::Guru)->create());

        $bagian = app(SusunBeranda::class)->handle(auth()->user());

        $this->assertSame(['Admin'], array_map(fn ($b) => $b->judul, $bagian));
        $this->get('/staf')->assertOk()->assertSee('Email gagal terkirim')->assertDontSee('Selamat datang');
    }

    public function test_butir_yang_izinnya_tidak_dipegang_disembunyikan(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        Gate::before(fn (Akun $akun, string $izin) => $izin === 'email_gagal.kelola' ? false : null);

        $bagian = app(BerandaAdmin::class)->bagian($admin);

        $this->assertNotNull($bagian);
        $this->assertSame(['Akun staf belum aktif'], array_map(fn ($butir) => $butir->label, $bagian->butir));

        Gate::before(fn (Akun $akun, string $izin) => in_array($izin, ['email_gagal.kelola', 'akun_staf.kelola'], true) ? false : null);

        $this->assertNull(app(BerandaAdmin::class)->bagian($admin));
    }

    public function test_penyedia_terdaftar_dan_perannya_jelas(): void
    {
        $this->assertContains(BerandaAdmin::class, SusunBeranda::PENYEDIA);
        $this->assertSame(PeranBawaan::Admin, app(BerandaAdmin::class)->peran());
    }
}
