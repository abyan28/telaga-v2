<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\AturanIsianAkun;
use App\Actions\Sistem\UsernameAkun;
use App\Models\Sistem\Akun;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Username wajib ada: dibuat otomatis dari email, dan ketersediaannya dapat dicek (alur 3, Keputusan 6).
 */
class UsernameAkunTest extends TestCase
{
    use RefreshDatabase;

    private function pembuat(): UsernameAkun
    {
        return app(UsernameAkun::class);
    }

    public function test_saran_diambil_dari_bagian_depan_email(): void
    {
        $this->assertSame('budi.santoso', $this->pembuat()->saran('Budi.Santoso@Gmail.com'));
        $this->assertSame('anisekolah', $this->pembuat()->saran('ani+sekolah@contoh.test'));
        $this->assertSame('siti_aminah-2', $this->pembuat()->saran('  siti_aminah-2@contoh.test '));
    }

    public function test_saran_untuk_email_yang_terlalu_pendek_atau_tanpa_karakter_sah(): void
    {
        $this->assertSame('a00', $this->pembuat()->saran('a@contoh.test'));
        $this->assertSame('ab0', $this->pembuat()->saran('ab@contoh.test'));
        $this->assertSame('akun', $this->pembuat()->saran('+++@contoh.test'));
    }

    public function test_saran_dipotong_agar_muat_di_50_karakter_termasuk_angka_urutan(): void
    {
        $panjang = str_repeat('a', 80).'@contoh.test';

        $this->assertSame(str_repeat('a', 45), $this->pembuat()->saran($panjang));

        Akun::factory()->create(['username' => str_repeat('a', 45)]);

        $this->assertSame(str_repeat('a', 45).'2', $this->pembuat()->saran($panjang));
    }

    public function test_saran_menambah_angka_jika_sudah_dipakai(): void
    {
        Akun::factory()->create(['username' => 'budi']);
        $this->assertSame('budi2', $this->pembuat()->saran('budi@yahoo.com'));

        Akun::factory()->create(['username' => 'budi2']);
        $this->assertSame('budi3', $this->pembuat()->saran('BUDI@gmail.com'));
    }

    public function test_saran_untuk_akun_sendiri_tidak_dianggap_bentrok(): void
    {
        $akun = Akun::factory()->create(['email' => 'budi@contoh.test']);

        $this->assertSame('budi', $akun->username);
        $this->assertSame('budi', $this->pembuat()->saran('budi@contoh.test', $akun->id));
        $this->assertSame('budi2', $this->pembuat()->saran('budi@contoh.test'));
    }

    public function test_akun_baru_tanpa_username_mendapat_username_dari_email(): void
    {
        $akun = Akun::create(['nama' => 'Budi', 'email' => 'Budi.Santoso@contoh.test']);

        $this->assertSame('budi.santoso', $akun->fresh()->username);
    }

    public function test_dua_akun_dengan_bagian_depan_email_sama_mendapat_username_berbeda(): void
    {
        $pertama = Akun::create(['nama' => 'Budi A', 'email' => 'budi@gmail.com']);
        $kedua = Akun::create(['nama' => 'Budi B', 'email' => 'budi@yahoo.com']);
        $ketiga = Akun::create(['nama' => 'Budi C', 'email' => 'budi@contoh.test']);

        $this->assertSame(['budi', 'budi2', 'budi3'], [$pertama->username, $kedua->username, $ketiga->username]);
    }

    public function test_username_yang_diisi_atau_string_kosong_ditangani(): void
    {
        $diisi = Akun::create(['nama' => 'A', 'email' => 'a1@contoh.test', 'username' => 'Bu.Ani']);
        $kosong = Akun::create(['nama' => 'B', 'email' => 'bagus@contoh.test', 'username' => '']);

        $this->assertSame('bu.ani', $diisi->fresh()->username);
        $this->assertSame('bagus', $kosong->fresh()->username);
    }

    public function test_kolom_username_wajib_di_database(): void
    {
        $this->expectException(QueryException::class);

        DB::table('akun')->insert([
            'nama' => 'Tanpa Username',
            'email' => 'tanpa@contoh.test',
            'username' => null,
            'status' => 'aktif',
        ]);
    }

    public function test_status_ketersediaan_username(): void
    {
        $akun = Akun::factory()->create(['username' => 'bu.siti']);
        Akun::factory()->create(['username' => 'pak.budi']);
        $p = $this->pembuat();

        $this->assertSame(UsernameAkun::TERSEDIA, $p->status('bu.ani', $akun));
        $this->assertSame(UsernameAkun::TERSEDIA, $p->status('  Bu.Ani  ', $akun));
        $this->assertSame(UsernameAkun::DIPAKAI, $p->status('Pak.Budi', $akun));
        $this->assertSame(UsernameAkun::DIPAKAI, $p->status('pak.budi'));
        $this->assertSame(UsernameAkun::MILIK_SENDIRI, $p->status('BU.SITI', $akun));
    }

    public function test_status_tidak_valid_untuk_format_yang_salah(): void
    {
        $p = $this->pembuat();

        foreach ([null, '', '   ', 'ab', 'siti@rumah', 'bu siti', 'bu/siti', 'bu*siti', str_repeat('a', 51)] as $salah) {
            $this->assertSame(UsernameAkun::TIDAK_VALID, $p->status($salah), var_export($salah, true));
        }

        $this->assertSame(UsernameAkun::TERSEDIA, $p->status(str_repeat('a', 50)));
        $this->assertSame(UsernameAkun::TERSEDIA, $p->status('abc'));
    }

    public function test_setiap_status_punya_pesan(): void
    {
        foreach ([UsernameAkun::TERSEDIA, UsernameAkun::DIPAKAI, UsernameAkun::MILIK_SENDIRI, UsernameAkun::TIDAK_VALID] as $status) {
            $this->assertNotSame('', UsernameAkun::pesan($status));
        }
    }

    public function test_aturan_nomor_hp_hanya_angka_9_sampai_14_digit(): void
    {
        $periksa = fn (?string $nilai) => Validator::make(['no_hp' => $nilai], ['no_hp' => AturanIsianAkun::noHp()], AturanIsianAkun::pesanNoHp())->passes();

        foreach ([null, '', '081234567', '081234567890', '08123456789012'] as $sah) {
            $this->assertTrue($periksa($sah), var_export($sah, true));
        }

        foreach (['08123456', '0812345678901234', '0812-3456-7890', '+6281234567890', '08123abc890', '081 234 567 890'] as $salah) {
            $this->assertFalse($periksa($salah), $salah);
        }
    }
}
