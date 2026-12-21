<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Sistem\Profil;
use App\Filament\Resources\Sistem\Pegawai\Pages\DaftarPegawai;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Notifications\Sistem\TautanGantiEmail;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Halaman Profil di panel staf (spec 1.3, Keputusan 2 dan 3).
 */
class ProfilTest extends TestCase
{
    use RefreshDatabase;

    private Akun $akun;

    protected function setUp(): void
    {
        parent::setUp();

        $this->palsukanLayananLuar();
        $this->akun = Akun::factory()->berperan(PeranBawaan::Guru)->create([
            'nama' => 'Bu Siti',
            'email' => 'siti@contoh.test',
            'remember_token' => 'token-lama',
        ]);
        $this->actingAs($this->akun);
    }

    /**
     * Menambah sesi perangkat lain milik akun ini dan milik orang lain.
     */
    private function sesiPerangkatLain(): void
    {
        DB::table('sessions')->insert([
            ['id' => 'sesi-ponsel', 'user_id' => $this->akun->id, 'payload' => '', 'last_activity' => now()->getTimestamp()],
            ['id' => 'sesi-orang-lain', 'user_id' => null, 'payload' => '', 'last_activity' => now()->getTimestamp()],
        ]);
    }

    public function test_halaman_profil_terbuka_dan_ada_di_menu_akun(): void
    {
        $this->get('/staf/profil')->assertOk()->assertSee('Bu Siti')->assertSee('siti@contoh.test')->assertSee('Guru')
            ->assertSee('Nama diubah oleh Admin dan nomor HP diubah di data pegawai. Email dapat Anda ganti sendiri lewat tombol Ganti Email.');
        $this->get('/staf')->assertSee(url('/staf/profil'));
    }

