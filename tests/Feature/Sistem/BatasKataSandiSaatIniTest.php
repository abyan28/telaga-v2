<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\GantiKataSandi;
use App\Actions\Sistem\KeluarDariPerangkatLain;
use App\Actions\Sistem\MintaGantiEmail;
use App\Actions\Sistem\PeriksaKataSandiSaatIni;
use App\Models\Sistem\Akun;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Batas percobaan kata sandi saat ini di Ganti Kata Sandi, Ganti Email, dan Keluar dari Perangkat Lain (spec 10.1,
 * Keputusan 1): 10 kata sandi salah per 15 menit per akun, dihitung bersama ketiga tindakan.
 */
class BatasKataSandiSaatIniTest extends TestCase
{
    use RefreshDatabase;

    private const PESAN_TUNGGU = 'Terlalu banyak percobaan kata sandi. Coba lagi dalam 15 menit.';

    protected function setUp(): void
    {
        parent::setUp();

        // Pemeriksaan kata sandi bocor (Have I Been Pwned) tidak memanggil jaringan sungguhan.
        Http::fake();
        Notification::fake();
    }

    /**
     * Menjalankan tindakan dan mengembalikan pesan galat pertamanya, atau null jika berhasil.
     */
    private function pesan(Closure $tindakan): ?string
    {
        try {
            $tindakan();
        } catch (ValidationException $galat) {
            return (string) collect($galat->errors())->flatten()->first();
        }

        return null;
    }

    /**
     * Keluar dari perangkat lain dengan kata sandi tertentu.
     */
    private function keluar(Akun $akun, string $kataSandi): ?string
    {
        return $this->pesan(fn () => app(KeluarDariPerangkatLain::class)->handle($akun, $kataSandi, null));
    }

    /**
     * Ganti kata sandi dengan kata sandi lama tertentu.
     */
    private function gantiKataSandi(Akun $akun, string $lama): ?string
    {
        return $this->pesan(fn () => app(GantiKataSandi::class)->handle($akun, [
            'kata_sandi_lama' => $lama,
            'kata_sandi' => 'sandi-baru-2027',
            'kata_sandi_confirmation' => 'sandi-baru-2027',
        ], null));
    }

    /**
     * Minta ganti email dengan kata sandi tertentu.
     */
    private function gantiEmail(Akun $akun, string $kataSandi): ?string
    {
        return $this->pesan(fn () => app(MintaGantiEmail::class)->handle($akun, ['email_baru' => 'baru@contoh.test', 'kata_sandi' => $kataSandi]));
    }

    public function test_sepuluh_kata_sandi_salah_membuat_kata_sandi_benar_pun_ditolak_sampai_waktunya_habis(): void
    {
        $akun = Akun::factory()->create();

        for ($i = 0; $i < PeriksaKataSandiSaatIni::BATAS; $i++) {
            $this->assertSame('Kata sandi lama salah.', $this->gantiKataSandi($akun, 'salah-'.$i));
        }

        $this->assertSame(self::PESAN_TUNGGU, $this->gantiKataSandi($akun, 'password'));
        $this->assertTrue(Hash::check('password', $akun->fresh()->password));

        $this->travel(PeriksaKataSandiSaatIni::RENTANG_DETIK + 1)->seconds();

        $this->assertNull($this->gantiKataSandi($akun->fresh(), 'password'));
        $this->assertTrue(Hash::check('sandi-baru-2027', $akun->fresh()->password));
    }

    public function test_batas_dihitung_bersama_ketiga_tindakan(): void
    {
        $akun = Akun::factory()->create();

        for ($i = 0; $i < 4; $i++) {
            $this->assertSame('Kata sandi lama salah.', $this->gantiKataSandi($akun, 'salah'));
        }

        for ($i = 0; $i < 3; $i++) {
            $this->assertSame('Kata sandi salah.', $this->gantiEmail($akun, 'salah'));
            $this->assertSame('Kata sandi salah.', $this->keluar($akun, 'salah'));
        }

        $this->assertSame(self::PESAN_TUNGGU, $this->keluar($akun, 'password'));
        $this->assertSame(self::PESAN_TUNGGU, $this->gantiEmail($akun, 'password'));
        Notification::assertNothingSent();
    }

    public function test_kata_sandi_benar_mengosongkan_hitungan(): void
    {
        $akun = Akun::factory()->create();

        for ($i = 0; $i < PeriksaKataSandiSaatIni::BATAS - 1; $i++) {
            $this->keluar($akun, 'salah');
        }

        $this->assertNull($this->keluar($akun, 'password'));

        for ($i = 0; $i < PeriksaKataSandiSaatIni::BATAS - 1; $i++) {
            $this->keluar($akun, 'salah');
        }

        $this->assertNull($this->keluar($akun, 'password'));
    }

    public function test_batas_satu_akun_tidak_berlaku_untuk_akun_lain(): void
    {
        $akun = Akun::factory()->create();
        $lain = Akun::factory()->create();

        for ($i = 0; $i < PeriksaKataSandiSaatIni::BATAS; $i++) {
            $this->keluar($akun, 'salah');
        }

        $this->assertSame(self::PESAN_TUNGGU, $this->keluar($akun, 'password'));
        $this->assertNull($this->keluar($lain, 'password'));
    }
}
