<?php

namespace Tests\Feature\Sistem;

use App\Models\Sistem\Akun;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AkunTest extends TestCase
{
    use RefreshDatabase;

    /** Tabel akun menggantikan users, tabel teknis bawaan tetap bernama asli. */
    public function test_tabel_akun_menggantikan_users(): void
    {
        $this->assertTrue(Schema::hasTable('akun'));
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('sessions'));
        $this->assertTrue(Schema::hasTable('password_reset_tokens'));
        $this->assertSame('akun', (new Akun)->getTable());
    }

    /** Login lewat guard web memakai tabel akun. */
    public function test_login_berhasil_dengan_email_dan_kata_sandi_benar(): void
    {
        $akun = Akun::factory()->create(['email' => 'budi@example.com']);

        $this->assertTrue(Auth::attempt(['email' => 'budi@example.com', 'password' => 'password']));
        $this->assertTrue(Auth::user()->is($akun));
    }

    public function test_login_gagal_dengan_kata_sandi_salah(): void
    {
        Akun::factory()->create(['email' => 'budi@example.com']);

        $this->assertFalse(Auth::attempt(['email' => 'budi@example.com', 'password' => 'salah']));
        $this->assertGuest();
    }

    /** Akun yang belum diaktifkan belum punya kata sandi, sehingga tidak bisa login. */
    public function test_akun_belum_aktif_tidak_dapat_login(): void
    {
        Akun::factory()->belumAktif()->create(['email' => 'siti@example.com']);

        $this->assertFalse(Auth::attempt(['email' => 'siti@example.com', 'password' => '']));
        $this->assertGuest();
    }

    public function test_halaman_yang_dilindungi_mengenali_akun_yang_login(): void
    {
        $akun = Akun::factory()->create();

        $this->actingAs($akun);

        $this->assertAuthenticatedAs($akun);
    }

    public function test_kata_sandi_disimpan_sebagai_hash(): void
    {
        $akun = Akun::factory()->create(['password' => 'rahasia-123']);

        $this->assertNotSame('rahasia-123', $akun->fresh()->password);
        $this->assertTrue(Hash::check('rahasia-123', $akun->fresh()->password));
    }

    public function test_kata_sandi_dan_token_tidak_ikut_dalam_array(): void
    {
        $arr = Akun::factory()->create()->toArray();

        $this->assertArrayNotHasKey('password', $arr);
        $this->assertArrayNotHasKey('remember_token', $arr);
    }

    public function test_email_disimpan_huruf_kecil(): void
    {
        $akun = Akun::factory()->create(['email' => '  Budi@Example.COM ']);

        $this->assertSame('budi@example.com', $akun->fresh()->email);
    }

    public function test_email_ganda_ditolak_tanpa_membedakan_huruf_besar_kecil(): void
    {
        Akun::factory()->create(['email' => 'budi@example.com']);

        $this->expectException(QueryException::class);
        Akun::factory()->create(['email' => 'BUDI@example.com']);
    }

    public function test_username_ganda_ditolak_tanpa_membedakan_huruf_besar_kecil(): void
    {
        Akun::factory()->create(['username' => 'budi']);

        $this->expectException(QueryException::class);
        Akun::factory()->create(['username' => 'BUDI']);
    }

    public function test_username_yang_tidak_diisi_dibuat_dari_email(): void
    {
        $pertama = Akun::factory()->create(['email' => 'budi@contoh.test', 'username' => null]);
        $kedua = Akun::factory()->create(['email' => 'budi@yahoo.test', 'username' => null]);

        $this->assertSame('budi', $pertama->username);
        $this->assertSame('budi2', $kedua->username);
    }

    public function test_status_bawaan_akun_baru_adalah_belum_aktif(): void
    {
        $akun = Akun::create(['nama' => 'Siti', 'email' => 'siti@example.com'])->fresh();

        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->status);
        $this->assertFalse($akun->wajib_absen);
        $this->assertNull($akun->password);
    }
}