    public function test_wali_tidak_dapat_membuka_profil_panel(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create())->get('/staf/profil')->assertForbidden();
    }

    public function test_menu_portal_wali_hanya_untuk_akun_yang_juga_wali(): void
    {
        $this->get('/staf')->assertDontSee('Portal Wali');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create())
            ->get('/staf')
            ->assertSee('Portal Wali');
    }

    public function test_ganti_username(): void
    {
        Livewire::test(Profil::class)
            ->callAction('gantiUsername', data: ['username' => 'Bu.Siti'])
            ->assertHasNoActionErrors()
            ->assertNotified('Username disimpan.');

        $this->assertSame('bu.siti', $this->akun->fresh()->username);
    }

    public function test_username_tidak_boleh_dikosongkan_atau_bentrok(): void
    {
        Akun::factory()->create(['username' => 'dipakai']);

        Livewire::test(Profil::class)
            ->callAction('gantiUsername', data: ['username' => ''])
            ->assertHasActionErrors(['username' => 'required']);

        Livewire::test(Profil::class)
            ->callAction('gantiUsername', data: ['username' => 'DIPAKAI'])
            ->assertNotified('Username sudah dipakai akun lain.');

        Livewire::test(Profil::class)
            ->callAction('gantiUsername', data: ['username' => 'siti@rumah'])
            ->assertNotified('Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda minus.');

        $this->assertSame('siti', $this->akun->fresh()->username);
    }

    public function test_pesan_ketersediaan_username_di_dialog(): void
    {
        Akun::factory()->create(['username' => 'dipakai']);
        $halaman = Livewire::test(Profil::class)->instance();
        $this->assertInstanceOf(Profil::class, $halaman);

        $this->assertSame('Username tersedia.', $halaman->pesanUsername('bu.siti'));
        $this->assertSame('Username sudah dipakai akun lain.', $halaman->pesanUsername('Dipakai'));
        $this->assertSame('Ini username Anda saat ini.', $halaman->pesanUsername('SITI'));
        $this->assertStringContainsString('3–50 karakter', $halaman->pesanUsername('ab'));
        $this->assertStringContainsString('tidak boleh kosong', $halaman->pesanUsername(null));
    }

    public function test_panel_memuat_skrip_pesan_validasi_peramban(): void
    {
        // Alamat skripnya berbeda saat server Vite menyala (public/hot) dan saat aset sudah dibangun.
        $this->assertMatchesRegularExpression(
            '#build/assets/validasi-|resources/js/validasi\.js#',
            $this->get('/staf/profil')->assertOk()->getContent(),
        );
    }

    public function test_ganti_kata_sandi_butuh_kata_sandi_lama_dan_mengeluarkan_sesi_lain(): void
    {
        $this->sesiPerangkatLain();

        Livewire::test(Profil::class)
            ->callAction('gantiKataSandi', data: [
                'kata_sandi_lama' => 'salah',
                'kata_sandi' => 'sandi-baru-2027',
                'kata_sandi_confirmation' => 'sandi-baru-2027',
            ])
            ->assertNotified('Kata sandi lama salah.');

        $this->assertTrue(Hash::check('password', $this->akun->fresh()->password));
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-ponsel']);

        Livewire::test(Profil::class)
            ->callAction('gantiKataSandi', data: [
                'kata_sandi_lama' => 'password',
                'kata_sandi' => 'sandi-baru-2027',
                'kata_sandi_confirmation' => 'sandi-baru-2027',
            ])
            ->assertNotified('Kata sandi diganti.');

        $this->assertTrue(Hash::check('sandi-baru-2027', $this->akun->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-ponsel']);
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-orang-lain']);
        $this->assertNotSame('token-lama', $this->akun->fresh()->remember_token);
        $this->assertAuthenticatedAs($this->akun);
    }

    public function test_keluar_dari_semua_perangkat_butuh_kata_sandi(): void
    {
        $this->sesiPerangkatLain();

        Livewire::test(Profil::class)
            ->callAction('keluarSemuaPerangkat', data: ['kata_sandi' => 'salah'])
            ->assertNotified('Kata sandi salah.');
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-ponsel']);

        Livewire::test(Profil::class)
            ->callAction('keluarSemuaPerangkat', data: ['kata_sandi' => 'password'])
            ->assertNotified('Perangkat lain sudah dikeluarkan.');

        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-ponsel']);
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-orang-lain']);
        $this->assertNotSame('token-lama', $this->akun->fresh()->remember_token);
        $this->assertAuthenticatedAs($this->akun);
    }

    public function test_ganti_email_mengirim_tautan_ke_email_baru(): void
    {
        Notification::fake();

        Livewire::test(Profil::class)
            ->callAction('gantiEmail', data: ['email_baru' => 'siti.baru@contoh.test', 'kata_sandi' => 'password'])
            ->assertNotified('Silakan cek email baru Anda untuk konfirmasi.');

        Notification::assertSentOnDemand(TautanGantiEmail::class, fn ($n, $saluran, $penerima) => $penerima->routes['mail'] === 'siti.baru@contoh.test');
        $this->assertSame('siti@contoh.test', $this->akun->fresh()->email);
    }

    public function test_profil_pegawai_memakai_tab_rincian_dan_semua_tombol_di_kartu_akun_masuk(): void
    {
        Pegawai::query()->create(['nama' => 'Bu Siti', 'akun_id' => $this->akun->id, 'jabatan' => 'Guru Kelas', 'nik' => '3215010101900001']);

        $html = $this->get('/staf/profil')->assertOk()
            ->assertSee('Ringkasan')->assertSee('Identitas')->assertSee('Akun dan Absensi')
            ->assertSee('Guru Kelas')->assertDontSee('3215010101900001')
            ->assertSee('Ganti Username')->assertSee('Ganti Email')
            ->getContent();

        // Satu bilah tombol saja (di kartu Akun Masuk), bukan juga di kepala profil.
        $this->assertSame(1, substr_count((string) $html, 'telaga-aksi-kartu-ponsel'));
        $this->assertSame(1, substr_count((string) $html, 'Akun Masuk'));
    }

    public function test_profil_akun_tanpa_data_pegawai_hanya_memuat_tab_akun(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create(['nama' => 'Admin Uji', 'email' => 'admin@contoh.test']);
        $this->actingAs($admin);

        $this->get('/staf/profil')->assertOk()
            ->assertSee('Admin Uji')->assertSee('admin@contoh.test')->assertSee('Akun Masuk')
            ->assertDontSee('Ringkasan')->assertDontSee('Identitas')->assertDontSee('Akun dan Absensi')
            ->assertSee('Ganti Kata Sandi');

        Livewire::test(Profil::class)->assertActionHidden('unduhBiodata')
            ->callAction('gantiUsername', data: ['username' => 'admin.uji'])
            ->assertNotified('Username disimpan.');
    }

    public function test_kolom_foto_tabel_pegawai_tersembunyi_secara_bawaan(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());

        $halaman = Livewire::test(DaftarPegawai::class)->instance();
        $this->assertInstanceOf(HasTable::class, $halaman);
        $tabel = $halaman->getTable();

        $this->assertTrue($tabel->getColumn('foto')->isToggledHiddenByDefault());
        $this->assertTrue($tabel->getColumn('foto')->isToggleable());
    }
}
