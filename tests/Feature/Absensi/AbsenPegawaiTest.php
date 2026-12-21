<?php

namespace Tests\Feature\Absensi;

use App\Actions\Absensi\CatatAbsenPegawai;
use App\Actions\Absensi\HapusTitikAbsen;
use App\Actions\Absensi\SimpanTitikAbsen;
use App\Actions\Sistem\AturPeranAkun;
use App\Actions\Sistem\SimpanPegawai;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Absensi\AbsenSaya;
use App\Filament\Pages\Absensi\JamKerjaPegawai;
use App\Filament\Resources\Absensi\TitikAbsen\Pages\ManageTitikAbsen;
use App\Filament\Resources\Absensi\TitikAbsen\TitikAbsenResource;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\HariLibur;
use App\Models\Absensi\TitikAbsen;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Models\Sistem\Peran;
use App\Support\Absensi\JarakLokasi;
use App\Support\Absensi\KalenderSekolah;
use App\Support\Pengaturan;
use Carbon\Carbon;
use Filament\Schemas\Schema;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataPegawaiUji;
use Tests\Support\IsianPegawaiUji;
use Tests\TestCase;

/**
 * Titik lokasi, jam kerja, tanda wajib absen, dan absen dari ponsel (spec 8.1, alur 10, arsi 7).
 * Waktu uji: Rabu 18/08/2027 pukul 06.55.
 */
class AbsenPegawaiTest extends TestCase
{
    use DataPegawaiUji;
    use RefreshDatabase;

    private const LINTANG = -6.3629569;

    private const BUJUR = 107.3782270;

    private Akun $guru;

