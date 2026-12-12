<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\MasukAkun;
use App\Livewire\Sistem\LupaKataSandi;
use App\Models\Sistem\Akun;
use App\Notifications\Sistem\TautanAturUlangKataSandi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Batas percobaan login dan formulir publik yang mengirim email (arsi 4).
 */
class BatasPercobaanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Mencoba login dan mengembalikan pesan galatnya, atau null jika berhasil.
     */
    private function coba(string $identitas, string $kataSandi, string $ip): ?string
    {
        try {
            app(MasukAkun::class)->handle($identitas, $kataSandi, false, $ip);
            Auth::logout();

            return null;
        } catch (ValidationException $galat) {
            return $galat->errors()['identitas'][0];
        }
    }

    public function test_sepuluh_kali_gagal_per_menit_dari_satu_ip(): void
    {
        Akun::factory()->create(['email' => 'budi@contoh.test']);

        for ($i = 0; $i < MasukAkun::BATAS_PER_IP; $i++) {
            $this->assertSame(MasukAkun::GAGAL, $this->coba('budi@contoh.test', 'salah', '10.0.0.1'));
        }

        $this->assertStringContainsString('Terlalu banyak percobaan', (string) $this->coba('budi@contoh.test', 'password', '10.0.0.1'));
        $this->assertNull($this->coba('budi@contoh.test', 'password', '10.0.0.2'), 'IP lain masih boleh');

        $this->travel(61)->seconds();
        $this->assertNull($this->coba('budi@contoh.test', 'password', '10.0.0.1'), 'Setelah satu menit boleh lagi');
    }

    public function test_dua_puluh_kali_gagal_dalam_15_menit_dari_ip_mana_pun(): void
    {
        Akun::factory()->create(['email' => 'budi@contoh.test']);

        for ($i = 0; $i < MasukAkun::BATAS_PER_AKUN; $i++) {
            $this->coba('budi@contoh.test', 'salah', '10.0.1.'.$i);
        }

        $this->assertStringContainsString('Terlalu banyak percobaan', (string) $this->coba('budi@contoh.test', 'password', '10.9.9.9'));
        $this->assertStringContainsString('menit', (string) $this->coba('budi@contoh.test', 'password', '10.9.9.9'));

        $this->travel(15)->minutes();
        $this->travel(1)->seconds();
        $this->assertNull($this->coba('budi@contoh.test', 'password', '10.9.9.9'));
    }

    public function test_pesan_menyebut_batas_yang_paling_lama_saat_kedua_batas_terlampaui(): void
    {
        // Laporan tahap 0-2 L3: pesan menyebut "52 detik" padahal akun masih terkunci belasan menit.
        Akun::factory()->create(['email' => 'budi@contoh.test']);

        for ($i = 0; $i < MasukAkun::BATAS_PER_IP; $i++) {
            $this->coba('budi@contoh.test', 'salah', '10.0.0.1');
        }

        $this->travel(61)->seconds();

        for ($i = 0; $i < MasukAkun::BATAS_PER_IP; $i++) {
            $this->coba('budi@contoh.test', 'salah', '10.0.0.1');
        }

        // Batas per IP (1 menit) dan per akun (15 menit sejak gagal pertama) sama-sama aktif.
        $this->assertSame('Terlalu banyak percobaan masuk. Coba lagi dalam 14 menit.', $this->coba('budi@contoh.test', 'password', '10.0.0.1'));
    }

    public function test_identitas_tak_dikenal_juga_dibatasi(): void
    {
        for ($i = 0; $i < MasukAkun::BATAS_PER_IP; $i++) {
            $this->coba('hantu', 'salah', '10.0.0.1');
        }

        $this->assertStringContainsString('Terlalu banyak percobaan', (string) $this->coba('hantu', 'salah', '10.0.0.1'));
    }

    public function test_login_berhasil_menghapus_hitungan(): void
    {
        Akun::factory()->create(['email' => 'budi@contoh.test']);

        for ($i = 0; $i < MasukAkun::BATAS_PER_IP - 1; $i++) {
            $this->coba('budi@contoh.test', 'salah', '10.0.0.1');
        }

        $this->assertNull($this->coba('budi@contoh.test', 'password', '10.0.0.1'));

        for ($i = 0; $i < MasukAkun::BATAS_PER_IP - 1; $i++) {
            $this->assertSame(MasukAkun::GAGAL, $this->coba('budi@contoh.test', 'salah', '10.0.0.1'));
        }
    }

    public function test_lupa_kata_sandi_dibatasi_lima_kali_per_email_per_jam(): void
    {
        $this->palsukanLayananLuar();
        Notification::fake();
        $akun = Akun::factory()->create(['email' => 'budi@contoh.test']);

        for ($i = 0; $i < 6; $i++) {
            // Password broker Laravel menahan tautan kedua dalam 60 detik, jadi waktu dimajukan.
            $this->travel(61)->seconds();

            Livewire::test(LupaKataSandi::class)
                ->set('email', 'budi@contoh.test')
                ->set('turnstile', 'jawaban-uji')
                ->call('kirim')
                ->assertSee($i < 5 ? 'Silakan cek email Anda' : 'Terlalu banyak permintaan. Coba lagi dalam');
        }

        Notification::assertSentToTimes($akun, TautanAturUlangKataSandi::class, 5);
    }

    public function test_lupa_kata_sandi_dibatasi_dua_puluh_kali_per_ip_per_jam(): void
    {
        $this->palsukanLayananLuar();
        Notification::fake();
        $daftarAkun = Akun::factory()->count(21)->create();

        foreach ($daftarAkun as $urut => $akun) {
            Livewire::test(LupaKataSandi::class)
                ->set('email', $akun->email)
                ->set('turnstile', 'jawaban-uji')
                ->call('kirim')
                ->assertSee($urut < 20 ? 'Silakan cek email Anda' : 'Terlalu banyak permintaan. Coba lagi dalam');
        }

        Notification::assertSentToTimes($daftarAkun->last(), TautanAturUlangKataSandi::class, 0);
        Notification::assertSentToTimes($daftarAkun->first(), TautanAturUlangKataSandi::class, 1);
    }
}
