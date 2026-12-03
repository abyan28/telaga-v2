<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\IngatkanAktivasiTahunAjaran;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Notifications\Kesiswaan\AktivasiTahunAjaranBelum;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Tests\Support\DataAkademikUji;
use Tests\TestCase;

/**
 * Pengingat aktivasi tahun ajaran (spec 2.6 Keputusan 4, alur 4 dan 12): notifikasi, bukan aktivasi otomatis.
 */
class PengingatAktivasiTest extends TestCase
{
    use DataAkademikUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Tahun berikutnya mulai 12/07/2027, sehingga pengingat pertama 28/06/2027.
        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->buatTahun(2027);
    }

    private function ingatkan(string $hari): int
    {
        Carbon::setTestNow("{$hari} 07:00:00");

        return app(IngatkanAktivasiTahunAjaran::class)->handle();
    }

    private function jumlahNotifikasi(Akun $akun): int
    {
        return $akun->notifications()->where('type', AktivasiTahunAjaranBelum::class)->count();
    }

    public function test_terkirim_tepat_14_hari_sebelum_tanggal_mulai_ke_operator_bukan_admin(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();

        $this->assertSame(1, $this->ingatkan('2027-06-28'));

        $this->assertSame(1, $this->jumlahNotifikasi($operator));
        $this->assertSame(0, $this->jumlahNotifikasi($admin));
        $this->assertSame(0, $this->jumlahNotifikasi($guru));

        $isi = DatabaseNotification::query()->sole()->data;
        $this->assertSame('Tahun ajaran 2027/2028 belum diaktifkan', $isi['title']);
        $this->assertStringContainsString('mulai 12/07/2027. Atur kenaikan kelas', $isi['body']);
        $this->assertStringEndsWith('/staf/tahun-ajaran-dan-kelas/tahun-ajaran', (string) $isi['url']);
    }

    public function test_tidak_terkirim_di_hari_lain_sebelum_tanggal_mulai(): void
    {
        Akun::factory()->berperan(PeranBawaan::Operator)->create();

        $this->assertSame(0, $this->ingatkan('2027-06-27'));
        $this->assertSame(0, $this->ingatkan('2027-06-29'));
        $this->assertSame(0, $this->ingatkan('2027-07-11'));
    }

    public function test_terkirim_setiap_hari_setelah_tanggal_mulai_lewat(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        $this->assertSame(1, $this->ingatkan('2027-07-12'));
        $this->assertSame(1, $this->ingatkan('2027-07-13'));
        $this->assertSame(1, $this->ingatkan('2027-08-01'));

        $this->assertSame(3, $this->jumlahNotifikasi($operator));
        $this->assertStringContainsString('sudah mulai 12/07/2027 tetapi belum diaktifkan', DatabaseNotification::query()->latest('created_at')->first()?->data['body']);
    }

    public function test_tidak_dobel_di_hari_yang_sama(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        $this->ingatkan('2027-07-12');
        $this->assertSame(0, $this->ingatkan('2027-07-12'));

        $this->assertSame(1, $this->jumlahNotifikasi($operator));
    }

    public function test_tidak_terkirim_setelah_tahun_itu_aktif(): void
    {
        Akun::factory()->berperan(PeranBawaan::Operator)->create();
        TahunAjaran::query()->where('nama', '2026/2027')->update(['status' => StatusTahunAjaran::Selesai]);
        TahunAjaran::query()->where('nama', '2027/2028')->update(['status' => StatusTahunAjaran::Aktif]);

        $this->assertSame(0, $this->ingatkan('2027-07-20'));
    }

    public function test_dikirim_ke_admin_jika_tidak_ada_pemegang_izin_lain(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        $this->assertSame(1, $this->ingatkan('2027-06-28'));
        $this->assertSame(1, $this->jumlahNotifikasi($admin));
    }

    public function test_akun_nonaktif_tidak_dikirimi(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create(['status' => Akun::STATUS_NONAKTIF]);
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        $this->ingatkan('2027-06-28');

        $this->assertSame(0, $this->jumlahNotifikasi($operator));
        $this->assertSame(1, $this->jumlahNotifikasi($admin));
    }

    public function test_perintah_terjadwal_harian(): void
    {
        $perintah = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'telaga:ingatkan-aktivasi-tahun-ajaran'));

        $this->assertNotNull($perintah);
        $this->assertSame('0 7 * * *', $perintah->expression);

        Akun::factory()->berperan(PeranBawaan::Operator)->create();
        Carbon::setTestNow('2027-06-28 07:00:00');
        $this->artisan('telaga:ingatkan-aktivasi-tahun-ajaran')
            ->expectsOutputToContain('terkirim ke 1 akun')
            ->assertSuccessful();
    }
}
