<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\BatasFormulirEmail;
use App\Actions\Sistem\MasukAkun;
use App\Enums\Sistem\JenisToken;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Sistem\Login;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\TokenAkun;
use App\Notifications\Sistem\TautanAktivasi;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login as LoginEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Halaman login bersama /login (alur 3, ui 1).
 */
class LoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Mengisi formulir login dan menekan Masuk.
     */
    private function masuk(string $identitas, string $kataSandi = 'password', bool $ingat = false): mixed
    {
        return Livewire::test(Login::class)
            ->set('identitas', $identitas)
            ->set('kata_sandi', $kataSandi)
            ->set('ingat', $ingat)
            ->call('masuk');
    }

    public function test_halaman_login_terbuka_untuk_tamu(): void
    {
        $this->get('/login')->assertOk()->assertSee('Email atau Username')->assertSee('Lupa Kata Sandi?');
    }

    public function test_staf_masuk_dengan_email_dan_diarahkan_ke_panel(): void
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Bendahara)->create(['email' => 'bendahara@contoh.test']);

        $this->masuk('Bendahara@Contoh.test')->assertHasNoErrors()->assertRedirect('/staf');

        $this->assertAuthenticatedAs($akun);
        $this->assertNotNull($akun->fresh()->terakhir_login_pada);
    }

    public function test_masuk_dengan_username_tanpa_membedakan_huruf_besar_kecil(): void
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Guru)->create(['username' => 'bu.siti']);

        $this->masuk('BU.Siti')->assertHasNoErrors()->assertRedirect('/staf');

        $this->assertAuthenticatedAs($akun);
    }

    public function test_wali_diarahkan_ke_portal_dan_calon_wali_ke_menu_pendaftaran(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['email' => 'wali@contoh.test']);
        $wali->anak()->attach(Murid::factory()->create()->id);
        $this->masuk('wali@contoh.test')->assertRedirect(route('portal.beranda'));
        Auth::logout();

        Akun::factory()->create(['email' => 'calon@contoh.test']);
        $this->masuk('calon@contoh.test')->assertRedirect(route('portal.pendaftaran'));

        $this->assertNotNull($wali->fresh()->terakhir_login_pada);
    }

    public function test_halaman_yang_tadi_dituju_dipulihkan(): void
    {
        Akun::factory()->berperan(PeranBawaan::Operator)->create(['email' => 'operator@contoh.test']);

        $this->get('/staf/profil')->assertRedirect('/login');

        $this->masuk('operator@contoh.test')->assertRedirect(url('/staf/profil'));
    }

    public function test_tujuan_panel_staf_tidak_dipakai_untuk_akun_yang_bukan_staf(): void
    {
        // T13: staf keluar lalu menekan Back, sehingga /staf tersimpan sebagai tujuan; wali yang masuk sesudahnya
        // tidak boleh dibawa ke panel yang akan menolaknya (403).
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['email' => 'wali@contoh.test']);
        $wali->anak()->attach(Murid::factory()->create()->id);
        Akun::factory()->create(['email' => 'calon@contoh.test']);

        foreach (['/staf', '/staf/murid', '/staf?tab=baru'] as $tujuan) {
            $this->get($tujuan)->assertRedirect('/login');
            $this->masuk('wali@contoh.test')->assertRedirect(route('portal.beranda'));
            Auth::logout();

            $this->get($tujuan)->assertRedirect('/login');
            $this->masuk('calon@contoh.test')->assertRedirect(route('portal.pendaftaran'));
            Auth::logout();
        }
    }

    public function test_tujuan_di_luar_panel_staf_tetap_dipulihkan_untuk_wali(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['email' => 'wali@contoh.test']);
        $wali->anak()->attach(Murid::factory()->create()->id);

        $this->get('/portal/akun')->assertRedirect('/login');

        $this->masuk('wali@contoh.test')->assertRedirect(url('/portal/akun'));
    }

    public function test_tujuan_yang_mirip_nama_panel_staf_tidak_ikut_dibuang(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['email' => 'wali@contoh.test']);
        $wali->anak()->attach(Murid::factory()->create()->id);
        session()->put('url.intended', url('/stafku/halaman'));

        $this->masuk('wali@contoh.test')->assertRedirect(url('/stafku/halaman'));
    }

    public function test_kegagalan_mendapat_pesan_yang_sama(): void
    {
        Akun::factory()->create(['email' => 'ada@contoh.test']);
        Akun::factory()->belumAktif()->create(['email' => 'baru@contoh.test']);

        $this->masuk('ada@contoh.test', 'salah-sekali')->assertHasErrors(['identitas' => MasukAkun::GAGAL]);
        $this->masuk('baru@contoh.test', '')->assertHasErrors(['kata_sandi']);
        $this->masuk('tidak-ada@contoh.test')->assertHasErrors(['identitas' => MasukAkun::GAGAL]);
        $this->masuk('tidakada')->assertHasErrors(['identitas' => MasukAkun::GAGAL]);

        $this->assertGuest();
    }

    public function test_akun_belum_aktif_diberi_tahu_belum_diaktifkan_tanpa_memeriksa_kata_sandi(): void
    {
        // T10 (keputusan pemilik projek 2026-12-15): akun belum aktif belum punya kata sandi, jadi pesannya
        // tidak dapat menunggu kata sandi yang benar. Pesan menyebut sebab dan langkah berikutnya.
        Akun::factory()->belumAktif()->create(['email' => 'baru@contoh.test', 'username' => 'wali.baru']);
        Akun::factory()->create(['email' => 'ada@contoh.test']);

        $this->masuk('baru@contoh.test', 'apa-saja-123')->assertHasErrors(['identitas' => MasukAkun::BELUM_AKTIF]);
        $this->masuk('Wali.Baru', 'apa-saja-123')->assertHasErrors(['identitas' => MasukAkun::BELUM_AKTIF]);
        $this->assertStringContainsString('belum diaktifkan', MasukAkun::BELUM_AKTIF);
        $this->assertStringContainsString('Lupa Kata Sandi', MasukAkun::BELUM_AKTIF);

        // Akun aktif dan akun yang tidak ada tetap mendapat pesan umum.
        $this->masuk('ada@contoh.test', 'salah-sekali')->assertHasErrors(['identitas' => MasukAkun::GAGAL]);
        $this->masuk('tidak-ada@contoh.test', 'apa-saja-123')->assertHasErrors(['identitas' => MasukAkun::GAGAL]);

        $this->assertGuest();
    }

    public function test_percobaan_ke_akun_belum_aktif_ikut_dibatasi(): void
    {
        Akun::factory()->belumAktif()->create(['email' => 'baru@contoh.test']);

        for ($i = 0; $i < MasukAkun::BATAS_PER_IP; $i++) {
            $this->masuk('baru@contoh.test', 'apa-saja-123')->assertHasErrors(['identitas' => MasukAkun::BELUM_AKTIF]);
        }

        $galat = $this->masuk('baru@contoh.test', 'apa-saja-123')->assertHasErrors(['identitas'])->errors()->first('identitas');
        $this->assertStringContainsString('Terlalu banyak percobaan', $galat);
    }

    public function test_nonaktif_manual_dengan_kata_sandi_benar_diminta_menghubungi_sekolah(): void
    {
        Akun::factory()->nonaktifManual()->create(['email' => 'berhenti@contoh.test']);

        $this->masuk('berhenti@contoh.test')->assertHasErrors(['identitas' => MasukAkun::NONAKTIF_MANUAL]);
        $this->masuk('berhenti@contoh.test', 'salah-sekali')->assertHasErrors(['identitas' => MasukAkun::GAGAL]);

        $this->assertGuest();
    }

    public function test_nonaktif_otomatis_ditawari_dan_dikirimi_tautan_aktivasi_ulang(): void
    {
        $this->palsukanLayananLuar();
        Notification::fake();
        $akun = Akun::factory()->nonaktifOtomatis()->create(['email' => 'wali.lama@contoh.test']);

        $halaman = $this->masuk('wali.lama@contoh.test')
            ->assertHasNoErrors()
            ->assertSet('tawarkanAktivasiUlang', true)
            ->assertSee('Kirim Tautan Aktivasi Ulang');
        $this->assertGuest();
        // Kotak Turnstile baru muncul lewat permintaan Livewire, jadi skripnya harus ikut dikirim sebagai aset.
        // Aset ada di jawaban permintaan, bukan di efek komponen, dan penguji Livewire tidak membukanya.
        $aset = (fn (): array => $this->lastState->getResponse()->json('assets') ?? [])->call($halaman);
        $this->assertStringContainsString('challenges.cloudflare.com/turnstile', implode('', $aset));

        $halaman->set('turnstile', 'jawaban-uji')->call('mintaAktivasiUlang')
            ->assertSet('aktivasiUlangTerkirim', true)
            ->assertSee('Silakan cek email Anda');

        Notification::assertSentTo($akun, TautanAktivasi::class, fn (TautanAktivasi $n) => $n->jenis === JenisToken::AktivasiUlang);
        $this->assertDatabaseHas('token_akun', ['akun_id' => $akun->id, 'jenis' => 'aktivasi_ulang']);
    }

    public function test_aktivasi_ulang_yang_melewati_batas_diberi_tahu_dan_tidak_dikirim(): void
    {
        $this->palsukanLayananLuar();
        Notification::fake();
        $akun = Akun::factory()->nonaktifOtomatis()->create(['email' => 'wali.lama@contoh.test']);

        foreach (range(1, BatasFormulirEmail::PER_EMAIL) as $ke) {
            app(BatasFormulirEmail::class)->coba($akun->email, '10.0.0.'.$ke);
        }

        $halaman = $this->masuk('wali.lama@contoh.test')->set('turnstile', 'jawaban-uji')->call('mintaAktivasiUlang');

        // Percobaan kedua tetap diberi pesan yang sama, bukan "cek email".
        foreach ([1, 2] as $ke) {
            $halaman->assertHasErrors(['batas'])->assertSee('Terlalu banyak permintaan')->assertSet('aktivasiUlangTerkirim', false);
            $halaman->set('turnstile', 'jawaban-uji')->call('mintaAktivasiUlang');
        }

        Notification::assertNothingSent();
    }

    public function test_aktivasi_ulang_tidak_dikirim_tanpa_login_dengan_kata_sandi_benar(): void
    {
        $this->palsukanLayananLuar();
        Notification::fake();
        Akun::factory()->nonaktifOtomatis()->create(['email' => 'wali.lama@contoh.test']);

        Livewire::test(Login::class)->set('turnstile', 'jawaban-uji')->call('mintaAktivasiUlang');

        Notification::assertNothingSent();
        $this->assertSame(0, TokenAkun::count());
    }

    public function test_aktivasi_ulang_ditolak_jika_turnstile_gagal(): void
    {
        $this->palsukanLayananLuar(turnstileLolos: false);
        Notification::fake();
        Akun::factory()->nonaktifOtomatis()->create(['email' => 'wali.lama@contoh.test']);

        $this->masuk('wali.lama@contoh.test')
            ->set('turnstile', 'jawaban-uji')
            ->call('mintaAktivasiUlang')
            ->assertHasErrors(['turnstile']);

        Notification::assertNothingSent();
    }

    public function test_ingat_saya_14_hari_untuk_staf_dan_90_hari_untuk_wali(): void
    {
        $harapan = [
            [Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create(['email' => 'guru@contoh.test']), 14],
            [Akun::factory()->berperan(PeranBawaan::Wali)->create(['email' => 'wali@contoh.test']), 90],
        ];

        foreach ($harapan as [$akun, $hari]) {
            app(MasukAkun::class)->handle($akun->email, 'password', true, '127.0.0.1');

            $cookie = collect(Cookie::getQueuedCookies())->first(fn ($c) => str_starts_with($c->getName(), 'remember_web_'));
            $this->assertNotNull($cookie);
            $this->assertEqualsWithDelta(now()->addDays($hari)->getTimestamp(), $cookie->getExpiresTime(), 60, $akun->email);

            Auth::logout();
            Cookie::flushQueuedCookies();
        }
    }

    public function test_event_login_dan_gagal_terpicu_untuk_log_aktivitas(): void
    {
        Event::fake([LoginEvent::class, Failed::class]);
        Akun::factory()->create(['email' => 'ada@contoh.test']);

        $this->masuk('ada@contoh.test', 'salah-sekali');
        $this->masuk('ada@contoh.test');

        Event::assertDispatched(Failed::class);
        Event::assertDispatched(LoginEvent::class);
    }

    public function test_akun_yang_sudah_masuk_diarahkan_dari_halaman_login(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create())->get('/login')->assertRedirect('/staf');
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create())->get('/login')->assertRedirect(route('portal.beranda'));
    }

    public function test_alamat_login_lama_dialihkan(): void
    {
        $this->get('/staf/login')->assertRedirect('/login');
        $this->get('/portal/login')->assertRedirect('/login');
    }

    public function test_tamu_di_panel_dan_portal_diarahkan_ke_login(): void
    {
        $this->get('/staf')->assertRedirect('/login');
        $this->get('/portal')->assertRedirect('/login');
    }

    public function test_tombol_masuk_di_halaman_publik_mengarah_ke_login(): void
    {
        $this->get('/')->assertSee('href="'.route('login').'"', false);
    }

    public function test_keluar_dari_portal_dan_panel_kembali_ke_login(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create())
            ->post('/logout')
            ->assertRedirect('/login');
        $this->assertGuest();

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create())
            ->post(route('filament.staf.auth.logout'))
            ->assertRedirect('/login');
        $this->assertGuest();
    }
}
