<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\KonfirmasiGantiEmail;
use App\Actions\Sistem\MintaGantiEmail;
use App\Livewire\Sistem\KonfirmasiEmail;
use App\Models\Sistem\Akun;
use App\Notifications\Sistem\TautanGantiEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Ganti email dengan konfirmasi ke email baru (alur 3).
 */
class GantiEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    /**
     * Meminta ganti email dan mengambil token dari email yang dikirim ke email baru.
     */
    private function minta(Akun $akun, string $emailBaru): string
    {
        app(MintaGantiEmail::class)->handle($akun, ['email_baru' => $emailBaru, 'kata_sandi' => 'password']);
        $token = '';

        Notification::assertSentTo(new AnonymousNotifiable, TautanGantiEmail::class, function (TautanGantiEmail $n, array $saluran, AnonymousNotifiable $penerima) use (&$token, $emailBaru) {
            $cocok = $penerima->routes['mail'] === mb_strtolower($emailBaru);
            if ($cocok) {
                $token = basename((string) parse_url($n->url, PHP_URL_PATH));
            }

            return $cocok;
        });

        return $token;
    }

    /**
     * Menjalankan permintaan yang diharapkan ditolak dan mengembalikan pesannya.
     *
     * @param  array<string, string>  $isian
     */
    private function mintaDitolak(Akun $akun, array $isian): string
    {
        try {
            app(MintaGantiEmail::class)->handle($akun, $isian);
            $this->fail('Permintaan seharusnya ditolak.');
        } catch (ValidationException $galat) {
            return (string) collect($galat->errors())->flatten()->first();
        }
    }

    public function test_email_baru_berlaku_setelah_dikonfirmasi(): void
    {
        $akun = Akun::factory()->create(['email' => 'lama@contoh.test']);
        $token = $this->minta($akun, 'Baru@Contoh.test');

        $this->assertSame('lama@contoh.test', $akun->fresh()->email);

        $this->get(route('konfirmasi-email', ['token' => $token]))->assertOk()->assertSee('baru@contoh.test');
        Livewire::test(KonfirmasiEmail::class, ['token' => $token])
            ->call('konfirmasi')
            ->assertHasNoErrors()
            ->assertSee('Email sudah diganti');

        $this->assertSame('baru@contoh.test', $akun->fresh()->email);
        $this->get(route('konfirmasi-email', ['token' => $token]))->assertSee('Tautan tidak berlaku');
    }

    public function test_kata_sandi_salah_ditolak(): void
    {
        $akun = Akun::factory()->create();

        $this->assertSame('Kata sandi salah.', $this->mintaDitolak($akun, ['email_baru' => 'baru@contoh.test', 'kata_sandi' => 'salah']));
        Notification::assertNothingSent();
    }

    public function test_email_yang_dipakai_akun_lain_atau_sama_ditolak(): void
    {
        Akun::factory()->create(['email' => 'dipakai@contoh.test']);
        $akun = Akun::factory()->create(['email' => 'saya@contoh.test']);

        $this->assertSame('Email ini sudah dipakai akun lain.', $this->mintaDitolak($akun, ['email_baru' => 'DIPAKAI@contoh.test', 'kata_sandi' => 'password']));
        $this->assertSame('Email baru sama dengan email sekarang.', $this->mintaDitolak($akun, ['email_baru' => 'saya@contoh.test', 'kata_sandi' => 'password']));
    }

    public function test_tautan_kedaluwarsa_setelah_24_jam(): void
    {
        $akun = Akun::factory()->create(['email' => 'lama@contoh.test']);
        $token = $this->minta($akun, 'baru@contoh.test');

        $this->travel(24)->hours();
        $this->travel(1)->minutes();

        $this->expectException(ValidationException::class);
        app(KonfirmasiGantiEmail::class)->handle($token);
    }

    public function test_email_yang_keburu_dipakai_akun_lain_ditolak_saat_konfirmasi(): void
    {
        $akun = Akun::factory()->create(['email' => 'lama@contoh.test']);
        $token = $this->minta($akun, 'baru@contoh.test');
        Akun::factory()->create(['email' => 'baru@contoh.test']);

        Livewire::test(KonfirmasiEmail::class, ['token' => $token])
            ->call('konfirmasi')
            ->assertHasErrors(['token']);

        $this->assertSame('lama@contoh.test', $akun->fresh()->email);
    }

    public function test_permintaan_baru_membatalkan_permintaan_lama(): void
    {
        $akun = Akun::factory()->create(['email' => 'lama@contoh.test']);
        $tokenPertama = $this->minta($akun, 'pertama@contoh.test');
        $this->minta($akun, 'kedua@contoh.test');

        $this->expectException(ValidationException::class);
        app(KonfirmasiGantiEmail::class)->handle($tokenPertama);
    }
}
