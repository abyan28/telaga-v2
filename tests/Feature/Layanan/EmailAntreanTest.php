<?php

namespace Tests\Feature\Layanan;

use App\Jobs\KirimEmailJob;
use App\Mail\OtpMail;
use App\Models\RiwayatPengirimanEmail;
use App\Services\Email\PengirimEmail;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EmailAntreanTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_otp_masuk_antrean_dan_terkirim_oleh_job(): void
    {
        Queue::fake();

        $riwayat = app(PengirimEmail::class)->kirim('wali@example.com', 'otp.verifikasi_email', new OtpMail('verifikasi_email', '012345', 10), 'otp:1:a');

        Queue::assertPushed(KirimEmailJob::class);
        $this->assertSame('antre', $riwayat->status);

        Queue::fake([]);
    }

    public function test_job_mengirim_email_menandai_terkirim_dan_tidak_menyimpan_kode(): void
    {
        Mail::fake();
        $riwayat = RiwayatPengirimanEmail::query()->create(['penerima' => 'wali@example.com', 'jenis_pesan' => 'otp', 'status' => 'antre']);

        (new KirimEmailJob($riwayat->getKey(), new OtpMail('verifikasi_email', '654321', 10)))->handle();

        Mail::assertSent(OtpMail::class, fn (OtpMail $m) => $m->hasTo('wali@example.com'));
        $riwayat->refresh();
        $this->assertSame('terkirim', $riwayat->status);
        $this->assertSame(1, $riwayat->percobaan);
        $this->assertStringNotContainsString('654321', json_encode($riwayat->toArray()));
    }

    public function test_job_idempoten_tidak_mengirim_ulang_yang_sudah_terkirim(): void
    {
        Mail::fake();
        $riwayat = RiwayatPengirimanEmail::query()->create(['penerima' => 'a@example.com', 'jenis_pesan' => 'otp', 'status' => 'terkirim']);

        (new KirimEmailJob($riwayat->getKey(), new OtpMail('verifikasi_email', '111111', 10)))->handle();

        Mail::assertNothingSent();
    }

    public function test_kunci_idempotensi_mencegah_email_ganda(): void
    {
        Queue::fake();
        $p = app(PengirimEmail::class);

        $a = $p->kirim('a@example.com', 'otp', new OtpMail('verifikasi_email', '111111', 10), 'kunci-sama');
        $b = $p->kirim('a@example.com', 'otp', new OtpMail('verifikasi_email', '222222', 10), 'kunci-sama');

        $this->assertSame($a->getKey(), $b->getKey());
        Queue::assertPushed(KirimEmailJob::class, 1);
        $this->assertDatabaseCount('riwayat_pengiriman_email', 1);
    }

    public function test_kegagalan_akhir_tercatat_tanpa_rahasia(): void
    {
        $riwayat = RiwayatPengirimanEmail::query()->create(['penerima' => 'a@example.com', 'jenis_pesan' => 'otp', 'status' => 'antre']);

        (new KirimEmailJob($riwayat->getKey(), new OtpMail('verifikasi_email', '999888', 10)))
            ->failed(new \RuntimeException('SMTP gagal untuk kode 999888'));

        $riwayat->refresh();
        $this->assertSame('gagal', $riwayat->status);
        $this->assertSame('RuntimeException', $riwayat->kode_error);
        $this->assertStringNotContainsString('999888', json_encode($riwayat->toArray()));
    }

    public function test_mailer_log_ditolak_di_produksi(): void
    {
        $this->app['env'] = 'production';
        config(['mail.default' => 'log']);

        $this->expectException(\RuntimeException::class);
        app(PengirimEmail::class)->kirim('a@example.com', 'otp', new OtpMail('verifikasi_email', '111111', 10), 'k');
    }

    public function test_payload_job_dienkripsi(): void
    {
        $this->assertInstanceOf(ShouldBeEncrypted::class, new KirimEmailJob(1, new OtpMail('verifikasi_email', '123456', 10)));
    }
}
