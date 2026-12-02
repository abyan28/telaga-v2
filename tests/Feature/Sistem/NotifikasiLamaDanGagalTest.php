<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Notifications\Sistem\EmailTetapGagal;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\Support\EmailPentingUji;
use Tests\Support\PekerjaanGagalUji;
use Tests\TestCase;

/**
 * Penghapusan notifikasi lama dan notifikasi Admin untuk email yang tetap gagal (spec 1.6).
 */
class NotifikasiLamaDanGagalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        EmailPentingUji::$gagal = false;
    }

    /**
     * Menyisipkan satu notifikasi dengan waktu pembuatan tertentu.
     */
    private function sisipkan(Akun $akun, Carbon $dibuat): string
    {
        $id = (string) Str::uuid();

        DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'Tests\\Support\\NotifikasiUji',
            'notifiable_type' => Akun::class,
            'notifiable_id' => $akun->id,
            'data' => '{}',
            'read_at' => null,
            'created_at' => $dibuat,
            'updated_at' => $dibuat,
        ]);

        return $id;
    }

    public function test_notifikasi_lebih_dari_12_bulan_dihapus_dan_yang_lebih_baru_tetap(): void
    {
        $akun = Akun::factory()->create();
        $lama = $this->sisipkan($akun, now()->subMonths(12)->subDay());
        $hampir = $this->sisipkan($akun, now()->subMonths(12)->addDay());
        $baru = $this->sisipkan($akun, now()->subDay());

        $this->artisan('telaga:hapus-notifikasi-lama')->expectsOutput('1 notifikasi lama dihapus.')->assertSuccessful();

        $this->assertDatabaseMissing('notifications', ['id' => $lama]);
        $this->assertDatabaseHas('notifications', ['id' => $hampir]);
        $this->assertDatabaseHas('notifications', ['id' => $baru]);
    }

    public function test_penghapusan_dua_kali_aman_dan_tidak_dicatat_di_log(): void
    {
        $akun = Akun::factory()->create();
        $this->sisipkan($akun, now()->subMonths(13));
        $this->sisipkan($akun, now());

        $this->artisan('telaga:hapus-notifikasi-lama')->assertSuccessful();
        $this->artisan('telaga:hapus-notifikasi-lama')->expectsOutput('0 notifikasi lama dihapus.')->assertSuccessful();

        $this->assertSame(1, DB::table('notifications')->count());
        $this->assertSame(0, LogAktivitas::count());
    }

    public function test_penghapusan_terjadwal_setiap_hari(): void
    {
        $acara = collect(app(Schedule::class)->events())
            ->first(fn (Event $e) => str_contains($e->command, 'telaga:hapus-notifikasi-lama'));

        $this->assertNotNull($acara);
        $this->assertSame('0 0 * * *', $acara->expression);
    }

    /**
     * Membuat email yang gagal tiga kali di antrean, seperti di EmailGagalTest.
     */
    private function gagalkanEmail(Akun $penerima): void
    {
        Config::set('queue.default', 'database');
        EmailPentingUji::$gagal = true;
        Notification::send($penerima, new EmailPentingUji);

        foreach (range(1, 3) as $percobaan) {
            DB::table('jobs')->update(['available_at' => now()->timestamp]);
            Artisan::call('queue:work', ['--once' => true, '--queue' => 'penting,massal']);
        }
    }

    public function test_setiap_admin_menerima_satu_notifikasi_saat_email_tetap_gagal(): void
    {
        $admin1 = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $admin2 = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create();
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Bu Siti', 'email' => 'siti@contoh.test']);

        $this->gagalkanEmail($wali);

        foreach ([$admin1, $admin2] as $admin) {
            $this->assertSame(1, $admin->notifications()->count());
            $notifikasi = $admin->notifications()->firstOrFail();
            $this->assertSame(EmailTetapGagal::class, $notifikasi->type);
            $this->assertSame('Email gagal terkirim', $notifikasi->data['title']);
            $this->assertStringContainsString('Email uji', $notifikasi->data['body']);
            $this->assertStringContainsString('Bu Siti <siti@contoh.test>', $notifikasi->data['body']);
            $this->assertSame('/staf/email-gagal', $notifikasi->data['url']);
        }

        $this->assertSame(0, $guru->notifications()->count());
        $this->assertSame(0, $kepala->notifications()->count());
        $this->assertSame(0, $wali->notifications()->count());
    }

    public function test_email_yang_masih_dicoba_ulang_belum_membuat_notifikasi(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        Config::set('queue.default', 'database');
        EmailPentingUji::$gagal = true;
        Notification::send(Akun::factory()->create(), new EmailPentingUji);

        DB::table('jobs')->update(['available_at' => now()->timestamp]);
        Artisan::call('queue:work', ['--once' => true, '--queue' => 'penting,massal']);

        $this->assertSame(0, DB::table('failed_jobs')->count());
        $this->assertSame(0, $admin->notifications()->count());
    }

    public function test_pekerjaan_gagal_yang_bukan_email_tidak_membuat_notifikasi(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        Config::set('queue.default', 'database');

        PekerjaanGagalUji::dispatch();
        Artisan::call('queue:work', ['--once' => true, '--queue' => 'default']);

        $this->assertSame(1, DB::table('failed_jobs')->count());
        $this->assertSame(0, $admin->notifications()->count());
    }

    public function test_tanpa_admin_aktif_email_gagal_tetap_masuk_daftar_tanpa_galat(): void
    {
        Akun::factory()->berperan(PeranBawaan::Admin)->nonaktifOtomatis()->create();

        $this->gagalkanEmail(Akun::factory()->create());

        $this->assertSame(1, DB::table('failed_jobs')->count());
        $this->assertSame(0, DB::table('notifications')->count());
    }

    public function test_notifikasi_email_gagal_tidak_membuat_email_lagi(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        $this->gagalkanEmail(Akun::factory()->create());

        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(['database'], (new EmailTetapGagal('Jenis', 'penerima'))->via($admin));
    }
}
