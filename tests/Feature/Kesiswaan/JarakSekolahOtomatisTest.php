<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\JarakKeSekolah;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\Transportasi;
use App\Enums\Kesiswaan\WaktuTempuh;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\Murid\Pages\UbahMurid;
use App\Livewire\Wali\DataTambahanMurid;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Support\Pengaturan;
use App\Support\Peta\HitungJarakSekolah;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Usulan jarak dan waktu tempuh lewat OpenRouteService (Task 5.9, alur 5). Layanan selalu dipalsukan: tidak ada panggilan
 * sungguhan.
 */
class JarakSekolahOtomatisTest extends TestCase
{
    use DataMuridUji;
    use RefreshDatabase;

    private const KUNCI = 'kunci-uji-rahasia-123';

    private Akun $wali;

    private Murid $anak;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.openrouteservice.key' => self::KUNCI, 'services.openrouteservice.url' => 'https://ors.uji.test/openrouteservice']);
        $this->simpanTitikSekolah();

        $this->wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->anak = $this->buatMurid(['nama_lengkap' => 'Anak Saya Rahasia', 'nik' => '3215010101200001', 'status' => StatusMurid::Calon]);
        $this->wali->anak()->attach($this->anak->id);
    }

    /**
     * Menyimpan titik sekolah di Pengaturan, karena nilai bawaan tidak dihitung sebagai "sudah diisi".
     */
    private function simpanTitikSekolah(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        app(SimpanPengaturan::class)->handle($admin, ['titik_peta' => ['lintang' => -6.3629569, 'bujur' => 107.3782270]]);
    }

    /**
     * Memalsukan jawaban rute: jarak dalam meter dan durasi dalam detik.
     */
    private function palsukanRute(float $meter, float $detik): void
    {
        Http::fake(['ors.uji.test/*' => Http::response(['routes' => [['summary' => ['distance' => $meter, 'duration' => $detik]]]])]);
    }

    public function test_rentang_jarak_di_semua_batas(): void
    {
        foreach ([
            [0, JarakKeSekolah::Kurang5Km], [4999, JarakKeSekolah::Kurang5Km],
            [5000, JarakKeSekolah::Antara5Dan10Km], [10499, JarakKeSekolah::Antara5Dan10Km],
            [10500, JarakKeSekolah::Antara11Dan20Km], [20499, JarakKeSekolah::Antara11Dan20Km],
            [20500, JarakKeSekolah::Antara21Dan30Km], [30499, JarakKeSekolah::Antara21Dan30Km],
            [30500, JarakKeSekolah::Lebih30Km], [90000, JarakKeSekolah::Lebih30Km],
        ] as [$meter, $harapan]) {
            $this->assertSame($harapan, HitungJarakSekolah::rentangJarak($meter), "{$meter} m");
        }
    }

    public function test_rentang_waktu_di_semua_batas(): void
    {
        foreach ([
            [1, WaktuTempuh::Menit1Sampai10], [600, WaktuTempuh::Menit1Sampai10], [601, WaktuTempuh::Menit10Sampai19],
            [1140, WaktuTempuh::Menit10Sampai19], [1141, WaktuTempuh::Menit20Sampai29], [1740, WaktuTempuh::Menit20Sampai29],
            [1741, WaktuTempuh::Menit30Sampai39], [2340, WaktuTempuh::Menit30Sampai39], [2341, WaktuTempuh::Jam1Sampai2],
            [7200, WaktuTempuh::Jam1Sampai2], [7201, WaktuTempuh::LebihDari2Jam],
        ] as [$detik, $harapan]) {
            $this->assertSame($harapan, HitungJarakSekolah::rentangWaktu($detik), "{$detik} detik");
        }
    }

    /**
     * @return array<string, array{?Transportasi, string}>
     */
    public static function profilPerTransportasi(): array
    {
        return [
            'jalan kaki' => [Transportasi::JalanKaki, 'foot-walking'],
            'sepeda' => [Transportasi::Sepeda, 'cycling-regular'],
            'sepeda motor' => [Transportasi::SepedaMotor, 'driving-car'],
            'lainnya' => [Transportasi::Lainnya, 'driving-car'],
            'belum dipilih' => [null, 'driving-car'],
        ];
    }

    #[DataProvider('profilPerTransportasi')]
    public function test_profil_rute_mengikuti_transportasi(?Transportasi $transportasi, string $profil): void
    {
        $this->palsukanRute(3000, 600);

        $hasil = app(HitungJarakSekolah::class)->usulkan($this->wali, '-6.2', '107.1', $transportasi);

        $this->assertTrue($hasil->berhasilDihitung());
        Http::assertSent(fn (Request $r): bool => $r->url() === "https://ors.uji.test/openrouteservice/v2/directions/{$profil}");
    }

    public function test_titik_bawaan_dipakai_jika_pengaturan_belum_diisi(): void
    {
        $this->palsukanRute(3000, 600);
        BarisPengaturan::query()->where('kunci', 'titik_peta')->delete();
        app(Pengaturan::class)->lupakan();

        $hasil = app(HitungJarakSekolah::class)->usulkan($this->wali, '-6.2', '107.1', null);

        $this->assertTrue($hasil->berhasilDihitung());
        Http::assertSent(fn (Request $r): bool => $r->data()['coordinates'][1] === [107.378227, -6.3629569]);
    }

    public function test_hanya_dua_titik_dan_kunci_yang_dikirim(): void
    {
        $this->palsukanRute(3000, 600);

        app(HitungJarakSekolah::class)->usulkan($this->wali, '-6.2', '107.1', Transportasi::JalanKaki);

        Http::assertSent(function (Request $r): bool {
            $this->assertSame(['coordinates'], array_keys($r->data()));
            $this->assertSame([[107.1, -6.2], [107.378227, -6.3629569]], $r->data()['coordinates']);
            $this->assertSame(self::KUNCI, $r->header('Authorization')[0]);
            $badan = json_encode($r->data());
            $this->assertStringNotContainsString('Rahasia', $badan);
            $this->assertStringNotContainsString('3215010101200001', $badan);
            $this->assertStringNotContainsString($this->wali->email, $badan);

            return true;
        });
    }

    public function test_tanpa_kunci_atau_koordinat_tidak_memanggil_layanan(): void
    {
        Http::fake();
        $hitung = app(HitungJarakSekolah::class);

        config(['services.openrouteservice.key' => null]);
        $this->assertFalse($hitung->tersedia());
        $this->assertFalse($hitung->usulkan($this->wali, '-6.2', '107.1', null)->berhasilDihitung());

        config(['services.openrouteservice.key' => self::KUNCI]);
        $this->assertStringContainsString('lokasi rumah', (string) $hitung->usulkan($this->wali, '', '107.1', null)->pesan);
        $this->assertStringContainsString('lokasi rumah', (string) $hitung->usulkan($this->wali, '-6.2', 'abc', null)->pesan);

        Http::assertNothingSent();
    }

    /**
     * @return array<string, array{int}>
     */
    public static function jawabanGagal(): array
    {
        return ['kuota harian habis' => [403], 'kuota menit habis' => [429], 'galat server' => [500], 'titik tak terjangkau' => [404]];
    }

    #[DataProvider('jawabanGagal')]
    public function test_jawaban_galat_menghasilkan_pesan_tanpa_pengecualian_dan_tanpa_koordinat_di_log(int $status): void
    {
        $log = Log::spy();
        Http::fake(['ors.uji.test/*' => Http::response(['error' => 'x'], $status)]);

        $hasil = app(HitungJarakSekolah::class)->usulkan($this->wali, '-6.2345678', '107.1234567', null);

        $this->assertFalse($hasil->berhasilDihitung());
        $this->assertSame(HitungJarakSekolah::PESAN_GAGAL, $hasil->pesan);
        $log->shouldHaveReceived('warning')->withArgs(function (string $pesan, array $konteks = []) use ($status): bool {
            $this->assertStringNotContainsString('-6.2345678', $pesan.json_encode($konteks));
            $this->assertStringNotContainsString('107.1234567', $pesan.json_encode($konteks));

            return ($konteks['status'] ?? null) === $status;
        });
    }

    public function test_jaringan_putus_dan_jawaban_rusak_menghasilkan_pesan(): void
    {
        Http::fake(['ors.uji.test/*' => fn () => throw new ConnectionException('timeout')]);
        $putus = app(HitungJarakSekolah::class)->usulkan($this->wali, '-6.2', '107.1', null);

        Http::fake(['ors.uji.test/*' => Http::response(['routes' => []])]);
        $rusak = app(HitungJarakSekolah::class)->usulkan($this->wali, '-6.2', '107.1', null);

        $this->assertSame([HitungJarakSekolah::PESAN_GAGAL, HitungJarakSekolah::PESAN_GAGAL], [$putus->pesan, $rusak->pesan]);
    }

    public function test_batas_per_akun_per_jam_dan_per_hari_untuk_sistem(): void
    {
        $this->palsukanRute(3000, 600);
        $hitung = app(HitungJarakSekolah::class);
        RateLimiter::clear("ors-jarak:{$this->wali->id}");

        for ($i = 0; $i < HitungJarakSekolah::BATAS_PER_JAM; $i++) {
            $this->assertTrue($hitung->usulkan($this->wali, '-6.2', '107.1', null)->berhasilDihitung());
        }

        $this->assertSame(HitungJarakSekolah::PESAN_BATAS, $hitung->usulkan($this->wali, '-6.2', '107.1', null)->pesan);
        Http::assertSentCount(HitungJarakSekolah::BATAS_PER_JAM);

        $lain = Akun::factory()->create();
        Cache::put('ors:hari:'.now()->format('Ymd'), HitungJarakSekolah::BATAS_PER_HARI, 3600);
        $this->assertSame(HitungJarakSekolah::PESAN_BATAS, $hitung->usulkan($lain, '-6.2', '107.1', null)->pesan);
        Http::assertSentCount(HitungJarakSekolah::BATAS_PER_JAM);
    }

    public function test_tombol_di_halaman_wali_mengisi_jarak_dan_waktu_tanpa_menyimpan(): void
    {
        $this->palsukanRute(7200, 1500);
        $this->actingAs($this->wali);

        Livewire::test(DataTambahanMurid::class, ['murid' => $this->anak->slug])
            ->assertSee('Hitung Jarak dan Waktu')
            ->assertSee('mengirim lokasi rumah ke layanan peta')
            ->set('isian.lintang', '-6.2345678')
            ->set('isian.bujur', '107.1234567')
            ->set('isian.transportasi', 'sepeda_motor')
            ->call('hitungJarak')
            ->assertSet('isian.jarak_ke_sekolah', '5_10km')
            ->assertSet('isian.waktu_tempuh', '20_29_menit')
            ->assertSet('jarakOtomatis', true)
            ->assertSee('perkiraan')
            ->assertSee('OpenStreetMap contributors');

        $this->assertNull($this->anak->fresh()->jarak_ke_sekolah, 'Usulan tidak disimpan sebelum wali menekan Simpan.');
    }

    public function test_halaman_wali_gagal_menampilkan_pesan_dan_tetap_dapat_disimpan(): void
    {
        Http::fake(['ors.uji.test/*' => Http::response([], 429)]);
        $this->actingAs($this->wali);

        Livewire::test(DataTambahanMurid::class, ['murid' => $this->anak->slug])
            ->set('isian.lintang', '-6.2345678')
            ->set('isian.bujur', '107.1234567')
            ->set('isian.jarak_ke_sekolah', '11_20km')
            ->call('hitungJarak')
            ->assertSet('isian.jarak_ke_sekolah', '11_20km')
            ->assertSet('jarakOtomatis', false)
            ->assertSee(HitungJarakSekolah::PESAN_GAGAL)
            ->set('isian.yang_membiayai', 'orang_tua')
            ->set('isian.status_tempat_tinggal', 'ayah_kandung')
            ->set('isian.transportasi', 'jalan_kaki')
            ->set('isian.waktu_tempuh', '1_10_menit')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('11_20km', $this->anak->fresh()->jarak_ke_sekolah->value);
    }

    public function test_tombol_tersembunyi_tanpa_kunci(): void
    {
        config(['services.openrouteservice.key' => null]);
        $this->actingAs($this->wali);

        Livewire::test(DataTambahanMurid::class, ['murid' => $this->anak->slug])->assertDontSee('Hitung Jarak dan Waktu');
    }

    public function test_halaman_tidak_pernah_menampilkan_kunci_layanan(): void
    {
        $this->palsukanRute(3000, 600);

        $this->actingAs($this->wali)->get(route('portal.data-tambahan', $this->anak->slug))->assertOk()->assertDontSee(self::KUNCI);
    }

    public function test_koordinat_tidak_masuk_log_aktivitas(): void
    {
        $this->palsukanRute(3000, 600);
        $this->actingAs($this->wali);
        $sebelum = LogAktivitas::query()->count();

        Livewire::test(DataTambahanMurid::class, ['murid' => $this->anak->slug])
            ->set('isian.lintang', '-6.2345678')
            ->set('isian.bujur', '107.1234567')
            ->call('hitungJarak');

        $this->assertSame($sebelum, LogAktivitas::query()->count(), 'Menghitung jarak tidak menulis log aktivitas.');
        $this->assertStringNotContainsString('-6.2345678', json_encode(LogAktivitas::query()->get()->toArray()));
    }

    public function test_form_murid_staf_mengisi_jarak_dan_waktu(): void
    {
        $this->palsukanRute(25000, 3000);
        $murid = $this->buatMurid(['lintang' => '-6.2345678', 'bujur' => '107.1234567', 'transportasi' => 'sepeda_motor']);
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());

        Livewire::test(UbahMurid::class, ['record' => $murid->id])
            ->callAction(TestAction::make('hitungJarak')->schemaComponent('jarak_ke_sekolah'))
            ->assertFormSet(['jarak_ke_sekolah' => '21_30km', 'waktu_tempuh' => '1_2_jam']);

        $this->assertNull($murid->fresh()->jarak_ke_sekolah);
    }

    public function test_form_murid_gagal_tidak_mengubah_pilihan(): void
    {
        Http::fake(['ors.uji.test/*' => Http::response([], 500)]);
        $murid = $this->buatMurid(['lintang' => '-6.2345678', 'bujur' => '107.1234567', 'jarak_ke_sekolah' => '5_10km']);
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());

        Livewire::test(UbahMurid::class, ['record' => $murid->id])
            ->callAction(TestAction::make('hitungJarak')->schemaComponent('jarak_ke_sekolah'))
            ->assertFormSet(['jarak_ke_sekolah' => '5_10km']);
    }
}