    private TitikAbsen $titik;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-18 06:55:40');
        // Absen dari ponsel pribadi mati sejak Task 13.2; tes jalur ponsel menyalakannya.
        BarisPengaturan::query()->updateOrCreate(['kunci' => KunciPengaturan::AbsenPonselAktif->value], ['nilai' => true]);
        app(Pengaturan::class)->lupakan();
        $this->guru = $this->buatPegawai('Bu Guru');
        $this->titik = TitikAbsen::query()->create(['nama' => 'Gedung 1', 'lintang' => self::LINTANG, 'bujur' => self::BUJUR, 'radius' => 20]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Absen dari titik berjarak `$meterUtara` meter ke utara titik.
     */
    private function absen(string $arah = 'masuk', float $meterUtara = 5, float $akurasi = 10, ?Akun $akun = null): AbsensiPegawai
    {
        return app(CatatAbsenPegawai::class)->handle($akun ?? $this->guru, $arah, self::LINTANG + $meterUtara / 111_195, self::BUJUR, $akurasi);
    }

    private function assertDitolak(string $pesan, callable $kerja): void
    {
        try {
            $kerja();
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString($pesan, $e->getMessage());
        }
    }

    public function test_jarak_haversine_mendekati_nilai_sebenarnya(): void
    {
        $this->assertEqualsWithDelta(111_195, JarakLokasi::meter(0, 0, 1, 0), 1);
        $this->assertEqualsWithDelta(20, JarakLokasi::meter(self::LINTANG, self::BUJUR, self::LINTANG + 20 / 111_195, self::BUJUR), 0.1);
    }

    public function test_absen_masuk_dan_pulang_dalam_radius_tersimpan_tanpa_koordinat(): void
    {
        $catatan = $this->absen();

        $this->assertSame('06:55:00', $catatan->jam_masuk);
        $this->assertSame('07:00:00', $catatan->jam_masuk_resmi);
        $this->assertSame('12:00:00', $catatan->jam_pulang_resmi);
        $this->assertSame($this->titik->id, $catatan->titik_masuk_id);
        $this->assertSame(5, $catatan->jarak_masuk);
        $this->assertSame(10, $catatan->akurasi_masuk);

        Carbon::setTestNow('2027-08-18 12:05:00');
        $catatan = $this->absen('pulang');

        $this->assertSame('12:05:00', $catatan->jam_pulang);
        $this->assertSame(1, AbsensiPegawai::query()->count());
        $log = LogAktivitas::query()->where('aksi', 'absensi_pegawai.masuk')->firstOrFail();
        $this->assertStringNotContainsString((string) self::BUJUR, json_encode($log->nilai_baru));
    }

    public function test_di_luar_radius_atau_akurasi_buruk_ditolak(): void
    {
        $this->assertDitolak('di luar area absen', fn () => $this->absen(meterUtara: 35));
        $this->assertDitolak(CatatAbsenPegawai::PESAN_TIDAK_AKURAT, fn () => $this->absen(akurasi: 51));
        $this->assertSame(0, AbsensiPegawai::query()->count());

        $this->absen(akurasi: 50);
        $this->assertSame(1, AbsensiPegawai::query()->count());
    }

    public function test_titik_yang_radiusnya_mencakup_dipakai_dan_titik_nonaktif_diabaikan(): void
    {
        TitikAbsen::query()->create(['nama' => 'Gedung 2', 'lintang' => self::LINTANG + 40 / 111_195, 'bujur' => self::BUJUR, 'radius' => 20]);

        $this->assertSame('Gedung 2', $this->absen(meterUtara: 35)->titikMasuk->nama);

        TitikAbsen::query()->update(['aktif' => false]);
        $this->assertDitolak('belum diatur', fn () => $this->absen('pulang'));
    }

    public function test_pulang_sebelum_masuk_dan_absen_ganda_ditolak(): void
    {
        $this->assertDitolak('setelah absen Masuk', fn () => $this->absen('pulang'));

        $this->absen();
        $this->assertDitolak('sudah absen masuk', fn () => $this->absen());

        $this->absen('pulang');
        $this->assertDitolak('sudah absen pulang', fn () => $this->absen('pulang'));
    }

    public function test_bukan_hari_kerja_ditolak_kecuali_libur_pegawai_tetap_masuk(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $libur = HariLibur::query()->create(['tanggal_mulai' => '2027-08-18', 'tanggal_selesai' => '2027-08-18', 'keterangan' => 'Libur', 'dibuat_oleh_id' => $operator->id]);

        $this->assertDitolak('bukan hari kerja', fn () => $this->absen());

        $libur->update(['pegawai_tetap_masuk' => true]);
        $this->absen();

        Carbon::setTestNow('2027-08-21 07:00:00');
        $this->assertDitolak('bukan hari kerja', fn () => $this->absen());
        $this->assertCount(5, app(KalenderSekolah::class)->hariKerjaDalam(Carbon::parse('2027-08-16'), Carbon::parse('2027-08-22')));
    }

    public function test_akun_yang_tidak_wajib_absen_ditolak(): void
    {
        $this->expectException(AuthorizationException::class);

        $this->absen(akun: Akun::factory()->berperan(PeranBawaan::Operator)->create());
    }

    public function test_guru_dan_kepala_ra_otomatis_wajib_absen_dan_staf_lain_lewat_profil(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $akun = Akun::factory()->create();

        app(AturPeranAkun::class)->handle($admin, $akun, [Peran::bawaan(PeranBawaan::Guru)->id]);
        $this->assertTrue($akun->refresh()->wajib_absen);
        $this->assertSame('2027-08-18', $akun->wajib_absen_sejak->toDateString());

        app(SimpanPegawai::class)->handle($admin, $akun, IsianPegawaiUji::lengkap(['wajib_absen' => false]));
        $this->assertTrue($akun->refresh()->wajib_absen, 'Guru tidak boleh dimatikan.');

        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        app(SimpanPegawai::class)->handle($admin, $operator, IsianPegawaiUji::lengkap(['wajib_absen' => true]));
        $this->assertTrue($operator->refresh()->wajib_absen);

        app(SimpanPegawai::class)->handle($admin, $operator, ['wajib_absen' => false]);
        $this->assertFalse($operator->refresh()->wajib_absen);
        $this->assertNull($operator->wajib_absen_sejak);
    }

    public function test_titik_lokasi_hanya_diatur_pemegang_izin_dan_titik_terpakai_tidak_dapat_dihapus(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $titik = app(SimpanTitikAbsen::class)->handle($admin, ['nama' => 'Gedung 3', 'lintang' => '1', 'bujur' => '2', 'radius' => 30]);
        $this->assertSame(30, $titik->radius);
        app(HapusTitikAbsen::class)->handle($admin, $titik);
        $this->assertModelMissing($titik);

        $this->absen();
        $this->assertDitolak('sudah dipakai', fn () => app(HapusTitikAbsen::class)->handle($admin, $this->titik));

        $this->expectException(AuthorizationException::class);
        app(SimpanTitikAbsen::class)->handle(Akun::factory()->berperan(PeranBawaan::Operator)->create(), ['nama' => 'X', 'lintang' => 1, 'bujur' => 1, 'radius' => 20]);
    }

    public function test_jam_kerja_disimpan_dan_salinannya_dipakai_absensi(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        $this->assertDitolak('sesudah jam masuk', fn () => app(SimpanPengaturan::class)->jamKerja($admin, ['rabu' => ['masuk' => '12:00', 'pulang' => '07:00']]));

        app(SimpanPengaturan::class)->jamKerja($admin, ['rabu' => ['masuk' => '07:30', 'pulang' => '13:00']]);
        $this->assertSame('07:30:00', $this->absen()->jam_masuk_resmi);

        $this->expectException(AuthorizationException::class);
        app(SimpanPengaturan::class)->jamKerja($this->guru, ['rabu' => ['masuk' => '07:00', 'pulang' => '12:00']]);
    }

    public function test_halaman_sesuai_hak(): void
    {
        $this->actingAs($this->guru);
        $this->get(AbsenSaya::getUrl())->assertOk()->assertSee('Absen Saya');
        $this->get(JamKerjaPegawai::getUrl())->assertForbidden();
        Livewire::test(ManageTitikAbsen::class)->assertForbidden();

        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->actingAs($operator)->get(AbsenSaya::getUrl())->assertForbidden();

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create());
        Livewire::test(ManageTitikAbsen::class)->assertOk()->assertSee('Gedung 1');
        Livewire::test(JamKerjaPegawai::class)->assertOk()->assertSee('Rabu')->call('simpan')->assertHasNoFormErrors();
    }

