<?php

namespace Tests\Feature\Auth;

use App\Jobs\KirimEmailJob;
use App\Models\Pengguna;
use App\Models\TokenResetKataSandi;
use App\Services\Auth\OtpService;
use Database\Seeders\PengaturanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PemulihanKataSandiTest extends TestCase
{
    use RefreshDatabase;

    private const BARU = 'kata-sandi-baru-456';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PengaturanSeeder::class);
        Queue::fake();
    }

    private function kodeTerakhir(): string
    {
        return Queue::pushed(KirimEmailJob::class)->last()->mailable->kode;
    }

    private function mintaKode(string $email)
    {
        return $this->post(route('password.email'), ['email' => $email]);
    }

    public function test_respons_sama_untuk_email_terdaftar_dan_tidak_terdaftar(): void
    {
        $user = Pengguna::factory()->create();

        $a = $this->mintaKode($user->email);
        $b = $this->mintaKode('tidak-ada@example.com');

        $this->assertSame($a->headers->get('Location'), $b->headers->get('Location'));
        $a->assertSessionHasNoErrors();
        $b->assertSessionHasNoErrors();
        Queue::assertPushed(KirimEmailJob::class, 1);
    }

    public function test_alur_penuh_otp_token_lalu_kata_sandi_baru(): void
    {
        $user = Pengguna::factory()->create();
        $this->mintaKode($user->email);

        $this->post(route('password.kode.verifikasi'), ['kode' => $this->kodeTerakhir()])
            ->assertRedirect(route('password.reset'));

        $this->withoutVite()->get(route('password.reset'))->assertOk();

        $this->post(route('password.update'), ['password' => self::BARU, 'password_confirmation' => self::BARU])
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check(self::BARU, $user->refresh()->kata_sandi));
        $this->assertDatabaseHas('audit_log', ['aksi' => 'akun.reset_kata_sandi']);
    }

    public function test_token_sekali_pakai(): void
    {
        $user = Pengguna::factory()->create();
        $this->mintaKode($user->email);
        $this->post(route('password.kode.verifikasi'), ['kode' => $this->kodeTerakhir()]);
        $token = session('reset.token');

        $this->post(route('password.update'), ['password' => self::BARU, 'password_confirmation' => self::BARU])->assertRedirect(route('login'));

        // memakai ulang token yang sama melalui sesi baru harus gagal
        $this->withSession(['reset.token' => $token])
            ->post(route('password.update'), ['password' => 'lagi-sandi-baru-789', 'password_confirmation' => 'lagi-sandi-baru-789'])
            ->assertRedirect(route('password.request'));

        $this->assertTrue(Hash::check(self::BARU, $user->refresh()->kata_sandi));
    }

    public function test_token_kedaluwarsa_ditolak(): void
    {
        $user = Pengguna::factory()->create();
        $this->mintaKode($user->email);
        $this->post(route('password.kode.verifikasi'), ['kode' => $this->kodeTerakhir()]);

        $this->travel(31)->minutes();

        $this->post(route('password.update'), ['password' => self::BARU, 'password_confirmation' => self::BARU])
            ->assertRedirect(route('password.request'));
        $this->assertTrue(Hash::check('password', $user->refresh()->kata_sandi));
    }

    public function test_otp_login_tidak_dapat_dipakai_untuk_reset_dan_sebaliknya(): void
    {
        $user = Pengguna::factory()->unverified()->create();
        app(OtpService::class)->terbitkan($user, 'verifikasi_email');
        $kodeVerifikasi = $this->kodeTerakhir();

        $this->withSession(['reset.email' => $user->email])
            ->post(route('password.kode.verifikasi'), ['kode' => $kodeVerifikasi])
            ->assertSessionHasErrors('kode');
    }

    public function test_langkah_atur_sandi_tanpa_token_ditolak(): void
    {
        $this->get(route('password.reset'))->assertRedirect(route('password.request'));
        $this->post(route('password.update'), ['password' => self::BARU, 'password_confirmation' => self::BARU])
            ->assertRedirect(route('password.request'));
    }

    public function test_reset_mencabut_sesi_dan_kata_sandi_pendek_ditolak(): void
    {
        config(['session.driver' => 'database']);
        $user = Pengguna::factory()->create();
        DB::table('sessions')->insert(['id' => 'lama', 'user_id' => $user->id_pengguna, 'payload' => 'x', 'last_activity' => time()]);

        $this->mintaKode($user->email);
        $this->post(route('password.kode.verifikasi'), ['kode' => $this->kodeTerakhir()]);

        $this->post(route('password.update'), ['password' => 'pendek', 'password_confirmation' => 'pendek'])->assertSessionHasErrors('password');
        $this->assertDatabaseHas('sessions', ['id' => 'lama']);

        $this->post(route('password.update'), ['password' => self::BARU, 'password_confirmation' => self::BARU]);
        $this->assertDatabaseMissing('sessions', ['id' => 'lama']);
    }

    public function test_token_disimpan_sebagai_hash_dan_akun_nonaktif_tidak_dapat_reset(): void
    {
        $aktif = Pengguna::factory()->create();
        $this->mintaKode($aktif->email);
        $this->post(route('password.kode.verifikasi'), ['kode' => $this->kodeTerakhir()]);
        $plain = session('reset.token');
        $this->assertNotSame($plain, TokenResetKataSandi::query()->sole()->token_hash);

        $nonaktif = Pengguna::factory()->status(Pengguna::STATUS_DINONAKTIFKAN)->create();
        Queue::fake();
        $this->mintaKode($nonaktif->email);
        Queue::assertNothingPushed();
    }
}
