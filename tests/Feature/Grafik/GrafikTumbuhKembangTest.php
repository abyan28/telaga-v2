<?php

namespace Tests\Feature\Grafik;

use App\Actions\Rapor\SimpanPengukuran;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Rapor\PengukuranKelas;
use App\Livewire\Rapor\RaporWali;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Rapor\Pengukuran;
use App\Models\Rapor\StandarAntropometri;
use App\Models\Sistem\Akun;
use App\Support\Grafik\GrafikTumbuhKembang;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Grafik tumbuh kembang dengan garis acuan di panel staf dan portal wali (spec 7A.1). Waktu uji: 18/08/2027.
 */
class GrafikTumbuhKembangTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private Kelas $kelas;

    private Akun $guru;

    private Murid $bima;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-18 09:00:00');
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $this->kelas = $this->buatKelas($tahun, 'B1', 'B');
        $this->guru = $this->buatGuru('Bu Wali');
        $this->buatPenugasan($this->kelas, $this->guru, JenisPenugasan::WaliKelas, '2027-07-12');
        $this->bima = $this->buatMurid(['nama_lengkap' => 'Bima', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'tanggal_lahir' => '2022-08-18']);
        $this->tempatkan($this->bima, $this->kelas, '2027-07-12');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Mencatat pengukuran Bima pada tanggal itu.
     */
    private function ukur(string $tanggal, float $tinggi = 108, ?Murid $murid = null): void
    {
        app(SimpanPengukuran::class)->handle($this->guru, $murid ?? $this->bima, $this->kelas, [
            'tanggal_ukur' => $tanggal, 'tinggi_badan' => $tinggi, 'berat_badan' => 18, 'lingkar_kepala' => 50.5,
            'keterangan_lk' => 'Normal',
        ]);
    }

    public function test_anak_tanpa_pengukuran_tidak_punya_grafik(): void
    {
        $this->assertSame([], app(GrafikTumbuhKembang::class)->susun($this->bima));
    }

    public function test_garis_acuan_diambil_pada_umur_saat_diukur(): void
    {
        $this->ukur('2027-07-18', 107);
        $this->ukur('2027-08-18', 108.5);

        $grafik = app(GrafikTumbuhKembang::class)->susun($this->bima)['tb']['semua'];
        $baris = StandarAntropometri::query()->where('indeks', 'tb_u')->where('jenis_kelamin', 'L')->where('umur_bulan', 60)->firstOrFail();

        $this->assertSame(['Jul 27', 'Agt 27'], $grafik->kategori);
        $this->assertSame([107.0, 108.5], $grafik->seri[0]->nilai);
        $this->assertSame((float) $baris->plus_3sd, $grafik->seri[1]->nilai[1]);
        $this->assertSame((float) $baris->median, $grafik->seri[2]->nilai[1]);
        $this->assertSame((float) $baris->min_2sd, $grafik->seri[3]->nilai[1]);
        $this->assertNull($grafik->catatan);
    }

    public function test_lingkar_kepala_di_atas_60_bulan_tanpa_garis_acuan(): void
    {
        Carbon::setTestNow('2027-09-18 09:00:00');
        $this->ukur('2027-09-18');

        $grafik = app(GrafikTumbuhKembang::class)->susun($this->bima)['lk']['semua'];

        $this->assertSame([null], $grafik->seri[2]->nilai);
        $this->assertNotNull($grafik->catatan);
        $this->assertFalse($grafik->kosong());
    }

    public function test_rentang_dihitung_mundur_dari_pengukuran_terakhir(): void
    {
        // Pengukuran lama ditulis langsung karena action hanya menerima tanggal di tahun ajaran kelas.
        $this->ukur('2027-08-18');

        foreach (['2026-08-01', '2027-02-01', '2027-03-01'] as $bulan) {
            Pengukuran::query()->create([
                'murid_id' => $this->bima->id, 'kelas_id' => $this->kelas->id, 'bulan' => $bulan, 'tanggal_ukur' => $bulan, 'umur_bulan' => 50,
                'tinggi_badan' => 100, 'berat_badan' => 16, 'lingkar_kepala' => 50,
                'keterangan_tb' => 'Normal', 'keterangan_bb' => 'Normal', 'keterangan_lk' => 'Normal', 'dicatat_oleh_id' => $this->guru->id,
            ]);
        }

        $grafik = app(GrafikTumbuhKembang::class)->susun($this->bima)['bb'];

        $this->assertCount(2, $grafik['6']->kategori);
        $this->assertCount(3, $grafik['12']->kategori);
        $this->assertCount(4, $grafik['semua']->kategori);
    }

    public function test_jendela_riwayat_di_panel_menampilkan_grafik_untuk_guru_operator_dan_kepala(): void
    {
        $this->ukur('2027-08-18');

        foreach ([$this->guru, Akun::factory()->berperan(PeranBawaan::Operator)->create(), Akun::factory()->berperan(PeranBawaan::KepalaRa)->create()] as $akun) {
            Livewire::actingAs($akun)->test(PengukuranKelas::class)
                ->fillForm(['kelas_id' => $this->kelas->id])
                ->mountAction(TestAction::make('riwayat')->table($this->bima))
                ->assertMountedActionModalSeeHtml('data-grafik-tumbuh');
        }
    }

    public function test_wali_melihat_grafik_anaknya_saja(): void
    {
        $this->ukur('2027-08-18', 108.5);
        $lain = $this->buatMurid(['nama_lengkap' => 'Dodi', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'tanggal_lahir' => '2022-08-18']);
        $this->tempatkan($lain, $this->kelas, '2027-07-12');
        $this->ukur('2027-08-18', 119.5, $lain);
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->bima->wali()->attach($wali);

        Livewire::actingAs($wali)->withQueryParams(['anak' => $lain->slug])->test(RaporWali::class)
            ->assertSeeHtml('data-grafik-tumbuh')
            ->assertSee('108,5 cm')
            ->assertDontSee('119,5 cm');
    }
}
