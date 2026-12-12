<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\KirimUlangEmailGagal;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Sistem\EmailGagal\EmailGagalResource;
use App\Filament\Resources\Sistem\EmailGagal\Pages\ListEmailGagal;
use App\Models\Sistem\Akun;
use App\Models\Sistem\EmailGagal;
use App\Models\Sistem\LogAktivitas;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\EmailPentingUji;
use Tests\TestCase;

/**
 * Daftar email gagal dan kirim ulang untuk Admin (spec 1.5).
 */
class EmailGagalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('queue.default', 'database');
        EmailPentingUji::$gagal = false;
    }

    /**
     * Membuat email yang benar-benar gagal tiga kali di antrean, lalu mengembalikan barisnya di daftar gagal.
     */
    private function gagalkanEmail(Akun|string $penerima): EmailGagal
    {
        EmailPentingUji::$gagal = true;

        if ($penerima instanceof Akun) {
            Notification::send($penerima, new EmailPentingUji);
        } else {
            Notification::route('mail', $penerima)->notify(new EmailPentingUji);
        }

        foreach (range(1, 3) as $percobaan) {
            DB::table('jobs')->update(['available_at' => now()->timestamp]);
            Artisan::call('queue:work', ['--once' => true, '--queue' => 'penting,massal']);
        }

        EmailPentingUji::$gagal = false;

        return EmailGagal::query()->latest('id')->firstOrFail();
    }

    private function admin(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Admin)->create();
    }

    public function test_email_gagal_menampilkan_penerima_jenis_dan_alasan(): void
    {
        $siti = Akun::factory()->create(['nama' => 'Bu Siti', 'email' => 'siti@contoh.test']);

        $email = $this->gagalkanEmail($siti);

        $this->assertSame('Bu Siti <siti@contoh.test>', $email->penerima());
        $this->assertSame('Email uji', $email->jenis());
        $this->assertSame('RuntimeException: Pengirim menolak: alamat tujuan tidak valid', $email->alasan());
    }

    public function test_penerima_tanpa_akun_tampil_dengan_alamatnya(): void
    {
        $email = $this->gagalkanEmail('baru@contoh.test');

        $this->assertSame('baru@contoh.test', $email->penerima());
    }

    public function test_isi_yang_rusak_tidak_membuat_halaman_galat(): void
    {
        $id = DB::table('failed_jobs')->insertGetId([
            'uuid' => 'rusak-0001',
            'connection' => 'database',
            'queue' => 'penting',
            'payload' => json_encode(['displayName' => 'Illuminate\\Notifications\\SendQueuedNotifications', 'data' => ['command' => 'bukan-serialisasi']]),
            'exception' => "RuntimeException: gagal\n#0 jejak",
            'failed_at' => now(),
        ]);
        $this->actingAs($this->admin());

        $email = EmailGagal::findOrFail($id);
        $this->assertSame('(tidak terbaca)', $email->penerima());
        $this->assertSame('(tidak terbaca)', $email->jenis());
        $this->assertSame('RuntimeException: gagal', $email->alasan());

        Livewire::test(ListEmailGagal::class)->assertCanSeeTableRecords([$email])->assertSee('(tidak terbaca)');
    }

    public function test_pekerjaan_gagal_yang_bukan_email_tidak_tampil(): void
    {
        $email = $this->gagalkanEmail(Akun::factory()->create());
        DB::table('failed_jobs')->insert([
            'uuid' => 'lain-0001',
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\Lain', 'data' => ['command' => 'x']]),
            'exception' => 'Galat lain',
            'failed_at' => now(),
        ]);
        $this->actingAs($this->admin());

        $lain = EmailGagal::query()->where('uuid', 'lain-0001')->firstOrFail();

        Livewire::test(ListEmailGagal::class)
            ->assertCanSeeTableRecords([$email])
            ->assertCanNotSeeTableRecords([$lain]);
    }

    public function test_daftar_menampilkan_kolom_yang_dibutuhkan_admin(): void
    {
        $this->gagalkanEmail(Akun::factory()->create(['nama' => 'Bu Siti', 'email' => 'siti@contoh.test']));
        $this->actingAs($this->admin());

        Livewire::test(ListEmailGagal::class)
            ->assertSee('Bu Siti <siti@contoh.test>')
            ->assertSee('Email uji')
            ->assertSee('Pengirim menolak');
    }

    /**
     * @return array<string, array{PeranBawaan, bool}>
     */
    public static function peranDanAkses(): array
    {
        return [
            'Admin' => [PeranBawaan::Admin, true],
            'Operator' => [PeranBawaan::Operator, false],
            'Kepala RA' => [PeranBawaan::KepalaRa, false],
            'Bendahara' => [PeranBawaan::Bendahara, false],
            'Guru' => [PeranBawaan::Guru, false],
        ];
    }

    #[DataProvider('peranDanAkses')]
    public function test_halaman_hanya_untuk_pemegang_izin(PeranBawaan $peran, bool $boleh): void
    {
        $this->actingAs(Akun::factory()->berperan($peran)->create());

        $respons = $this->get('/staf/email-gagal');

        $boleh ? $respons->assertOk()->assertSee('Email Gagal') : $respons->assertForbidden();
    }

    #[DataProvider('peranDanAkses')]
    public function test_menu_email_gagal_hanya_tampil_untuk_pemegang_izin(PeranBawaan $peran, bool $boleh): void
    {
        $respons = $this->actingAs(Akun::factory()->berperan($peran)->create())->get('/staf')->assertOk();

        $boleh ? $respons->assertSee('/staf/email-gagal', false) : $respons->assertDontSee('/staf/email-gagal', false);
    }

    public function test_tidak_ada_halaman_tambah_ubah_atau_hapus(): void
    {
        $email = $this->gagalkanEmail(Akun::factory()->create());
        $admin = $this->admin();

        $this->assertSame(['index'], array_keys(EmailGagalResource::getPages()));
        $this->assertTrue($admin->can('viewAny', EmailGagal::class));
        $this->assertFalse($admin->can('create', EmailGagal::class));
        $this->assertFalse($admin->can('update', $email));
        $this->assertFalse($admin->can('delete', $email));
    }

    public function test_kirim_ulang_mengembalikan_email_ke_antrean_dan_terkirim_setelah_diperbaiki(): void
    {
        $email = $this->gagalkanEmail(Akun::factory()->create());
        $admin = $this->admin();

        app(KirimUlangEmailGagal::class)->handle($admin, $email->uuid);

        $this->assertSame(0, DB::table('failed_jobs')->count());
        $this->assertSame(1, DB::table('jobs')->where('queue', 'penting')->count());

        // Penyebabnya sudah diperbaiki (EmailPentingUji::$gagal false), sehingga pekerja berhasil mengirim.
        Artisan::call('queue:work', ['--once' => true, '--queue' => 'penting,massal']);
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(0, DB::table('failed_jobs')->count());
    }

    public function test_kirim_ulang_dicatat_di_log_dengan_pelaku_dan_penerima(): void
    {
        $email = $this->gagalkanEmail(Akun::factory()->create(['nama' => 'Bu Siti', 'email' => 'siti@contoh.test']));
        $admin = $this->admin();

        app(KirimUlangEmailGagal::class)->handle($admin, $email->uuid);

        $log = LogAktivitas::query()->latest('id')->firstOrFail();
        $this->assertSame('email_gagal.kirim_ulang', $log->aksi);
        $this->assertSame($admin->id, $log->akun_id);
        $this->assertStringContainsString('Bu Siti <siti@contoh.test>', $log->keterangan);
        $this->assertSame(['uuid' => $email->uuid, 'antrean' => 'penting'], $log->data_tambahan);
    }

    #[DataProvider('peranTanpaIzin')]
    public function test_peran_lain_ditolak_mengirim_ulang(PeranBawaan $peran): void
    {
        $email = $this->gagalkanEmail(Akun::factory()->create());
        $akun = Akun::factory()->berperan($peran)->create();

        try {
            app(KirimUlangEmailGagal::class)->handle($akun, $email->uuid);
            $this->fail('Seharusnya ditolak.');
        } catch (AuthorizationException) {
            $this->assertSame(1, DB::table('failed_jobs')->count());
            $this->assertSame(0, LogAktivitas::query()->where('aksi', 'email_gagal.kirim_ulang')->count());
        }
    }

    /**
     * @return array<string, array{PeranBawaan}>
     */
    public static function peranTanpaIzin(): array
    {
        return [
            'Operator' => [PeranBawaan::Operator],
            'Kepala RA' => [PeranBawaan::KepalaRa],
            'Bendahara' => [PeranBawaan::Bendahara],
            'Guru' => [PeranBawaan::Guru],
            'Wali' => [PeranBawaan::Wali],
        ];
    }

    public function test_uuid_yang_tidak_ada_atau_bukan_email_ditolak(): void
    {
        $admin = $this->admin();
        DB::table('failed_jobs')->insert([
            'uuid' => 'lain-0001',
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\Lain', 'data' => ['command' => 'x']]),
            'exception' => 'Galat lain',
            'failed_at' => now(),
        ]);

        foreach (['tidak-ada', 'lain-0001'] as $uuid) {
            try {
                app(KirimUlangEmailGagal::class)->handle($admin, $uuid);
                $this->fail('Seharusnya ditolak.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('email', $e->errors());
            }
        }

        $this->assertSame(1, DB::table('failed_jobs')->count());
        $this->assertSame(0, LogAktivitas::count());
    }

    public function test_tombol_kirim_ulang_di_halaman_bekerja_dan_pengiriman_dua_kali_tidak_menggandakan(): void
    {
        $email = $this->gagalkanEmail(Akun::factory()->create());
        $this->actingAs($this->admin());

        Livewire::test(ListEmailGagal::class)
            ->callAction(TestAction::make('kirimUlang')->table($email))
            ->assertNotified('Email dikirim ulang beberapa saat lagi.');

        $jumlahPekerjaan = DB::table('jobs')->count();
        $this->assertGreaterThan(0, $jumlahPekerjaan);

        // Dibuka dari halaman lain yang masih menampilkan baris yang sama: ditolak, bukan dikirim dua kali.
        try {
            app(KirimUlangEmailGagal::class)->handle($this->admin(), $email->uuid);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertSame($jumlahPekerjaan, DB::table('jobs')->count());
        }
    }
}
