<?php

namespace Tests\Feature\Ppdb;

use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Ppdb\JenisDokumen\Pages\ManageJenisDokumen;
use App\Filament\Resources\Ppdb\PeriodePpdb\Pages\ManagePeriodePpdb;
use App\Filament\Resources\Ppdb\PeriodePpdb\PeriodePpdbResource;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Halaman Periode dan Jenis Dokumen di menu PPDB (spec 4.1): tambah, Buka, Tutup, kursi terisi, dan tampilan baca saja.
 */
class PeriodePpdbHalamanTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private TahunAjaran $tahun;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-05 09:00:00');

        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->tahun = $this->buatTahun(2027);
    }

    /**
     * Masuk sebagai akun baru berperan tertentu.
     */
    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    public function test_operator_menambah_periode_dengan_dokumen_bawaan_tercentang(): void
    {
        $this->sebagai(PeranBawaan::Operator);
        $bawaan = JenisDokumen::query()->orderBy('id')->pluck('id')->all();

        Livewire::test(ManagePeriodePpdb::class)
            ->mountAction('create')
            ->assertSchemaStateSet(['dokumen_wajib' => $bawaan])
            ->fillForm(['tahun_ajaran_id' => $this->tahun->id, 'kuota' => 60])
            ->assertSchemaStateSet(['jatuh_tempo_uang_pangkal' => '2027-01-31'])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified('Periode PPDB ditambahkan.');

        $periode = PeriodePpdb::query()->sole();
        $this->assertSame(StatusPeriodePpdb::Draf, $periode->status);
        $this->assertSame($bawaan, $periode->dokumenWajib()->pluck('jenis_dokumen.id')->all());
    }

    public function test_pilihan_tahun_hanya_tahun_disiapkan_atau_aktif_tanpa_periode(): void
    {
        $this->sebagai(PeranBawaan::Operator);
        $this->buatTahun(2025, StatusTahunAjaran::Selesai);
        $sudah = $this->buatTahun(2028);
        $this->buatPeriode($sudah);

        Livewire::test(ManagePeriodePpdb::class)
            ->mountAction('create')
            ->assertFormFieldExists('tahun_ajaran_id', fn ($field): bool => array_values($field->getOptions()) === ['2027/2028', '2026/2027']);
    }

    public function test_buka_dan_tutup_dari_halaman_dengan_kursi_terisi(): void
    {
        $this->sebagai(PeranBawaan::Operator);
        $periode = $this->buatPeriode($this->tahun, kuota: 2);
        $this->buatPendaftaran($periode);
        $this->buatPendaftaran($periode);

        Livewire::test(ManagePeriodePpdb::class)
            ->assertCanSeeTableRecords([$periode])
            ->assertSee('2 dari 2')
            ->assertActionVisible(TestAction::make('tutup')->table($periode))
            ->assertActionVisible(TestAction::make('buka')->table($periode))
            ->assertActionHidden(TestAction::make('delete')->table($periode))
            ->callAction(TestAction::make('buka')->table($periode))
            ->assertNotified('PPDB 2027/2028 Dibuka.');

        $this->assertSame(StatusPeriodePpdb::Dibuka, $periode->fresh()?->status);
        $this->buatPendaftaran($periode, StatusPendaftaran::DaftarTunggu);

        $this->assertStringEndsWith('1 pendaftaran daftar tunggu akan menjadi Ditolak dengan alasan kuota penuh.', PeriodePpdbResource::akibatTutup($periode));

        Livewire::test(ManagePeriodePpdb::class)
            ->assertActionHidden(TestAction::make('buka')->table($periode))
            ->callAction(TestAction::make('tutup')->table($periode))
            ->assertNotified('PPDB 2027/2028 Ditutup.');

        $this->assertSame(StatusPeriodePpdb::Ditutup, $periode->fresh()->status);

        Livewire::test(ManagePeriodePpdb::class)
            ->assertActionVisible(TestAction::make('buka')->table($periode))
            ->assertSee('Buka Kembali');
    }

    public function test_dokumen_wajib_terkunci_di_formulir_ubah_setelah_formulir_dikirim(): void
    {
        $this->sebagai(PeranBawaan::Operator);
        $periode = $this->buatPeriode($this->tahun);
        $this->buatPendaftaran($periode);

        Livewire::test(ManagePeriodePpdb::class)
            ->mountAction(TestAction::make('edit')->table($periode))
            ->assertFormFieldDisabled('dokumen_wajib')
            ->assertFormFieldDisabled('tahun_ajaran_id')
            ->fillForm(['kuota' => 75])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $this->assertSame(75, $periode->fresh()?->kuota);
    }

    public function test_kepala_ra_hanya_melihat(): void
    {
        $this->sebagai(PeranBawaan::KepalaRa);
        $periode = $this->buatPeriode($this->tahun);
        $jenis = JenisDokumen::query()->firstOrFail();

        Livewire::test(ManagePeriodePpdb::class)
            ->assertCanSeeTableRecords([$periode])
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('buka')->table($periode))
            ->assertActionHidden(TestAction::make('tutup')->table($periode))
            ->assertActionHidden(TestAction::make('edit')->table($periode));

        Livewire::test(ManageJenisDokumen::class)
            ->assertCanSeeTableRecords([$jenis])
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('edit')->table($jenis));
    }

    public function test_jenis_dokumen_ditambah_dan_bawaan_tanpa_aksi_nonaktif(): void
    {
        $this->sebagai(PeranBawaan::Operator);
        $foto = JenisDokumen::query()->where('kode', 'foto_anak')->sole();

        Livewire::test(ManageJenisDokumen::class)
            ->assertSee('Bawaan')
            ->assertActionHidden(TestAction::make('aturAktif')->table($foto))
            ->assertActionHidden(TestAction::make('delete')->table($foto))
            ->assertActionVisible(TestAction::make('edit')->table($foto))
            ->callAction('create', ['nama' => 'KTP Orang Tua'])
            ->assertHasNoFormErrors()
            ->assertNotified('Jenis dokumen ditambahkan.');

        $ktp = JenisDokumen::query()->where('nama', 'KTP Orang Tua')->sole();

        Livewire::test(ManageJenisDokumen::class)
            ->assertActionVisible(TestAction::make('delete')->table($ktp))
            ->callAction(TestAction::make('aturAktif')->table($ktp))
            ->assertNotified('Jenis dokumen dinonaktifkan.');

        $this->assertFalse($ktp->fresh()?->aktif);
    }
}
