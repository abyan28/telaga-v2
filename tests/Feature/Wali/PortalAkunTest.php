<?php

namespace Tests\Feature\Wali;

use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Sistem\AkunPortal;
use App\Models\Sistem\Akun;
use App\Notifications\Sistem\TautanGantiEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Halaman Akun di portal wali: data akun, ganti username, kata sandi, email, dan keluar dari perangkat lain (spec 2.7).
 */
class PortalAkunTest extends TestCase
{
    use DataMuridUji;
    use RefreshDatabase;

    private Akun $wali;

    protected function setUp(): void
    {
        parent::setUp();

        $this->palsukanLayananLuar();
        $this->wali = Akun::factory()->berperan(PeranBawaan::Wali)->create([
            'nama' => 'Ibu Siti',
            'email' => 'siti@contoh.test',
            'remember_token' => 'token-lama',
        ]);
        $this->actingAs($this->wali);
    }

    /** Menambah sesi perangkat lain milik akun ini dan milik orang lain. */
    private function sesiPerangkatLain(): void
    {
        DB::table('sessions')->insert([
            ['id' => 'sesi-ponsel', 'user_id' => $this->wali->id, 'payload' => '', 'last_activity' => now()->getTimestamp()],
            ['id' => 'sesi-orang-lain', 'user_id' => null, 'payload' => '', 'last_activity' => now()->getTimestamp()],
        ]);
    }

    public function test_halaman_menampilkan_data_akun_dan_anak_yang_tertaut(): void
    {
        $this->wali->anak()->attach($this->buatMurid(['nama_lengkap' => 'Aisyah Putri'])->id);
        $this->buatMurid(['nama_lengkap' => 'Bukan Anak Saya']);

        $this->get('/portal/akun')->assertOk()
            ->assertSee('Ibu Siti')
            ->assertSee('siti@contoh.test')
            // Nomor HP dibaca dari data orang tua anak (Task 14.14), dan kartu Anak Tertaut menaut ke Profil Anak (Task 14.26).
            ->assertSee('Nomor HP')
            ->assertSee('Anak Tertaut')
            ->assertSee('Aisyah Putri')
            ->assertDontSee('Bukan Anak Saya')
            ->assertSee('diubah oleh sekolah');
    }

    public function test_tamu_diarahkan_ke_login_dan_menu_akun_ditandai(): void
    {
        $this->get('/portal/akun')->assertOk()->assertSee('aria-current="page"', false);

        auth()->logout();
        $this->get('/portal/akun')->assertRedirect(route('login'));
    }

    public function test_dialog_hanya_dibuka_untuk_nama_yang_dikenal(): void
    {
        Livewire::test(AkunPortal::class)
            ->call('buka', 'ganti-kata-sandi')
            ->assertDispatched('buka-dialog', id: 'ganti-kata-sandi')
            ->call('buka', 'dialog-asal')
            ->assertNotFound();
    }

    public function test_ganti_username_berhasil_bentrok_dan_kosong(): void
    {
        Akun::factory()->create(['username' => 'dipakai']);

        Livewire::test(AkunPortal::class)
            ->set('username', 'Siti.Baru')
            ->call('gantiUsername')
            ->assertHasNoErrors()
            ->assertDispatched('tutup-dialog', id: 'ganti-username')
            ->assertDispatched('toast', pesan: 'Username disimpan.', jenis: 'sukses');

        $tersimpan = $this->wali->fresh()->username;
        $this->assertSame('siti.baru', $tersimpan);

        Livewire::test(AkunPortal::class)->set('username', 'DIPAKAI')->call('gantiUsername')
            ->assertHasErrors(['username.username']);
        Livewire::test(AkunPortal::class)->set('username', '')->call('gantiUsername')
            ->assertHasErrors(['username.username']);

        $this->assertSame($tersimpan, $this->wali->fresh()->username);
    }

