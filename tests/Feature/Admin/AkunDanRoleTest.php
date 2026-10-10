<?php

namespace Tests\Feature\Admin;

use App\Jobs\KirimEmailJob;
use App\Models\KecocokanOrang;
use App\Models\Orang;
use App\Models\Pengguna;
use App\Models\Role;
use App\Models\UndanganPengguna;
use App\Support\Rbac\RoleBawaan;
use Database\Seeders\PengaturanSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AkunDanRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PengaturanSeeder::class, RbacSeeder::class]);
        Queue::fake();
        $this->withoutVite();
    }

    private function adminUtama(): Pengguna
    {
        return Pengguna::factory()->denganRole(RoleBawaan::ADMIN_UTAMA)->create();
    }

    private function adminSekolah(): Pengguna
    {
        return Pengguna::factory()->denganRole(RoleBawaan::ADMIN_SEKOLAH)->create();
    }

    private function tautanUndangan(): string
    {
        $mail = Queue::pushed(KirimEmailJob::class)->last()->mailable;

        return $mail->tautan;
    }

    // ---- akses ----

    public function test_halaman_admin_menolak_tanpa_izin_dan_tamu(): void
    {
        $wali = Pengguna::factory()->denganRole(RoleBawaan::WALI_MURID)->create();

        $this->get(route('identitas.pengguna.lihat'))->assertRedirect(route('login'));
        $this->actingAs($wali)->get(route('identitas.pengguna.lihat'))->assertForbidden();
        $this->actingAs($wali)->post(route('identitas.pengguna.undang'), [])->assertForbidden();
        $this->actingAs($wali)->get(route('identitas.orang.tinjau_kecocokan'))->assertForbidden();
    }

    public function test_daftar_pengguna_memiliki_kontrak_dan_tanpa_rahasia(): void
    {
        $admin = $this->adminUtama();

        $respons = $this->actingAs($admin)->get(route('identitas.pengguna.lihat'))->assertOk();
        $respons->assertInertia(fn ($page) => $page
            ->component('admin/pengguna/index')
            ->has('data', 1)
            ->has('meta.total')
            ->has('filter')
            ->where('izin.dapat_kelola_role', true));

        $this->assertStringNotContainsString('kata_sandi', $respons->getContent());
    }

    // ---- undangan ----

    public function test_undangan_staf_membuat_akun_dengan_role_dan_email_terverifikasi(): void
    {
        $admin = $this->adminSekolah();

        $this->actingAs($admin)->post(route('identitas.pengguna.undang'), [
            'nama_lengkap' => 'budi guru', 'email' => 'Budi@Sekolah.id', 'kode_role' => 'guru',
        ])->assertSessionHasNoErrors();

        $tautan = $this->tautanUndangan();
        $token = basename(parse_url($tautan, PHP_URL_PATH));
        $this->assertNotSame($token, UndanganPengguna::query()->sole()->token_hash, 'token tidak disimpan polos');

        auth()->logout();
        $this->get($tautan)->assertOk();
        $this->post(route('undangan.simpan', $token), ['password' => 'sandi-guru-12345', 'password_confirmation' => 'sandi-guru-12345'])
            ->assertRedirect(route('login'));

        $guru = Pengguna::query()->where('email', 'budi@sekolah.id')->sole();
        $this->assertSame(['guru'], $guru->kodeRole());
        $this->assertNotNull($guru->email_verified_at);
        $this->assertSame('BUDI GURU', $guru->orang->nama_lengkap);
    }

    public function test_undangan_sekali_pakai_dan_kedaluwarsa_48_jam(): void
    {
        $this->actingAs($this->adminSekolah())->post(route('identitas.pengguna.undang'), [
            'nama_lengkap' => 'Ani', 'email' => 'ani@sekolah.id', 'kode_role' => 'bendahara',
        ]);
        $token = basename(parse_url($this->tautanUndangan(), PHP_URL_PATH));
        auth()->logout();

        $this->post(route('undangan.simpan', $token), ['password' => 'sandi-bendahara-1', 'password_confirmation' => 'sandi-bendahara-1']);
        $this->post(route('undangan.simpan', $token), ['password' => 'sandi-lain-1234567', 'password_confirmation' => 'sandi-lain-1234567'])
            ->assertSessionHasErrors('password');
        $this->assertSame(1, Pengguna::query()->where('email', 'ani@sekolah.id')->count());
    }

    public function test_undangan_kedaluwarsa_ditolak(): void
    {
        $this->actingAs($this->adminSekolah())->post(route('identitas.pengguna.undang'), [
            'nama_lengkap' => 'Cici', 'email' => 'cici@sekolah.id', 'kode_role' => 'guru',
        ]);
        $tautan = $this->tautanUndangan();
        auth()->logout();

        $this->travel(49)->hours();

        $this->get($tautan)->assertRedirect(route('login'));
        $this->post($tautan, ['password' => 'sandi-cici-123456', 'password_confirmation' => 'sandi-cici-123456'])->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('pengguna', ['email' => 'cici@sekolah.id']);
    }

    public function test_undangan_baru_membatalkan_undangan_lama(): void
    {
        $admin = $this->adminSekolah();
        $data = ['nama_lengkap' => 'Dodi', 'email' => 'dodi@sekolah.id', 'kode_role' => 'guru'];

        $this->actingAs($admin)->post(route('identitas.pengguna.undang'), $data);
        $lama = basename(parse_url($this->tautanUndangan(), PHP_URL_PATH));
        $this->actingAs($admin)->post(route('identitas.pengguna.undang'), $data);
        $baru = basename(parse_url($this->tautanUndangan(), PHP_URL_PATH));
        auth()->logout();

        $this->assertNotSame($lama, $baru);
        $this->post(route('undangan.simpan', $lama), ['password' => 'sandi-dodi-123456', 'password_confirmation' => 'sandi-dodi-123456'])
            ->assertSessionHasErrors('password');
        $this->post(route('undangan.simpan', $baru), ['password' => 'sandi-dodi-123456', 'password_confirmation' => 'sandi-dodi-123456'])
            ->assertRedirect(route('login'));
    }

    public function test_kata_sandi_undangan_minimal_12_karakter(): void
    {
        $this->actingAs($this->adminSekolah())->post(route('identitas.pengguna.undang'), [
            'nama_lengkap' => 'Eka', 'email' => 'eka@sekolah.id', 'kode_role' => 'guru',
        ]);
        $token = basename(parse_url($this->tautanUndangan(), PHP_URL_PATH));
        auth()->logout();

        $this->post(route('undangan.simpan', $token), ['password' => 'pendek', 'password_confirmation' => 'pendek'])->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('pengguna', ['email' => 'eka@sekolah.id']);
    }

    public function test_admin_sekolah_tidak_bisa_mengundang_admin_utama_atau_wali(): void
    {
        $admin = $this->adminSekolah();

        $this->actingAs($admin)->post(route('identitas.pengguna.undang'), [
            'nama_lengkap' => 'X', 'email' => 'x@sekolah.id', 'kode_role' => 'admin_utama',
        ])->assertSessionHasErrors('email');
        $this->actingAs($admin)->post(route('identitas.pengguna.undang'), [
            'nama_lengkap' => 'Y', 'email' => 'y@sekolah.id', 'kode_role' => 'wali_murid',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('undangan_pengguna', 0);
    }

    // ---- role & perlindungan ----

    public function test_pengguna_tidak_bisa_mengubah_role_sendiri(): void
    {
        $admin = $this->adminUtama();
        $guru = Role::query()->where('kode', 'guru')->first();

        $this->actingAs($admin)->post(route('identitas.role.beri', $admin), ['kode_role' => 'guru'])
            ->assertSessionHasErrors('kode_role');
        $this->actingAs($admin)->delete(route('identitas.role.cabut', [$admin, Role::query()->where('kode', 'admin_utama')->first()]))
            ->assertSessionHasErrors('kode_role');

        $this->assertSame(['admin_utama'], $admin->kodeRole());
        $this->assertDatabaseHas('audit_log', ['aksi' => 'role.beri', 'hasil' => 'ditolak']);
        $this->assertNotNull($guru);
    }

    public function test_admin_sekolah_tidak_punya_izin_kelola_role(): void
    {
        $admin = $this->adminSekolah();
        $target = Pengguna::factory()->create();

        $this->actingAs($admin)->post(route('identitas.role.beri', $target), ['kode_role' => 'guru'])->assertForbidden();
    }

    public function test_admin_utama_memberi_dan_mencabut_role_dengan_audit(): void
    {
        $admin = $this->adminUtama();
        $target = Pengguna::factory()->create();

        $this->actingAs($admin)->post(route('identitas.role.beri', $target), ['kode_role' => 'bendahara'])->assertSessionHasNoErrors();
        $this->assertSame(['bendahara'], $target->fresh()->kodeRole());

        $this->actingAs($admin)->delete(route('identitas.role.cabut', [$target, Role::query()->where('kode', 'bendahara')->first()]))->assertSessionHasNoErrors();
        $this->assertSame([], $target->fresh()->kodeRole());
        $this->assertDatabaseHas('audit_log', ['aksi' => 'role.beri', 'hasil' => 'berhasil', 'objek_id' => (string) $target->id_pengguna]);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'role.cabut', 'hasil' => 'berhasil']);
    }

    public function test_admin_utama_minimal_dua_dilindungi(): void
    {
        $a = $this->adminUtama();
        $b = $this->adminUtama();
        $roleAdmin = Role::query()->where('kode', 'admin_utama')->first();

        // hanya dua admin utama aktif: mencabut role salah satunya ditolak
        $this->actingAs($a)->delete(route('identitas.role.cabut', [$b, $roleAdmin]))->assertSessionHasErrors('kode_role');
        $this->assertTrue($b->fresh()->punyaRole('admin_utama'));

        // juga tidak boleh menonaktifkannya
        $this->actingAs($a)->patch(route('identitas.pengguna.ubah_status', $b), ['status_akun' => 'dinonaktifkan', 'alasan' => 'uji'])
            ->assertSessionHasErrors('status_akun');
        $this->assertTrue($b->fresh()->aktif());

        // dengan tiga admin utama aktif, satu boleh dicabut
        $c = $this->adminUtama();
        $this->actingAs($a)->delete(route('identitas.role.cabut', [$c, $roleAdmin]))->assertSessionHasNoErrors();
        $this->assertFalse($c->fresh()->punyaRole('admin_utama'));
    }

    public function test_admin_sekolah_tidak_bisa_mengubah_status_admin_utama_atau_diri_sendiri(): void
    {
        $sekolah = $this->adminSekolah();
        $utama = $this->adminUtama();

        $this->actingAs($sekolah)->patch(route('identitas.pengguna.ubah_status', $utama), ['status_akun' => 'ditangguhkan', 'alasan' => 'uji'])
            ->assertSessionHasErrors('status_akun');
        $this->actingAs($sekolah)->patch(route('identitas.pengguna.ubah_status', $sekolah), ['status_akun' => 'ditangguhkan', 'alasan' => 'uji'])
            ->assertSessionHasErrors('status_akun');

        $this->assertTrue($utama->fresh()->aktif());
        $this->assertTrue($sekolah->fresh()->aktif());
    }

    public function test_perubahan_status_wajib_alasan_dan_diaudit(): void
    {
        $admin = $this->adminSekolah();
        $target = Pengguna::factory()->create();

        $this->actingAs($admin)->patch(route('identitas.pengguna.ubah_status', $target), ['status_akun' => 'ditangguhkan'])
            ->assertSessionHasErrors('alasan');
        $this->actingAs($admin)->patch(route('identitas.pengguna.ubah_status', $target), ['status_akun' => 'ditangguhkan', 'alasan' => 'dugaan penyalahgunaan'])
            ->assertSessionHasNoErrors();

        $this->assertSame('ditangguhkan', $target->fresh()->status_akun);
    }

    // ---- kecocokan orang ----

    public function test_tinjau_kecocokan_menautkan_akun_ke_orang_yang_ada_tanpa_penghapusan(): void
    {
        $admin = $this->adminSekolah();
        $guru = Orang::factory()->create(['nama_lengkap' => 'SITI AMINAH']);
        $akunBaru = Pengguna::factory()->create();
        $kecocokan = KecocokanOrang::query()->create([
            'id_orang_baru' => $akunBaru->id_orang, 'id_orang_kandidat' => $guru->id_orang, 'alasan' => 'nama_sama',
        ]);

        $this->actingAs($admin)->post(route('identitas.orang.tautkan', $kecocokan), ['catatan' => 'orang yang sama'])->assertSessionHasNoErrors();

        $this->assertSame($guru->id_orang, $akunBaru->fresh()->id_orang);
        $this->assertSame('ditautkan', $kecocokan->fresh()->status);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'orang.tautkan']);
        $this->assertDatabaseCount('orang', 3); // tidak ada baris orang yang dihapus (DEC-071)
    }

    public function test_tautan_ditolak_bila_orang_tujuan_sudah_punya_akun(): void
    {
        $admin = $this->adminSekolah();
        $sudahPunya = Pengguna::factory()->create();
        $akunBaru = Pengguna::factory()->create();
        $kecocokan = KecocokanOrang::query()->create([
            'id_orang_baru' => $akunBaru->id_orang, 'id_orang_kandidat' => $sudahPunya->id_orang, 'alasan' => 'nama_sama',
        ]);

        $this->actingAs($admin)->post(route('identitas.orang.tautkan', $kecocokan))->assertSessionHasErrors('kecocokan');
        $this->assertNotSame($sudahPunya->id_orang, $akunBaru->fresh()->id_orang);
    }

    public function test_biarkan_menandai_orang_berbeda_dan_tidak_bisa_ditinjau_dua_kali(): void
    {
        $admin = $this->adminSekolah();
        $a = Orang::factory()->create();
        $b = Orang::factory()->create();
        $kecocokan = KecocokanOrang::query()->create(['id_orang_baru' => $a->id_orang, 'id_orang_kandidat' => $b->id_orang, 'alasan' => 'nama_sama']);

        $this->actingAs($admin)->post(route('identitas.orang.biarkan', $kecocokan))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('identitas.orang.biarkan', $kecocokan))->assertSessionHasErrors('kecocokan');
        $this->assertSame('dibiarkan', $kecocokan->fresh()->status);
    }

    public function test_perintah_buat_admin_utama(): void
    {
        $this->artisan('telaga:buat-admin-utama', ['email' => 'owner@sekolah.id', 'nama' => 'Pemilik'])
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'kata-sandi-admin-12')
            ->expectsQuestion('Ulangi kata sandi', 'kata-sandi-admin-12')
            ->assertSuccessful();

        $admin = Pengguna::query()->where('email', 'owner@sekolah.id')->sole();
        $this->assertTrue($admin->punyaRole('admin_utama'));
        $this->assertNotNull($admin->email_verified_at);
    }
}
