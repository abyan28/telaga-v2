<?php

namespace Tests\Feature\Wali;

use App\Actions\Wali\NonaktifkanWaliOtomatis;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Wali\SyaratKeuanganWali;
use Carbon\CarbonInterface;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Penonaktifan otomatis akun wali (spec 2.4, alur 3): 30 hari setelah semua anak keluar dan syarat keuangan terpenuhi.
 */
class NonaktifkanWaliOtomatisTest extends TestCase
{
    use DataMuridUji;
    use DataTagihanUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-03 10:00:00');
    }

    /**
     * Anak yang sudah keluar (Lulus) pada tanggal tertentu.
     */
    private function anakKeluar(string $tanggalKeluar, StatusMurid $status = StatusMurid::Lulus): Murid
    {
        return Murid::factory()->sudahKeluar($status)->create(['tanggal_keluar' => $tanggalKeluar]);
    }

    /**
     * Wali Aktif yang tertaut ke anak-anak.
     */
    private function wali(Murid ...$anak): Akun
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach(array_map(fn (Murid $murid): int => $murid->id, $anak));

        return $wali;
    }

    /**
     * Menjalankan penonaktifan otomatis dan mengembalikan ringkasannya.
     *
     * @return array{dinonaktifkan: int, ditandai: int, dikosongkan: int}
     */
    private function jalankan(): array
    {
        return app(NonaktifkanWaliOtomatis::class)->handle();
    }

    public function test_semua_anak_keluar_kurang_dari_30_hari_ditandai_tetapi_belum_dinonaktifkan(): void
    {
        $wali = $this->wali($this->anakKeluar('2026-11-10'));

        $hasil = $this->jalankan();

        $wali = $wali->fresh();
        $this->assertSame(Akun::STATUS_AKTIF, $wali->status);
        $this->assertSame('2026-11-10', $wali->tanggal_calon_nonaktif->toDateString());
        $this->assertSame(['dinonaktifkan' => 0, 'ditandai' => 1, 'dikosongkan' => 0], $hasil);
    }

    public function test_tepat_30_hari_dinonaktifkan_otomatis_dengan_sesi_keluar_dan_log_tanpa_pelaku(): void
    {
        $wali = $this->wali($this->anakKeluar('2026-11-03'));
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $wali->id, 'payload' => '', 'last_activity' => time()]);

        $hasil = $this->jalankan();

        $wali = $wali->fresh();
        $this->assertSame(Akun::STATUS_NONAKTIF, $wali->status);
        $this->assertSame(Akun::NONAKTIF_OTOMATIS, $wali->nonaktif_karena);
        $this->assertNull($wali->dinonaktifkan_oleh_id);
        $this->assertTrue($wali->nonaktifOtomatis());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $wali->id)->count());
        $this->assertSame(1, $hasil['dinonaktifkan']);

        $log = LogAktivitas::query()->where('aksi', 'akun.nonaktifkan_otomatis')->sole();
        $this->assertNull($log->akun_id);
        $this->assertSame($wali->id, $log->subjek_id);
    }

    public function test_29_hari_belum_dinonaktifkan(): void
    {
        $wali = $this->wali($this->anakKeluar('2026-11-04'));

        $this->jalankan();

        $this->assertSame(Akun::STATUS_AKTIF, $wali->fresh()->status);
    }

    public function test_satu_anak_masih_aktif_membatalkan_dan_mengosongkan_tanggal(): void
    {
        $keluar = $this->anakKeluar('2026-11-10');
        $wali = $this->wali($keluar);
        $this->jalankan();
        $this->assertNotNull($wali->fresh()->tanggal_calon_nonaktif);

        // Anak baru yang masih Aktif ditautkan.
        $wali->anak()->attach($this->buatMurid()->id);
        $hasil = $this->jalankan();

        $this->assertNull($wali->fresh()->tanggal_calon_nonaktif);
        $this->assertSame(Akun::STATUS_AKTIF, $wali->fresh()->status);
        $this->assertSame(1, $hasil['dikosongkan']);
    }

    public function test_anak_yang_dibatalkan_keluarnya_membuat_wali_tetap_aktif(): void
    {
        $anak = $this->anakKeluar('2026-10-01');
        $wali = $this->wali($anak);
        $this->jalankan();
        $this->assertSame(Akun::STATUS_NONAKTIF, $wali->fresh()->status);

        // Dinonaktifkan sebelumnya tidak diproses lagi, tetapi wali lain yang belum 30 hari kembali dikosongkan.
        $anak2 = $this->anakKeluar('2026-11-20');
        $wali2 = $this->wali($anak2);
        $this->jalankan();
        $this->assertNotNull($wali2->fresh()->tanggal_calon_nonaktif);

        $anak2->forceFill(['status' => StatusMurid::Aktif, 'tanggal_keluar' => null])->save();
        $this->jalankan();

        $this->assertNull($wali2->fresh()->tanggal_calon_nonaktif);
        $this->assertSame(Akun::STATUS_AKTIF, $wali2->fresh()->status);
    }

    public function test_tanggal_terakhir_di_antara_beberapa_anak_yang_dipakai(): void
    {
        $wali = $this->wali($this->anakKeluar('2026-09-01'), $this->anakKeluar('2026-11-20', StatusMurid::Pindah));

        $this->jalankan();

        $this->assertSame('2026-11-20', $wali->fresh()->tanggal_calon_nonaktif->toDateString());
        $this->assertSame(Akun::STATUS_AKTIF, $wali->fresh()->status);
    }

    public function test_akun_staf_belum_aktif_nonaktif_dan_tanpa_anak_tidak_diproses(): void
    {
        $anak = $this->anakKeluar('2026-01-01');
        $guru = Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create();
        $guru->anak()->attach($anak->id);
        $belum = Akun::factory()->berperan(PeranBawaan::Wali)->belumAktif()->create();
        $belum->anak()->attach($this->anakKeluar('2026-01-01')->id);
        $nonaktif = Akun::factory()->berperan(PeranBawaan::Wali)->nonaktifManual()->create();
        $nonaktif->anak()->attach($this->anakKeluar('2026-01-01')->id);
        $tanpaAnak = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        $hasil = $this->jalankan();

        $this->assertSame(['dinonaktifkan' => 0, 'ditandai' => 0, 'dikosongkan' => 0], $hasil);
        $this->assertSame(Akun::STATUS_AKTIF, $guru->fresh()->status);
        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $belum->fresh()->status);
        $this->assertSame(Akun::NONAKTIF_MANUAL, $nonaktif->fresh()->nonaktif_karena);
        $this->assertSame(Akun::STATUS_AKTIF, $tanpaAnak->fresh()->status);
    }

    public function test_syarat_keuangan_yang_lebih_baru_menggeser_hitungan_30_hari(): void
    {
        $this->app->bind(SyaratKeuanganWali::class, fn () => new class implements SyaratKeuanganWali
        {
            public function terpenuhiSejak(Akun $wali): CarbonInterface
            {
                return Carbon::parse('2026-11-25');
            }
        });
        $wali = $this->wali($this->anakKeluar('2026-09-01'));

        $this->jalankan();

        $this->assertSame('2026-11-25', $wali->fresh()->tanggal_calon_nonaktif->toDateString());
        $this->assertSame(Akun::STATUS_AKTIF, $wali->fresh()->status);
    }

    public function test_syarat_keuangan_belum_terpenuhi_menahan_dan_mengosongkan_tanggal(): void
    {
        $wali = $this->wali($this->anakKeluar('2026-09-01'));
        $wali->forceFill(['tanggal_calon_nonaktif' => '2026-09-01'])->save();
        $this->app->bind(SyaratKeuanganWali::class, fn () => new class implements SyaratKeuanganWali
        {
            public function terpenuhiSejak(Akun $wali): ?CarbonInterface
            {
                return null;
            }
        });

        $hasil = $this->jalankan();

        $this->assertNull($wali->fresh()->tanggal_calon_nonaktif);
        $this->assertSame(Akun::STATUS_AKTIF, $wali->fresh()->status);
        $this->assertSame(1, $hasil['dikosongkan']);
    }

    public function test_tagihan_belum_lunas_menahan_walau_belum_jatuh_tempo(): void
    {
        $anak = $this->anakKeluar('2026-09-01');
        $wali = $this->wali($anak);
        $this->buatTagihanUji($anak, KodeJenisTagihan::Spp, ['nama' => 'SPP Desember 2026', 'bulan' => '2026-12-01', 'jatuh_tempo' => '2026-12-31']);

        $this->jalankan();

        $this->assertNull($wali->fresh()->tanggal_calon_nonaktif);
        $this->assertSame(Akun::STATUS_AKTIF, $wali->fresh()->status);
    }

    public function test_tagihan_yang_dibatalkan_dihitung_sejak_tanggal_pembatalan(): void
    {
        $anak = $this->anakKeluar('2026-09-01');
        $wali = $this->wali($anak);
        $this->buatTagihanUji($anak, KodeJenisTagihan::BiayaKegiatan, ['jatuh_tempo' => '2026-09-30', 'status' => StatusTagihan::Dibatalkan, 'dibatalkan_pada' => '2026-11-20 08:00:00']);
        $this->buatTagihanUji($anak, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Lunas', 'jatuh_tempo' => '2026-09-30', 'terbayar' => 50_000]);
        Tagihan::query()->where('nama', 'Lunas')->update(['updated_at' => '2026-10-05 08:00:00']);

        $this->jalankan();

        $this->assertSame('2026-11-20', $wali->fresh()->tanggal_calon_nonaktif->toDateString());
        $this->assertSame(Akun::STATUS_AKTIF, $wali->fresh()->status);
    }

    public function test_perintah_artisan_dan_jadwal_harian_terpasang(): void
    {
        $this->wali($this->anakKeluar('2026-09-01'));

        $this->artisan('telaga:nonaktifkan-wali-otomatis')->expectsOutputToContain('Dinonaktifkan: 1')->assertSuccessful();

        $terjadwal = collect(app(Schedule::class)->events())
            ->contains(fn ($event): bool => str_contains((string) $event->command, 'telaga:nonaktifkan-wali-otomatis'));
        $this->assertTrue($terjadwal);
        $this->assertArrayHasKey('telaga:nonaktifkan-wali-otomatis', Artisan::all());
    }

    public function test_dijalankan_dua_kali_tidak_menggandakan_log(): void
    {
        $this->wali($this->anakKeluar('2026-09-01'));

        $this->jalankan();
        $this->jalankan();

        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'akun.nonaktifkan_otomatis')->count());
    }
}