    public function test_username_diketik_menampilkan_ketersediaan(): void
    {
        Akun::factory()->create(['username' => 'dipakai']);

        Livewire::test(AkunPortal::class)
            ->set('username', 'bebas.dipakai')
            ->assertSee('Username tersedia.')
            ->set('username', 'dipakai')
            ->assertSee('Username sudah dipakai akun lain.');
    }

    public function test_ganti_kata_sandi_butuh_kata_sandi_lama_dan_mengeluarkan_sesi_lain(): void
    {
        $this->sesiPerangkatLain();

        Livewire::test(AkunPortal::class)
            ->set('kata_sandi_lama', 'salah')
            ->set('kata_sandi', 'sandi-baru-2027')
            ->set('kata_sandi_confirmation', 'sandi-baru-2027')
            ->call('gantiKataSandi')
            ->assertHasErrors(['sandi.kata_sandi_lama'])
            ->assertNotDispatched('tutup-dialog');

        $this->assertTrue(Hash::check('password', $this->wali->fresh()->password));
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-ponsel']);

        Livewire::test(AkunPortal::class)
            ->set('kata_sandi_lama', 'password')
            ->set('kata_sandi', 'sandi-baru-2027')
            ->set('kata_sandi_confirmation', 'sandi-baru-2027')
            ->call('gantiKataSandi')
            ->assertHasNoErrors()
            ->assertDispatched('tutup-dialog', id: 'ganti-kata-sandi')
            ->assertDispatched('toast', pesan: 'Kata sandi diganti.', jenis: 'sukses')
            ->assertSet('kata_sandi', '')
            ->assertSet('kata_sandi_lama', '');

        $this->assertTrue(Hash::check('sandi-baru-2027', $this->wali->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-ponsel']);
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-orang-lain']);
        $this->assertNotSame('token-lama', $this->wali->fresh()->remember_token);
        $this->assertAuthenticatedAs($this->wali);
    }

    public function test_konfirmasi_beda_dan_kata_sandi_lemah_ditolak(): void
    {
        Livewire::test(AkunPortal::class)
            ->set('kata_sandi_lama', 'password')
            ->set('kata_sandi', 'sandi-baru-2027')
            ->set('kata_sandi_confirmation', 'beda-sekali-2027')
            ->call('gantiKataSandi')
            ->assertHasErrors(['sandi.kata_sandi'])
            ->set('kata_sandi', 'pendek')
            ->set('kata_sandi_confirmation', 'pendek')
            ->call('gantiKataSandi')
            ->assertHasErrors(['sandi.kata_sandi']);

        $this->assertTrue(Hash::check('password', $this->wali->fresh()->password));
    }

    public function test_ganti_email_mengirim_tautan_ke_email_baru_dan_email_lama_tetap_berlaku(): void
    {
        Notification::fake();

        Livewire::test(AkunPortal::class)
            ->set('email_baru', 'siti.baru@contoh.test')
            ->set('kata_sandi_email', 'salah')
            ->call('gantiEmail')
            ->assertHasErrors(['email.kata_sandi']);

        Notification::assertNothingSent();

        Livewire::test(AkunPortal::class)
            ->set('email_baru', 'siti.baru@contoh.test')
            ->set('kata_sandi_email', 'password')
            ->call('gantiEmail')
            ->assertHasNoErrors()
            ->assertDispatched('toast', pesan: 'Silakan cek email baru Anda untuk konfirmasi.', jenis: 'sukses');

        Notification::assertSentOnDemand(TautanGantiEmail::class, fn ($n, $saluran, $penerima) => $penerima->routes['mail'] === 'siti.baru@contoh.test');
        $this->assertSame('siti@contoh.test', $this->wali->fresh()->email);
    }

    public function test_email_yang_dipakai_akun_lain_atau_tidak_sah_ditolak(): void
    {
        Akun::factory()->create(['email' => 'dipakai@contoh.test']);

        Livewire::test(AkunPortal::class)
            ->set('email_baru', 'dipakai@contoh.test')
            ->set('kata_sandi_email', 'password')
            ->call('gantiEmail')
            ->assertHasErrors(['email.email_baru'])
            ->set('email_baru', 'bukan-email')
            ->call('gantiEmail')
            ->assertHasErrors(['email.email_baru']);
    }

    public function test_keluar_dari_semua_perangkat_butuh_kata_sandi_dan_perangkat_ini_tetap_masuk(): void
    {
        $this->sesiPerangkatLain();

        Livewire::test(AkunPortal::class)
            ->set('kata_sandi_keluar', 'salah')
            ->call('keluarDariPerangkatLain')
            ->assertHasErrors(['keluar.kata_sandi']);
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-ponsel']);

        Livewire::test(AkunPortal::class)
            ->set('kata_sandi_keluar', 'password')
            ->call('keluarDariPerangkatLain')
            ->assertHasNoErrors()
            ->assertDispatched('toast', pesan: 'Perangkat lain sudah dikeluarkan.', jenis: 'sukses');

        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-ponsel']);
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-orang-lain']);
        $this->assertNotSame('token-lama', $this->wali->fresh()->remember_token);
        $this->assertAuthenticatedAs($this->wali);
    }

    public function test_dialog_tidak_ikut_ditimpa_saat_livewire_menggambar_ulang(): void
    {
        // Tanpa wire:ignore.self, atribut open dihapus saat galat validasi tampil, sehingga dialog menutup sendiri (T11).
        $isi = $this->get('/portal/akun')->assertOk()->getContent();

        foreach (['ganti-username', 'ganti-kata-sandi', 'ganti-email', 'keluar-perangkat'] as $dialog) {
            $this->assertMatchesRegularExpression('/<dialog\s+id="dialog-'.$dialog.'"\s+wire:ignore\.self/', $isi);
        }
    }

    public function test_galat_username_dipakai_tidak_tampil_ganda(): void
    {
        Akun::factory()->create(['username' => 'dipakai']);

        $halaman = Livewire::test(AkunPortal::class)
            ->set('username', 'dipakai')
            ->call('gantiUsername')
            ->assertHasErrors(['username.username']);

        $this->assertSame(1, substr_count($halaman->html(), 'Username sudah dipakai akun lain.'));

        // Mengetik lagi membersihkan galat lama; hasil pengecekan tampil sendiri.
        $halaman->set('username', 'bebas.baru')->assertHasNoErrors()->assertSee('Username tersedia.');
    }

    public function test_galat_satu_dialog_tidak_muncul_di_dialog_lain(): void
    {
        // Kata sandi salah di dialog ganti email tidak boleh tampil di isian dialog keluar dari perangkat lain.
        $halaman = Livewire::test(AkunPortal::class)
            ->set('email_baru', 'baru@contoh.test')
            ->set('kata_sandi_email', 'salah')
            ->call('gantiEmail');

        $this->assertSame('Kata sandi salah.', $halaman->errors()->first('email.kata_sandi'));
        $this->assertSame('', $halaman->errors()->first('keluar.kata_sandi'));
        $this->assertSame('', $halaman->errors()->first('sandi.kata_sandi'));

        // Membuka dialog lain membersihkan galat dan isian yang tersisa.
        $halaman->call('buka', 'keluar-perangkat')->assertHasNoErrors()->assertSet('kata_sandi_email', '');
    }

    public function test_tindakan_dicatat_di_log_dan_hanya_menyentuh_akun_sendiri(): void
    {
        $lain = Akun::factory()->berperan(PeranBawaan::Wali)->create(['username' => 'orang.lain']);

        Livewire::test(AkunPortal::class)->set('username', 'siti.baru')->call('gantiUsername');

        $this->assertSame('orang.lain', $lain->fresh()->username);
        $this->assertDatabaseHas('log_aktivitas', ['akun_id' => $this->wali->id, 'aksi' => 'akun.username_ganti']);
    }
}
