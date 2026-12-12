<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\AturUlangKataSandi;
use App\Enums\Sistem\JenisToken;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Sistem\AturUlangKataSandi as HalamanAturUlang;
use App\Livewire\Sistem\LupaKataSandi;
use App\Models\Sistem\Akun;
use App\Notifications\Sistem\AkunDinonaktifkan;
use App\Notifications\Sistem\TautanAktivasi;
use App\Notifications\Sistem\TautanAturUlangKataSandi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Lupa kata sandi dan atur ulang kata sandi (alur 3, arsi 4).
 */
class LupaKataSandiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->palsukanLayananLuar();
        Notification::fake();
    }

    /**
     * Mengirim formulir lupa kata sandi untuk email terdaftar dan memastikan layar menyebut email itu.
     */
    private function minta(string $email): void
    {
        Livewire::test(LupaKataSandi::class)
            ->set('email', $email)
            ->set('turnstile', 'jawaban-uji')
            ->call('kirim')
            ->assertHasNoErrors()
            ->assertSee("Petunjuk sudah dikirim ke {$email}.");
    }

    /**
     * Meminta tautan atur ulang dan mengambil tokennya dari email.
     */
    private function tokenAturUlang(Akun $akun): string
    {
        $this->minta($akun->email);
        $token = '';

        Notification::assertSentTo($akun, TautanAturUlangKataSandi::class, function (TautanAturUlangKataSandi $n) use (&$token) {
            $token = $n->token;

            return true;
        });

        return $token;
    }

    public function test_halaman_lupa_kata_sandi_terbuka(): void
    {
        $this->get('/lupa-kata-sandi')->assertOk()->assertSee('Lupa kata sandi');
    }

    public function test_isi_email_mengikuti_status_akun_dan_layar_tidak_menyebut_statusnya(): void
    {
        $aktif = Akun::factory()->create();
        $belumAktif = Akun::factory()->belumAktif()->create();
        $otomatis = Akun::factory()->nonaktifOtomatis()->create();
        $manual = Akun::factory()->nonaktifManual()->create();

        foreach ([$aktif, $belumAktif, $otomatis, $manual] as $akun) {
            $this->minta(mb_strtoupper($akun->email));
        }
        Livewire::test(LupaKataSandi::class)
            ->set('email', 'tidak-terdaftar@contoh.test')
            ->set('turnstile', 'jawaban-uji')
            ->call('kirim')
            ->assertHasErrors(['email'])
            ->assertSee('Email ini belum terdaftar. Periksa ejaannya, atau hubungi sekolah jika lupa email yang dipakai.')
            ->assertSee('Kirim Tautan')
            ->assertSet('turnstile', '')
            ->assertDispatched('turnstile-ulang');

        Notification::assertSentTo($aktif, TautanAturUlangKataSandi::class, fn ($n) => $n->queue === 'penting');
        Notification::assertSentTo($belumAktif, TautanAktivasi::class, fn (TautanAktivasi $n) => $n->jenis === JenisToken::Aktivasi);
        Notification::assertSentTo($otomatis, TautanAktivasi::class, fn (TautanAktivasi $n) => $n->jenis === JenisToken::AktivasiUlang);
        Notification::assertSentTo($manual, AkunDinonaktifkan::class);
        Notification::assertNotSentTo($manual, TautanAktivasi::class);
        Notification::assertCount(4);
    }

    public function test_turnstile_gagal_menolak_permintaan(): void
    {
        $this->palsukanLayananLuar(turnstileLolos: false);
        Akun::factory()->create(['email' => 'budi@contoh.test']);

        Livewire::test(LupaKataSandi::class)
            ->set('email', 'budi@contoh.test')
            ->set('turnstile', 'jawaban-uji')
            ->call('kirim')
            ->assertHasErrors(['turnstile']);

        Notification::assertNothingSent();
    }

    public function test_tanpa_kunci_turnstile_formulir_ditolak(): void
    {
        config(['services.turnstile.secret_key' => null]);

        Livewire::test(LupaKataSandi::class)
            ->set('email', 'budi@contoh.test')
            ->set('turnstile', 'jawaban-uji')
            ->call('kirim')
            ->assertHasErrors(['turnstile']);
    }

    public function test_atur_ulang_mengganti_kata_sandi_lalu_langsung_masuk(): void
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $token = $this->tokenAturUlang($akun);

        $this->get(route('password.reset', ['token' => $token, 'email' => $akun->email]))->assertOk();

        Livewire::withQueryParams(['email' => $akun->email])
            ->test(HalamanAturUlang::class, ['token' => $token])
            ->set('kata_sandi', 'sandi-baru-2027')
            ->set('kata_sandi_confirmation', 'sandi-baru-2027')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('portal.beranda'));

        $this->assertTrue(Hash::check('sandi-baru-2027', $akun->fresh()->password));
        $this->assertAuthenticatedAs($akun);
    }

    public function test_tautan_atur_ulang_hanya_sekali_dan_berlaku_60_menit(): void
    {
        $akun = Akun::factory()->create();
        $isian = ['kata_sandi' => 'sandi-baru-2027', 'kata_sandi_confirmation' => 'sandi-baru-2027'];

        $token = $this->tokenAturUlang($akun);
        app(AturUlangKataSandi::class)->handle($token, $akun->email, $isian);

        try {
            app(AturUlangKataSandi::class)->handle($token, $akun->email, $isian);
            $this->fail('Tautan yang sudah dipakai seharusnya ditolak.');
        } catch (ValidationException $galat) {
            $this->assertSame(AturUlangKataSandi::TAUTAN_TIDAK_BERLAKU, $galat->errors()['token'][0]);
        }

        $this->travel(2)->minutes();
        $tokenBaru = $this->tokenAturUlang($akun);
        $this->travel(61)->minutes();

        $this->expectException(ValidationException::class);
        app(AturUlangKataSandi::class)->handle($tokenBaru, $akun->email, $isian);
    }

    public function test_tautan_yang_tidak_berlaku_langsung_ditolak_saat_dibuka_tanpa_formulir(): void
    {
        // Laporan susulan B4-B5 tahap 0-2 (S1): penolakan baru tampil setelah formulir dikirim.
        $akun = Akun::factory()->create();
        $token = $this->tokenAturUlang($akun);

        $this->get(route('password.reset', ['token' => $token, 'email' => $akun->email]))
            ->assertOk()
            ->assertSee('Simpan dan Masuk')
            ->assertDontSee('tidak berlaku lagi');

        app(AturUlangKataSandi::class)->handle($token, $akun->email, ['kata_sandi' => 'sandi-baru-2027', 'kata_sandi_confirmation' => 'sandi-baru-2027']);

        foreach ([[$token, $akun->email], ['token-palsu', $akun->email], [$token, 'orang-lain@contoh.test']] as [$tokenUji, $emailUji]) {
            $this->get(route('password.reset', ['token' => $tokenUji, 'email' => $emailUji]))
                ->assertOk()
                ->assertSee('Minta Tautan Baru')
                ->assertSee('tidak berlaku lagi')
                ->assertDontSee('Simpan dan Masuk');
        }
    }

    public function test_setelah_atur_ulang_sesi_lain_dan_ingat_saya_tidak_berlaku(): void
    {
        $akun = Akun::factory()->create(['remember_token' => 'token-lama']);
        DB::table('sessions')->insert([
            ['id' => 'sesi-ponsel', 'user_id' => $akun->id, 'payload' => '', 'last_activity' => now()->getTimestamp()],
            ['id' => 'sesi-orang-lain', 'user_id' => null, 'payload' => '', 'last_activity' => now()->getTimestamp()],
        ]);

        app(AturUlangKataSandi::class)->handle($this->tokenAturUlang($akun), $akun->email, [
            'kata_sandi' => 'sandi-baru-2027',
            'kata_sandi_confirmation' => 'sandi-baru-2027',
        ]);

        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-ponsel']);
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-orang-lain']);
        $this->assertNotSame('token-lama', $akun->fresh()->remember_token);
    }

    public function test_aturan_kata_sandi_berlaku_saat_atur_ulang(): void
    {
        $akun = Akun::factory()->create(['email' => 'budi@contoh.test']);
        $token = $this->tokenAturUlang($akun);

        $this->expectException(ValidationException::class);
        app(AturUlangKataSandi::class)->handle($token, $akun->email, ['kata_sandi' => 'budi@contoh.test', 'kata_sandi_confirmation' => 'budi@contoh.test']);
    }
}
