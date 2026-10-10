<?php

namespace Tests\Feature\Auth;

use App\Models\Pengguna;
use App\Services\Auth\AkunService;
use App\Support\Rbac\RoleBawaan;
use Database\Seeders\PengaturanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PengaturanSeeder::class);
    }

    public function test_halaman_login_tampil(): void
    {
        $this->get(route('login'))->assertOk();
    }

    public function test_login_berhasil_mencatat_waktu_dan_audit(): void
    {
        $user = Pengguna::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->refresh()->terakhir_login_at);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'login', 'hasil' => 'berhasil', 'id_pengguna' => $user->id_pengguna]);
    }

    public function test_sesi_diregenerasi_setelah_login(): void
    {
        $user = Pengguna::factory()->create();
        $this->get(route('login'));
        $sebelum = session()->getId();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        $this->assertNotSame($sebelum, session()->getId());
    }

    public function test_email_tidak_dikenal_dan_kata_sandi_salah_memberi_pesan_yang_sama(): void
    {
        $user = Pengguna::factory()->create();

        $a = $this->from(route('login'))->post(route('login.store'), ['email' => $user->email, 'password' => 'salah']);
        $b = $this->from(route('login'))->post(route('login.store'), ['email' => 'tidak-ada@example.com', 'password' => 'salah']);

        $a->assertSessionHasErrors('email');
        $b->assertSessionHasErrors('email');
        $this->assertSame(session('errors')->get('email'), session('errors')->get('email'));
        $this->assertSame(
            $a->getSession()->get('errors')->get('email'),
            $b->getSession()->get('errors')->get('email'),
        );
        $this->assertGuest();
    }

    public function test_login_dibatasi_setelah_lima_kegagalan(): void
    {
        RateLimiter::clear('x');
        $user = Pengguna::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'salah']);
        }

        $respons = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        $respons->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_akun_belum_terverifikasi_tidak_bisa_login_dan_diarahkan_ke_verifikasi(): void
    {
        Queue::fake();
        $user = Pengguna::factory()->unverified()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('verification.notice'));

        $this->assertGuest();
        $this->assertDatabaseHas('kode_verifikasi', ['id_pengguna' => $user->id_pengguna, 'tujuan' => 'verifikasi_email']);
    }

    public function test_halaman_dilindungi_menolak_akun_belum_terverifikasi_yang_login_via_sesi(): void
    {
        $user = Pengguna::factory()->unverified()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    }

    public function test_akun_ditangguhkan_atau_dinonaktifkan_tidak_bisa_login(): void
    {
        foreach ([Pengguna::STATUS_DITANGGUHKAN, Pengguna::STATUS_DINONAKTIFKAN] as $status) {
            $user = Pengguna::factory()->status($status)->create();

            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
                ->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_penangguhan_memutus_sesi_yang_sedang_berjalan(): void
    {
        $admin = Pengguna::factory()->denganRole(RoleBawaan::ADMIN_UTAMA)->create();
        $korban = Pengguna::factory()->create();

        $this->actingAs($korban)->get(route('dashboard'))->assertOk();

        app(AkunService::class)->ubahStatus($korban, Pengguna::STATUS_DITANGGUHKAN, $admin, 'uji');

        $this->actingAs($korban->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('audit_log', ['aksi' => 'akun.ubah_status', 'objek_id' => (string) $korban->id_pengguna]);
    }

    public function test_penangguhan_menghapus_sesi_tersimpan_di_database(): void
    {
        config(['session.driver' => 'database']);
        $admin = Pengguna::factory()->create();
        $korban = Pengguna::factory()->create();
        DB::table('sessions')->insert([
            ['id' => 's1', 'user_id' => $korban->id_pengguna, 'payload' => 'x', 'last_activity' => time()],
            ['id' => 's2', 'user_id' => $admin->id_pengguna, 'payload' => 'x', 'last_activity' => time()],
        ]);

        app(AkunService::class)->ubahStatus($korban, Pengguna::STATUS_DINONAKTIFKAN, $admin);

        $this->assertDatabaseMissing('sessions', ['id' => 's1']);
        $this->assertDatabaseHas('sessions', ['id' => 's2']);
    }

    public function test_logout_membatalkan_sesi(): void
    {
        $user = Pengguna::factory()->create();

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_konfirmasi_kata_sandi(): void
    {
        $user = Pengguna::factory()->create();

        $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'salah'])->assertSessionHasErrors('password');
        $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'password'])->assertSessionHasNoErrors();
    }

    public function test_tamu_tidak_bisa_mengakses_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }
}
