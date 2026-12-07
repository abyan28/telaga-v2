<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Sistem\JenisToken;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\AkunSudahAda;
use App\Notifications\Sistem\AkunDinonaktifkan;
use App\Notifications\Sistem\TautanAktivasi;
use App\Notifications\Sistem\TautanAturUlangKataSandi;
use App\Notifications\Sistem\TautanGantiEmail;
use App\Support\JatahEmailMassal;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\EmailMassalUji;
use Tests\Support\EmailPentingUji;
use Tests\TestCase;

/**
 * Antrean email penting dan massal, jatah harian, percobaan ulang, dan penjadwal (spec 1.5).
 */
class EmailAntreanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-02 10:00:00');
        EmailPentingUji::$gagal = false;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Mengatur batas email massal per hari lewat pengaturan, seperti yang dilakukan Admin.
     */
    private function aturBatas(int $batas): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        app(SimpanPengaturan::class)->handle($admin, ['batas_email_massal_harian' => $batas]);
    }

    /**
     * @return array<string, array{object}>
     */
    public static function notifikasiAkun(): array
    {
        return [
            'tautan aktivasi' => [new TautanAktivasi('https://contoh.test/a', JenisToken::Aktivasi)],
            'tautan atur ulang kata sandi' => [new TautanAturUlangKataSandi('token')],
            'tautan ganti email' => [new TautanGantiEmail('https://contoh.test/e', 'Siti')],
            'akun dinonaktifkan' => [new AkunDinonaktifkan],
            'akun dinonaktifkan dari PPDB' => [new AkunDinonaktifkan(dariPpdb: true)],
            'akun PPDB sudah ada' => [new AkunSudahAda],
        ];
    }

    #[DataProvider('notifikasiAkun')]
    public function test_email_akun_masuk_antrean_penting_dengan_tiga_percobaan_dan_jeda_bertahap(object $notifikasi): void
    {
        $this->assertSame('penting', $notifikasi->queue);
        $this->assertTrue($notifikasi->afterCommit);
        $this->assertSame(3, $notifikasi->tries);
        $this->assertSame([60, 600, 3600], $notifikasi->backoff());
        $this->assertNotSame('', $notifikasi::labelJenis());
    }

    public function test_email_massal_masuk_antrean_massal_dengan_tiga_percobaan(): void
    {
        $notifikasi = new EmailMassalUji;

        $this->assertSame('massal', $notifikasi->queue);
        $this->assertSame(3, $notifikasi->tries);
        $this->assertSame([60, 600, 3600], $notifikasi->backoff());
    }

    public function test_batas_bawaan_170_dan_dibaca_dari_pengaturan(): void
    {
        $jatah = app(JatahEmailMassal::class);

        for ($i = 1; $i <= 170; $i++) {
            $this->assertNull($jatah->ambil(), "email ke-{$i}");
        }

        $this->assertEquals(Carbon::parse('2026-12-03 00:05:00'), $jatah->ambil());
        $this->assertSame(170, $jatah->terpakai());
    }

    public function test_kelebihan_dijadwalkan_ke_hari_berikutnya_yang_masih_punya_jatah(): void
    {
        $this->aturBatas(3);
        $jatah = app(JatahEmailMassal::class);

        $hasil = array_map(fn () => $jatah->ambil()?->toDateTimeString(), range(1, 7));

        $this->assertSame([
            null, null, null,
            '2026-12-03 00:05:00', '2026-12-03 00:05:00', '2026-12-03 00:05:00',
            '2026-12-04 00:05:00',
        ], $hasil);
    }

    public function test_hari_baru_mulai_dari_nol(): void
    {
        $this->aturBatas(2);
        $jatah = app(JatahEmailMassal::class);
        $jatah->ambil();
        $jatah->ambil();
        $this->assertNotNull($jatah->ambil());

        $this->travelTo(Carbon::parse('2026-12-20 08:00:00'));

        $this->assertNull($jatah->ambil());
        $this->assertSame(1, $jatah->terpakai());
    }

    public function test_notifikasi_massal_diantrekan_ke_antrean_massal_dan_kelebihan_ditunda(): void
    {
        $this->aturBatas(2);
        Bus::fake();
        $akun = Akun::factory()->create();

        foreach (range(1, 3) as $i) {
            Notification::send($akun, new EmailMassalUji);
        }

        $tunda = [];
        Bus::assertDispatched(SendQueuedNotifications::class, function (SendQueuedNotifications $pekerjaan) use (&$tunda) {
            $this->assertSame('massal', $pekerjaan->queue);
            $tunda[] = $pekerjaan->delay;

            return true;
        });

        $this->assertNull($tunda[0]);
        $this->assertNull($tunda[1]);
        $this->assertEquals(Carbon::parse('2026-12-03 00:05:00'), $tunda[2]);
    }

    public function test_email_penting_tidak_mengurangi_jatah_massal(): void
    {
        Bus::fake();
        $akun = Akun::factory()->create();

        Notification::send($akun, new EmailPentingUji);
        Notification::send($akun, new TautanAturUlangKataSandi('token'));

        $this->assertSame(0, app(JatahEmailMassal::class)->terpakai());
        Bus::assertDispatched(SendQueuedNotifications::class, fn (SendQueuedNotifications $p) => $p->queue === 'penting' && $p->delay === null);
    }

    public function test_email_yang_gagal_dua_kali_lalu_berhasil_terkirim_tanpa_masuk_daftar_gagal(): void
    {
        Config::set('queue.default', 'database');
        $akun = Akun::factory()->create();
        EmailPentingUji::$gagal = true;
        Notification::send($akun, new EmailPentingUji);

        $this->kerjakanSatuPekerjaan();
        $this->assertSame(1, DB::table('jobs')->count());
        $this->assertEqualsWithDelta(Carbon::now()->timestamp + 60, DB::table('jobs')->value('available_at'), 5);

        $this->kerjakanSatuPekerjaan();
        $this->assertEqualsWithDelta(Carbon::now()->timestamp + 600, DB::table('jobs')->value('available_at'), 5);

        EmailPentingUji::$gagal = false;
        $this->kerjakanSatuPekerjaan();

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(0, DB::table('failed_jobs')->count());
    }

    public function test_email_yang_gagal_tiga_kali_masuk_daftar_gagal_dengan_jeda_terakhir_satu_jam(): void
    {
        Config::set('queue.default', 'database');
        $akun = Akun::factory()->create();
        EmailPentingUji::$gagal = true;
        Notification::send($akun, new EmailPentingUji);

        $this->kerjakanSatuPekerjaan();
        $this->kerjakanSatuPekerjaan();
        $this->kerjakanSatuPekerjaan();

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(1, DB::table('failed_jobs')->count());
        $this->assertSame('penting', DB::table('failed_jobs')->value('queue'));
    }

    /**
     * Menjalankan satu pekerjaan dari antrean penting, setelah menganggap jeda percobaan ulang sudah lewat.
     */
    private function kerjakanSatuPekerjaan(): void
    {
        DB::table('jobs')->update(['available_at' => Carbon::now()->timestamp]);
        Artisan::call('queue:work', ['--once' => true, '--queue' => 'penting,massal', '--tries' => 1]);
    }

    public function test_penjadwal_menjalankan_pekerja_antrean_setiap_menit_tanpa_tumpang_tindih(): void
    {
        $acara = collect(app(Schedule::class)->events())
            ->first(fn (Event $e) => str_contains($e->command, 'queue:work'));

        $this->assertNotNull($acara);
        $this->assertSame('* * * * *', $acara->expression);
        $this->assertTrue($acara->withoutOverlapping);
        $this->assertTrue($acara->runInBackground);
        $this->assertStringContainsString('--queue=penting,cetak,massal', $acara->command);
        $this->assertStringContainsString('--stop-when-empty', $acara->command);
        $this->assertStringContainsString('--max-time=50', $acara->command);
    }

    public function test_tugas_harian_penghapus_tautan_tetap_terjadwal(): void
    {
        $perintah = collect(app(Schedule::class)->events())->map(fn (Event $e) => $e->command)->implode("\n");

        $this->assertStringContainsString('telaga:hapus-tautan-kedaluwarsa', $perintah);
    }

    public function test_pengirim_cadangan_mengikuti_mailjet_lalu_email_hosting(): void
    {
        $this->assertSame(['mailjet', 'hosting'], config('mail.mailers.failover.mailers'));
        $this->assertSame('smtp', config('mail.mailers.mailjet.transport'));
        $this->assertSame('smtp', config('mail.mailers.hosting.transport'));
    }

    public function test_nama_aplikasi_di_email_mengikuti_pengaturan(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        app(SimpanPengaturan::class)->handle($admin, ['nama_aplikasi' => 'Telaga Kita']);

        $surat = (new TautanAktivasi('https://contoh.test/a', JenisToken::Aktivasi))->toMail($admin);

        $this->assertStringContainsString('Telaga Kita', $surat->subject);
        $this->assertStringContainsString('Telaga Kita', (string) $surat->salutation);
    }
}