    public function test_formulir_titik_lokasi_memuat_peta_dengan_radius_dan_lokasi_saya(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create());

        // Isi jendela Filament tidak terbaca dari html() Livewire, jadi formulirnya dirender langsung dengan jalur state tertentu.
        $halaman = Livewire::test(ManageTitikAbsen::class)->instance();
        $this->assertInstanceOf(ManageTitikAbsen::class, $halaman);
        $html = Schema::make($halaman)->statePath('mountedActions.0.data')->components(TitikAbsenResource::formulir())->toHtml();

        // Peta Leaflet (Task 14.18): jalur isian mengikuti state formulir jendela, dengan radius dan tombol lokasi saya.
        $this->assertStringContainsString('Peta untuk memilih titik absen', $html);
        $this->assertStringContainsString('Pakai Lokasi Saya', $html);
        $this->assertStringContainsString('\u0022radius\u0022:\u0022mountedActions.0.data.radius\u0022', $html);
        $this->assertStringContainsString('\u0022lintang\u0022:\u0022mountedActions.0.data.lintang\u0022', $html);
    }

    public function test_absen_lewat_halaman_menyimpan_catatan_dan_penolakan_tidak_menyimpan(): void
    {
        $this->actingAs($this->guru);

        Livewire::test(AbsenSaya::class)->call('absen', 'masuk', self::LINTANG, self::BUJUR, 80);
        $this->assertSame(0, AbsensiPegawai::query()->count());

        Livewire::test(AbsenSaya::class)->call('absen', 'masuk', self::LINTANG, self::BUJUR, 8);
        $this->assertSame(1, AbsensiPegawai::query()->count());
    }

    public function test_skrip_tombol_absen_tidak_tersambung_menjadi_satu_baris(): void
    {
        $this->actingAs($this->guru);

        // `@js()` menelan baris baru sesudahnya, sehingga pernyataannya wajib ditutup titik koma.
        Livewire::test(AbsenSaya::class)->assertSeeHtml("di luar ruangan';");
    }

    public function test_jam_kerja_yang_ditolak_tampil_sebagai_pemberitahuan_bukan_galat(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create());

        Livewire::test(JamKerjaPegawai::class)
            ->fillForm(['senin' => ['masuk' => '12:00', 'pulang' => '07:00']])
            ->call('simpan')
            ->assertNotified('Tidak dapat diproses');
    }
}
