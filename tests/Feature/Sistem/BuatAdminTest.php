<?php

namespace Tests\Feature\Sistem;

use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Perintah telaga:buat-admin untuk pemasangan pertama (arsi 9).
 */
class BuatAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_membuat_admin_yang_langsung_aktif(): void
    {
        $this->palsukanLayananLuar();

        $this->artisan('telaga:buat-admin')
            ->expectsQuestion('Nama', 'Pemilik Projek')
            ->expectsQuestion('Email', 'Admin@Contoh.test')
            ->expectsQuestion('Nomor HP', '081234567890')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'telaga-aman-2027')
            ->assertSuccessful();

        $akun = Akun::query()->where('email', 'admin@contoh.test')->firstOrFail();
        $this->assertSame(Akun::STATUS_AKTIF, $akun->status);
        $this->assertTrue($akun->adalahAdmin());
        $this->assertTrue(Hash::check('telaga-aman-2027', $akun->password));
    }

    public function test_email_yang_sudah_dipakai_ditolak(): void
    {
        $this->palsukanLayananLuar();
        Akun::factory()->create(['email' => 'admin@contoh.test']);

        $this->artisan('telaga:buat-admin')
            ->expectsQuestion('Nama', 'Pemilik Projek')
            ->expectsQuestion('Email', 'admin@contoh.test')
            ->expectsQuestion('Nomor HP', '081234567890')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'telaga-aman-2027')
            ->assertFailed();

        $this->assertSame(1, Akun::count());
    }

    public function test_kata_sandi_pendek_ditolak(): void
    {
        $this->palsukanLayananLuar();
        $this->artisan('telaga:buat-admin')
            ->expectsQuestion('Nama', 'Pemilik Projek')
            ->expectsQuestion('Email', 'admin@contoh.test')
            ->expectsQuestion('Nomor HP', '081234567890')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'pendek')
            ->assertFailed();

        $this->assertSame(0, Akun::count());
    }

    public function test_kata_sandi_yang_pernah_bocor_ditolak(): void
    {
        $this->palsukanLayananLuar(kataSandiBocor: 'password123');

        $this->artisan('telaga:buat-admin')
            ->expectsQuestion('Nama', 'Pemilik Projek')
            ->expectsQuestion('Email', 'admin@contoh.test')
            ->expectsQuestion('Nomor HP', '081234567890')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'password123')
            ->assertFailed();

        $this->assertSame(0, Akun::count());
    }

    public function test_ditolak_jika_peran_bawaan_belum_diisi(): void
    {
        Peran::query()->delete();

        $this->artisan('telaga:buat-admin')->assertFailed();
    }
}
