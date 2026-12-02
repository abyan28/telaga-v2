<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\AktifkanAkun;
use App\Actions\Sistem\BuatTautanAktivasi;
use App\Actions\Sistem\KirimTautanAktivasi;
use App\Actions\Sistem\KirimTautanAktivasiUlang;
use App\Actions\Sistem\UsernameAkun;
use App\Enums\Sistem\JenisToken;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Sistem\Aktivasi;
use App\Models\Sistem\Akun;
use App\Models\Sistem\TokenAkun;
use App\Notifications\Sistem\TautanAktivasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Tautan aktivasi dan aktivasi ulang (alur 3, arsi 4).
 */
class AktivasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->palsukanLayananLuar();
    }

    /**
     * Mengambil token dari alamat tautan.
     */
    private function tokenDari(string $url): string
    {
        return basename(parse_url($url, PHP_URL_PATH));
    }

    /**
     * Mengaktifkan akun lewat action, mengembalikan pesan galat pertama atau null.
     *
     * @param  array<string, string|null>  $isian
     */
    private function aktifkan(string $token, array $isian): ?string
    {
        try {
            app(AktifkanAkun::class)->handle($token, $isian);

            return null;
        } catch (ValidationException $galat) {
            return collect($galat->errors())->flatten()->first();
        }
    }

    public function test_tautan_sah_mengaktifkan_akun_lalu_langsung_masuk(): void
    {
        $akun = Akun::factory()->belumAktif()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Siti']);
        $token = $this->tokenDari(app(BuatTautanAktivasi::class)->handle($akun));

        $this->get(route('aktivasi', ['token' => $token]))->assertOk()->assertSee('Bu Siti')->assertSee('Aktifkan akun');

        Livewire::test(Aktivasi::class, ['token' => $token])
            ->set('username', 'Bu.Siti')
            ->set('kata_sandi', 'kebun-mangga-77')
            ->set('kata_sandi_confirmation', 'kebun-mangga-77')
            ->call('aktifkan')
            ->assertHasNoErrors()
            ->assertRedirect('/staf');

        $akun->refresh();
        $this->assertSame(Akun::STATUS_AKTIF, $akun->status);
        $this->assertSame('bu.siti', $akun->username);
        $this->assertTrue(Hash::check('kebun-mangga-77', $akun->password));
        $this->assertAuthenticatedAs($akun);
        $this->assertNotNull(TokenAkun::query()->firstOrFail()->dipakai_pada);
    }

    public function test_tautan_hanya_dapat_dipakai_sekali(): void
    {
        $akun = Akun::factory()->belumAktif()->create();
        $token = $this->tokenDari(app(BuatTautanAktivasi::class)->handle($akun));
        $isian = ['kata_sandi' => 'kebun-mangga-77', 'kata_sandi_confirmation' => 'kebun-mangga-77'];

        $this->assertNull($this->aktifkan($token, $isian));
        $this->assertSame(AktifkanAkun::TAUTAN_TIDAK_BERLAKU, $this->aktifkan($token, $isian));
        $this->get(route('aktivasi', ['token' => $token]))->assertOk()->assertSee('Tautan tidak berlaku');
    }

    public function test_tautan_aktivasi_kedaluwarsa_setelah_7_hari(): void
    {
        $akun = Akun::factory()->belumAktif()->create();
        $token = $this->tokenDari(app(BuatTautanAktivasi::class)->handle($akun));
        $isian = ['kata_sandi' => 'kebun-mangga-77', 'kata_sandi_confirmation' => 'kebun-mangga-77'];

        $this->travel(7)->days();
        $this->travel(1)->minutes();

        $this->assertSame(AktifkanAkun::TAUTAN_TIDAK_BERLAKU, $this->aktifkan($token, $isian));
        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->fresh()->status);
    }

    public function test_tautan_masih_berlaku_sebelum_7_hari(): void
    {
        $akun = Akun::factory()->belumAktif()->create();
        $token = $this->tokenDari(app(BuatTautanAktivasi::class)->handle($akun));

        $this->travel(6)->days();

        $this->assertNull($this->aktifkan($token, ['kata_sandi' => 'kebun-mangga-77', 'kata_sandi_confirmation' => 'kebun-mangga-77']));
    }

    public function test_tautan_salah_ditolak(): void
    {
        $this->assertSame(AktifkanAkun::TAUTAN_TIDAK_BERLAKU, $this->aktifkan(str_repeat('a', 64), ['kata_sandi' => 'kebun-mangga-77']));
    }

    public function test_tautan_baru_membatalkan_tautan_lama_termasuk_salin_tautan(): void
    {
        Notification::fake();
        $akun = Akun::factory()->belumAktif()->create();

        app(KirimTautanAktivasi::class)->handle($akun);
        $tokenEmail = null;
        Notification::assertSentTo($akun, TautanAktivasi::class, function (TautanAktivasi $n) use (&$tokenEmail) {
            $tokenEmail = $this->tokenDari($n->url);

            return true;
        });

        $tokenSalin = $this->tokenDari(app(BuatTautanAktivasi::class)->handle($akun));
        $isian = ['kata_sandi' => 'kebun-mangga-77', 'kata_sandi_confirmation' => 'kebun-mangga-77'];

        $this->assertSame(AktifkanAkun::TAUTAN_TIDAK_BERLAKU, $this->aktifkan((string) $tokenEmail, $isian));
        $this->assertNull($this->aktifkan($tokenSalin, $isian));
        $this->assertSame(1, TokenAkun::count());
    }

    public function test_token_disimpan_sebagai_hash(): void
    {
        $akun = Akun::factory()->belumAktif()->create();
        $token = $this->tokenDari(app(BuatTautanAktivasi::class)->handle($akun));
        $baris = TokenAkun::query()->firstOrFail();

        $this->assertSame(64, strlen($token));
        $this->assertNotSame($token, $baris->token_hash);
        $this->assertSame(hash('sha256', $token), $baris->token_hash);
    }

    public function test_email_aktivasi_masuk_antrean_penting(): void
    {
        Notification::fake();
        $akun = Akun::factory()->belumAktif()->create();

        app(KirimTautanAktivasi::class)->handle($akun);

        Notification::assertSentTo($akun, TautanAktivasi::class, fn (TautanAktivasi $n) => $n->queue === 'penting' && $n->jenis === JenisToken::Aktivasi);
    }

    public function test_tautan_aktivasi_hanya_untuk_akun_belum_aktif(): void
    {
        $this->expectException(ValidationException::class);

        app(BuatTautanAktivasi::class)->handle(Akun::factory()->create());
    }

    public function test_aturan_kata_sandi_dan_username(): void
    {
        Akun::factory()->create(['username' => 'dipakai']);
        $akun = Akun::factory()->belumAktif()->create(['email' => 'siti@contoh.test']);
        $token = $this->tokenDari(app(BuatTautanAktivasi::class)->handle($akun));

        $kasus = [
            'kata sandi pendek' => ['kata_sandi' => 'pendek', 'kata_sandi_confirmation' => 'pendek'],
            'konfirmasi beda' => ['kata_sandi' => 'kebun-mangga-77', 'kata_sandi_confirmation' => 'kebun-mangga-78'],
            'sama dengan email' => ['kata_sandi' => 'Siti@Contoh.test', 'kata_sandi_confirmation' => 'Siti@Contoh.test'],
            'sama dengan username' => ['username' => 'sitiaminah', 'kata_sandi' => 'sitiaminah', 'kata_sandi_confirmation' => 'sitiaminah'],
            'username dipakai' => ['username' => 'DIPAKAI', 'kata_sandi' => 'kebun-mangga-77', 'kata_sandi_confirmation' => 'kebun-mangga-77'],
            'username berisi @' => ['username' => 'siti@rumah', 'kata_sandi' => 'kebun-mangga-77', 'kata_sandi_confirmation' => 'kebun-mangga-77'],
            'username pendek' => ['username' => 'si', 'kata_sandi' => 'kebun-mangga-77', 'kata_sandi_confirmation' => 'kebun-mangga-77'],
            'tanpa kata sandi' => ['kata_sandi' => '', 'kata_sandi_confirmation' => ''],
        ];

        foreach ($kasus as $nama => $isian) {
            $this->assertNotNull($this->aktifkan($token, $isian), $nama);
        }

        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->fresh()->status);
    }

    public function test_kata_sandi_yang_pernah_bocor_ditolak(): void
    {
        $this->palsukanLayananLuar(kataSandiBocor: 'rahasia123');
        $akun = Akun::factory()->belumAktif()->create();
        $token = $this->tokenDari(app(BuatTautanAktivasi::class)->handle($akun));

        $pesan = $this->aktifkan($token, ['kata_sandi' => 'rahasia123', 'kata_sandi_confirmation' => 'rahasia123']);

        $this->assertStringContainsString('kebocoran data', (string) $pesan);
    }

    public function test_aktivasi_ulang_untuk_nonaktif_otomatis_tanpa_kata_sandi_baru(): void
    {
        Notification::fake();
        $akun = Akun::factory()->nonaktifOtomatis()->berperan(PeranBawaan::Wali)->create(['tanggal_calon_nonaktif' => now()->subDays(40)]);

        app(KirimTautanAktivasiUlang::class)->handle($akun);
        $url = null;
        Notification::assertSentTo($akun, TautanAktivasi::class, function (TautanAktivasi $n) use (&$url) {
            $url = $n->url;

            return $n->jenis === JenisToken::AktivasiUlang;
        });

        Livewire::test(Aktivasi::class, ['token' => $this->tokenDari((string) $url)])
            ->assertSee('Aktifkan kembali akun')
            ->call('aktifkan')
            ->assertHasNoErrors()
            ->assertRedirect(route('portal.beranda'));

        $akun->refresh();
        $this->assertSame(Akun::STATUS_AKTIF, $akun->status);
        $this->assertNull($akun->nonaktif_karena);
        $this->assertNull($akun->dinonaktifkan_pada);
        $this->assertNull($akun->tanggal_calon_nonaktif);
        $this->assertTrue(Hash::check('password', $akun->password));
    }

    public function test_tautan_aktivasi_ulang_berlaku_24_jam(): void
    {
        $akun = Akun::factory()->nonaktifOtomatis()->create();
        $token = TokenAkun::buat($akun, JenisToken::AktivasiUlang);

        $this->travel(24)->hours();
        $this->travel(1)->minutes();

        $this->assertSame(AktifkanAkun::TAUTAN_TIDAK_BERLAKU, $this->aktifkan($token, []));
    }

    public function test_formulir_aktivasi_menampilkan_username_dari_email_dan_aturan_peramban(): void
    {
        $akun = Akun::factory()->belumAktif()->create(['email' => 'Siti.Aminah@contoh.test']);
        $token = $this->tokenDari(app(BuatTautanAktivasi::class)->handle($akun));

        $this->get(route('aktivasi', ['token' => $token]))
            ->assertOk()
            ->assertSee('wire:model.live.debounce.400ms="username"', false)
            ->assertSee('maxlength="50"', false)
            ->assertSee('id="isian-username-klien"', false)
            ->assertSee('x-on:input="saatDiketik()"', false);

        Livewire::test(Aktivasi::class, ['token' => $token])->assertSet('username', 'siti.aminah');
    }

    public function test_ketersediaan_username_dicek_langsung_saat_diketik(): void
    {
        Akun::factory()->create(['username' => 'dipakai']);
        $akun = Akun::factory()->belumAktif()->create(['email' => 'siti@contoh.test']);
        $token = $this->tokenDari(app(BuatTautanAktivasi::class)->handle($akun));

        Livewire::test(Aktivasi::class, ['token' => $token])
            ->set('username', 'Dipakai')
            ->assertSet('statusUsername', UsernameAkun::DIPAKAI)
            ->assertSee('Username sudah dipakai akun lain.')
            ->set('username', 'bu.siti')
            ->assertSet('statusUsername', UsernameAkun::TERSEDIA)
            ->assertSee('Username tersedia.')
            ->set('username', 'SITI')
            ->assertSet('statusUsername', UsernameAkun::MILIK_SENDIRI)
            ->set('username', 'bu siti')
            ->assertSet('statusUsername', UsernameAkun::TIDAK_VALID)
            ->set('username', '   ')
            ->assertSet('statusUsername', Aktivasi::USERNAME_KOSONG)
            ->assertSee('Dikosongkan: username siti dipakai.');
    }

    public function test_username_yang_dikosongkan_memakai_username_awal_dari_email(): void
    {
        $akun = Akun::factory()->belumAktif()->create(['email' => 'siti@contoh.test']);
        $token = $this->tokenDari(app(BuatTautanAktivasi::class)->handle($akun));

        Livewire::test(Aktivasi::class, ['token' => $token])
            ->set('username', '')
            ->set('kata_sandi', 'kebun-mangga-77')
            ->set('kata_sandi_confirmation', 'kebun-mangga-77')
            ->call('aktifkan')
            ->assertHasNoErrors();

        $this->assertSame('siti', $akun->fresh()->username);
    }

    public function test_username_yang_diganti_saat_aktivasi_tidak_boleh_bentrok(): void
    {
        Akun::factory()->create(['username' => 'dipakai']);
        $akun = Akun::factory()->belumAktif()->create();
        $token = $this->tokenDari(app(BuatTautanAktivasi::class)->handle($akun));

        Livewire::test(Aktivasi::class, ['token' => $token])
            ->set('username', 'DIPAKAI')
            ->set('kata_sandi', 'kebun-mangga-77')
            ->set('kata_sandi_confirmation', 'kebun-mangga-77')
            ->call('aktifkan')
            ->assertHasErrors(['username']);

        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->fresh()->status);
    }

    public function test_formulir_kata_sandi_memakai_aturan_peramban(): void
    {
        $akun = Akun::factory()->belumAktif()->create();
        $token = $this->tokenDari(app(BuatTautanAktivasi::class)->handle($akun));

        $this->get(route('aktivasi', ['token' => $token]))
            ->assertSee('id="isian-kata_sandi-klien"', false)
            ->assertSee('id="isian-kata_sandi_confirmation-klien"', false)
            ->assertSee('Kata sandi belum sama.');
    }

    public function test_nonaktif_manual_tidak_dapat_diaktifkan_lewat_tautan(): void
    {
        $akun = Akun::factory()->nonaktifManual()->create();

        try {
            app(KirimTautanAktivasiUlang::class)->handle($akun);
            $this->fail('Akun nonaktif manual seharusnya ditolak.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // Tautan yang dibuat sebelum akun dinonaktifkan manual juga tidak berlaku lagi.
        $token = TokenAkun::buat($akun, JenisToken::AktivasiUlang);
        $this->assertSame(AktifkanAkun::TAUTAN_TIDAK_BERLAKU, $this->aktifkan($token, []));
        $this->assertSame(Akun::STATUS_NONAKTIF, $akun->fresh()->status);
    }
}
