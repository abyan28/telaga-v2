<?php

namespace Tests\Feature\Kesiswaan;

use App\Enums\Kesiswaan\HasilKenaikan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Kesiswaan\KenaikanKelas;
use App\Filament\Resources\Kesiswaan\TahunAjaran\Pages\ManageTahunAjaran;
use App\Filament\Resources\Kesiswaan\TahunAjaran\TahunAjaranResource;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\RencanaKenaikan;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Halaman Kenaikan Kelas dan dialog Aktifkan di panel staf (spec 2.6): akses, ringkasan, jendela Atur Kenaikan.
 */
class KenaikanKelasHalamanTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private TahunAjaran $lama;

    private TahunAjaran $tujuan;

    private Kelas $a1;

    private Kelas $b1;

    private Kelas $b1Baru;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-10 10:00:00');

        $this->lama = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->tujuan = $this->buatTahun(2027);
        $this->a1 = $this->buatKelas($this->lama, 'A1', 'A');
        $this->b1 = $this->buatKelas($this->lama, 'B1', 'B');
        $this->b1Baru = $this->buatKelas($this->tujuan, 'B1', 'B');
    }

    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    private function muridDi(Kelas $kelas, string $nama): Murid
    {
        $murid = $this->buatMurid(['nama_lengkap' => $nama]);
        $this->tempatkan($murid, $kelas, '2026-07-12');

        return $murid;
    }

    /**
     * @return array<string, array{PeranBawaan, bool}>
     */
    public static function peranDanAkses(): array
    {
        return [
            'Admin' => [PeranBawaan::Admin, true],
            'Operator' => [PeranBawaan::Operator, true],
            'Kepala RA' => [PeranBawaan::KepalaRa, true],
            'Bendahara' => [PeranBawaan::Bendahara, false],
            'Guru' => [PeranBawaan::Guru, false],
            'Wali' => [PeranBawaan::Wali, false],
        ];
    }

    #[DataProvider('peranDanAkses')]
    public function test_halaman_hanya_untuk_pemegang_izin_akademik(PeranBawaan $peran, bool $boleh): void
    {
        $this->sebagai($peran);

        $this->get('/staf/tahun-ajaran-dan-kelas/kenaikan-kelas')->assertStatus($boleh ? 200 : 403);
    }

    public function test_halaman_menampilkan_arah_kenaikan_dan_ringkasan_per_kelas(): void
    {
        $this->sebagai(PeranBawaan::Operator);
        $ani = $this->muridDi($this->a1, 'Ani');
        $this->muridDi($this->a1, 'Bela');
        RencanaKenaikan::query()->create(['murid_id' => $ani->id, 'tahun_ajaran_id' => $this->tujuan->id, 'hasil' => HasilKenaikan::Naik, 'kelas_tujuan_id' => $this->b1Baru->id]);

        Livewire::test(KenaikanKelas::class)
            ->assertSee('Dari tahun ajaran 2026/2027 ke 2027/2028')
            ->assertSee('Tahun Ajaran')
            ->assertCanSeeTableRecords([$this->a1, $this->b1])
            ->assertTableColumnStateSet('jumlah_murid', 2, $this->a1)
            ->assertTableColumnStateSet('naik', 1, $this->a1)
            ->assertTableColumnStateSet('belum', 1, $this->a1)
            ->assertTableColumnStateSet('jumlah_murid', 0, $this->b1);
    }

    public function test_tab_kenaikan_kelas_tampil_di_kelompok_tahun_ajaran_dan_kelas(): void
    {
        $this->sebagai(PeranBawaan::Operator);

        $this->get('/staf/tahun-ajaran-dan-kelas/kelas')
            ->assertOk()
            ->assertSee('href="'.url('/staf/tahun-ajaran-dan-kelas/kenaikan-kelas').'"', false);
    }

    public function test_kelas_tujuan_untuk_semua_mengisi_semua_murid_kelompok_a(): void
    {
        $this->sebagai(PeranBawaan::Operator);
        $b2Baru = $this->buatKelas($this->tujuan, 'B2', 'B');
        $ani = $this->muridDi($this->a1, 'Ani');
        $bela = $this->muridDi($this->a1, 'Bela');

        Livewire::test(KenaikanKelas::class)
            ->mountAction(TestAction::make('atur')->table($this->a1))
            ->fillForm(['kelas_semua' => $b2Baru->id])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified('Rencana kenaikan 2 murid disimpan.');

        foreach ([$ani, $bela] as $murid) {
            $rencana = RencanaKenaikan::query()->where('murid_id', $murid->id)->sole();
            $this->assertSame(HasilKenaikan::Naik, $rencana->hasil);
            $this->assertSame($b2Baru->id, $rencana->kelas_tujuan_id);
        }
    }

    public function test_usulan_awal_kelompok_a_naik_ke_satu_satunya_kelas_kelompok_b(): void
    {
        $this->sebagai(PeranBawaan::Operator);
        $ani = $this->muridDi($this->a1, 'Ani');

        Livewire::test(KenaikanKelas::class)
            ->callAction(TestAction::make('atur')->table($this->a1))
            ->assertNotified('Rencana kenaikan 1 murid disimpan.');

        $rencana = RencanaKenaikan::query()->where('murid_id', $ani->id)->sole();
        $this->assertSame(HasilKenaikan::Naik, $rencana->hasil);
        $this->assertSame($this->b1Baru->id, $rencana->kelas_tujuan_id);
    }

    public function test_usulan_awal_kelompok_b_lulus(): void
    {
        $this->sebagai(PeranBawaan::Operator);
        $cici = $this->muridDi($this->b1, 'Cici');

        Livewire::test(KenaikanKelas::class)
            ->callAction(TestAction::make('atur')->table($this->b1));

        $rencana = RencanaKenaikan::query()->where('murid_id', $cici->id)->sole();
        $this->assertSame(HasilKenaikan::Lulus, $rencana->hasil);
        $this->assertNull($rencana->kelas_tujuan_id);
    }

    public function test_kepala_ra_hanya_melihat(): void
    {
        $this->sebagai(PeranBawaan::KepalaRa);

        Livewire::test(KenaikanKelas::class)
            ->assertActionHidden(TestAction::make('atur')->table($this->a1))
            ->assertActionVisible(TestAction::make('lihat')->table($this->a1));
    }

    public function test_tanpa_tahun_berikutnya_tidak_ada_tombol_atur(): void
    {
        $this->sebagai(PeranBawaan::Operator);
        $this->b1Baru->delete();
        $this->tujuan->semester()->delete();
        $this->tujuan->delete();

        Livewire::test(KenaikanKelas::class)
            ->assertSee('Tahun ajaran berikutnya belum dibuat')
            ->assertActionHidden(TestAction::make('atur')->table($this->a1))
            ->assertActionHidden(TestAction::make('lihat')->table($this->a1));
    }

    public function test_dialog_aktifkan_menyebut_rencana_dan_peringatan_sebagai_daftar(): void
    {
        $ani = $this->muridDi($this->a1, 'Ani');
        RencanaKenaikan::query()->create(['murid_id' => $ani->id, 'tahun_ajaran_id' => $this->tujuan->id, 'hasil' => HasilKenaikan::Naik, 'kelas_tujuan_id' => $this->b1Baru->id]);
        $this->muridDi($this->b1, 'Budi <Tanpa Rencana>');

        $isi = TahunAjaranResource::isiDialogAktifkan($this->tujuan)->toHtml();

        $this->assertStringContainsString('Tahun ajaran 2026/2027 akan menjadi Selesai', $isi);
        $this->assertStringContainsString('Kenaikan kelas yang akan diterapkan: 1 naik, 0 tinggal kelas, 0 lulus.', $isi);
        $this->assertStringContainsString('<li>', $isi);
        $this->assertStringContainsString('Budi &lt;Tanpa Rencana&gt;', $isi);
    }

    public function test_aktifkan_dari_halaman_menerapkan_kenaikan(): void
    {
        Carbon::setTestNow('2027-07-12 08:00:00');
        $this->sebagai(PeranBawaan::Operator);
        $ani = $this->muridDi($this->a1, 'Ani');
        RencanaKenaikan::query()->create(['murid_id' => $ani->id, 'tahun_ajaran_id' => $this->tujuan->id, 'hasil' => HasilKenaikan::Naik, 'kelas_tujuan_id' => $this->b1Baru->id]);

        Livewire::test(ManageTahunAjaran::class)
            ->callAction(TestAction::make('aktifkan')->table($this->tujuan))
            ->assertNotified('Tahun ajaran 2027/2028 sekarang Aktif.');

        $this->assertSame($this->b1Baru->id, $ani->fresh()->kelasSaatIni()?->id);
    }
}
