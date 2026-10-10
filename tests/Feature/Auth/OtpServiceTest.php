<?php

namespace Tests\Feature\Auth;

use App\Enums\HasilOtp;
use App\Exceptions\OtpDitahan;
use App\Jobs\KirimEmailJob;
use App\Models\AuditLog;
use App\Models\KodeVerifikasi;
use App\Models\Pengguna;
use App\Services\Auth\OtpService;
use Database\Seeders\PengaturanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OtpServiceTest extends TestCase
{
    use RefreshDatabase;

    private OtpService $otp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PengaturanSeeder::class);
        Queue::fake();
        $this->otp = app(OtpService::class);
    }

    /** Kode asli hanya ada di Mailable job; diambil dari job yang didorong terakhir. */
    private function kodeTerakhir(): string
    {
        $jobs = Queue::pushed(KirimEmailJob::class);

        return $jobs->last()->mailable->kode;
    }

    public function test_kode_6_digit_disimpan_sebagai_hash_dan_email_diantrekan(): void
    {
        $p = Pengguna::factory()->unverified()->create();

        $baris = $this->otp->terbitkan($p, 'verifikasi_email');

        $this->assertMatchesRegularExpression('/^\d{6}$/', $this->kodeTerakhir());
        $this->assertNotSame($this->kodeTerakhir(), $baris->kode_hash);
        $this->assertSame(0, $baris->percobaan);
        $this->assertEqualsWithDelta(10 * 60, now()->diffInSeconds($baris->berlaku_sampai, false), 5);
        Queue::assertPushed(KirimEmailJob::class);
    }

    public function test_kode_benar_valid_sekali_pakai(): void
    {
        $p = Pengguna::factory()->unverified()->create();
        $this->otp->terbitkan($p, 'verifikasi_email');
        $kode = $this->kodeTerakhir();

        $this->assertSame(HasilOtp::Valid, $this->otp->verifikasi($p, 'verifikasi_email', $kode));
        $this->assertSame(HasilOtp::TidakAda, $this->otp->verifikasi($p, 'verifikasi_email', $kode), 'tidak boleh dipakai ulang');
    }

    public function test_kode_salah_menambah_percobaan_dan_terkunci_setelah_lima(): void
    {
        $p = Pengguna::factory()->unverified()->create();
        $this->otp->terbitkan($p, 'verifikasi_email');
        $benar = $this->kodeTerakhir();
        $salah = $benar === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->assertSame(HasilOtp::Salah, $this->otp->verifikasi($p, 'verifikasi_email', $salah));
        }

        $this->assertSame(HasilOtp::TerlaluBanyakPercobaan, $this->otp->verifikasi($p, 'verifikasi_email', $benar), 'kode benar setelah 5 salah tetap ditolak');
    }

    public function test_kode_kedaluwarsa_ditolak(): void
    {
        $p = Pengguna::factory()->unverified()->create();
        $this->otp->terbitkan($p, 'verifikasi_email');
        $kode = $this->kodeTerakhir();

        $this->travel(11)->minutes();

        $this->assertSame(HasilOtp::Kedaluwarsa, $this->otp->verifikasi($p, 'verifikasi_email', $kode));
    }

    public function test_kode_baru_membatalkan_kode_lama(): void
    {
        $p = Pengguna::factory()->unverified()->create();
        $this->otp->terbitkan($p, 'verifikasi_email');
        $lama = $this->kodeTerakhir();

        $this->travel(61)->seconds();
        $this->otp->terbitkan($p, 'verifikasi_email');
        $baru = $this->kodeTerakhir();

        $this->assertSame(HasilOtp::Salah, $this->otp->verifikasi($p, 'verifikasi_email', $lama === $baru ? '999999' : $lama));
        $this->assertSame(1, KodeVerifikasi::query()->whereNull('dibatalkan_pada')->whereNull('dikonsumsi_pada')->count());
    }

    public function test_jeda_kirim_ulang_60_detik(): void
    {
        $p = Pengguna::factory()->unverified()->create();
        $this->otp->terbitkan($p, 'verifikasi_email');

        try {
            $this->otp->terbitkan($p, 'verifikasi_email');
            $this->fail('Seharusnya ditahan oleh jeda');
        } catch (OtpDitahan $e) {
            $this->assertSame('jeda', $e->alasan);
            $this->assertGreaterThan(0, $e->detikTunggu);
            $this->assertLessThanOrEqual(60, $e->detikTunggu);
        }

        $this->travel(61)->seconds();
        $this->otp->terbitkan($p, 'verifikasi_email');
        $this->assertSame(2, KodeVerifikasi::query()->count());
    }

    public function test_batas_lima_permintaan_per_jam(): void
    {
        $p = Pengguna::factory()->unverified()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->otp->terbitkan($p, 'verifikasi_email');
            $this->travel(61)->seconds();
        }

        $this->expectException(OtpDitahan::class);
        $this->otp->terbitkan($p, 'verifikasi_email');
    }

    public function test_kode_tidak_dapat_dipakai_lintas_tujuan(): void
    {
        $p = Pengguna::factory()->unverified()->create();
        $this->otp->terbitkan($p, 'verifikasi_email');
        $kode = $this->kodeTerakhir();

        $this->assertSame(HasilOtp::TidakAda, $this->otp->verifikasi($p, 'reset_kata_sandi', $kode));
        $this->assertSame(HasilOtp::Valid, $this->otp->verifikasi($p, 'verifikasi_email', $kode));
    }

    public function test_kode_milik_pengguna_lain_tidak_berlaku(): void
    {
        $a = Pengguna::factory()->create();
        $b = Pengguna::factory()->create();
        $this->otp->terbitkan($a, 'verifikasi_email');
        $kode = $this->kodeTerakhir();

        $this->assertSame(HasilOtp::TidakAda, $this->otp->verifikasi($b, 'verifikasi_email', $kode));
    }

    public function test_otp_tidak_masuk_audit_log(): void
    {
        $p = Pengguna::factory()->create();
        $this->otp->terbitkan($p, 'reset_kata_sandi');
        $kode = $this->kodeTerakhir();
        $this->otp->verifikasi($p, 'reset_kata_sandi', $kode === '000000' ? '111111' : '000000');

        $semua = json_encode(AuditLog::query()->get()->toArray());
        $this->assertStringNotContainsString($kode, $semua);
        $this->assertStringContainsString('otp.terbit', $semua);
    }
}
