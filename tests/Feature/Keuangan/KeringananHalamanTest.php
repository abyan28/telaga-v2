<?php

namespace Tests\Feature\Keuangan;

use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusKeringanan;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Keuangan\RekapKeringanan;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Filament\Resources\Kesiswaan\Murid\RelationManagers\KeringananRelationManager;
use App\Filament\Resources\Keuangan\KeringananMurid\KeringananMuridResource;
use App\Filament\Resources\Keuangan\KeringananMurid\Pages\ManageKeringananMurid;
use App\Filament\Resources\Ppdb\Pendaftaran\Pages\ManagePendaftaran;
use App\Models\Keuangan\KeringananMurid;
use App\Models\Ppdb\PengecualianTunggakanPpdb;
use App\Models\Sistem\Akun;
use App\Support\Beranda\BerandaKepalaRa;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPpdbUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Halaman keringanan (spec 11.14): tab Keringanan murid, daftar Keringanan, Izinkan Wali Menunggak, Rekap, dan beranda.
 */
class KeringananHalamanTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataPpdbUji;
    use DataTagihanUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-03-10 09:00:00');
        Notification::fake();
    }

    /**
     * Isian jendela Ajukan Keringanan untuk SPP.
     *
     * @return array<string, mixed>
     */
    private function isian(): array
    {
        return ['sasaran' => 'spp', 'persen' => 50, 'kategori' => 'yatim', 'keterangan' => 'Ayah wafat.', 'berlaku_mulai' => '2027-03', 'berlaku_sampai' => ''];
    }

    public function test_bendahara_mengajukan_dari_tab_murid_lalu_kepala_ra_menyetujui_dari_daftar(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Citra']);
        $bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create();

        $this->actingAs($bendahara);
        Livewire::test(KeringananRelationManager::class, ['ownerRecord' => $murid, 'pageClass' => LihatMurid::class])
            ->assertActionHidden(TestAction::make('ringankanTunggakan')->table())
            ->callAction(TestAction::make('ajukanKeringanan')->table(), $this->isian())
            ->assertHasNoFormErrors();

        $kegiatan = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nominal' => 100_000, 'jatuh_tempo' => '2027-02-28']);
        Livewire::test(KeringananRelationManager::class, ['ownerRecord' => $murid, 'pageClass' => LihatMurid::class])
            ->assertActionVisible(TestAction::make('ringankanTunggakan')->table())
            ->callAction(TestAction::make('ringankanTunggakan')->table(), ['sisa' => 60_000, 'alasan' => 'Kesepakatan.', 'pembagian' => [$kegiatan->id => 40_000]])
            ->assertHasNoFormErrors();
        $this->assertSame(60_000, $kegiatan->fresh()->nominal);

        $keringanan = KeringananMurid::query()->sole();
        $this->assertSame(StatusKeringanan::Diajukan, $keringanan->status);

        Livewire::test(ManageKeringananMurid::class)
            ->assertCanSeeTableRecords([$keringanan])
            ->assertActionHidden(TestAction::make('setujui')->table($keringanan));

        $this->actingAs($kepala);
        $this->assertSame('1', KeringananMuridResource::getNavigationBadge());
        $butir = collect(app(BerandaKepalaRa::class)->bagian($kepala)?->butir)->firstWhere('label', 'Keringanan menunggu persetujuan');
        $this->assertSame(1, $butir?->jumlah);

        Livewire::test(ManageKeringananMurid::class)
            ->assertCanSeeTableRecords([$keringanan])
            ->callAction(TestAction::make('setujui')->table($keringanan))
            ->assertHasNoErrors();

        $this->assertSame(StatusKeringanan::Berlaku, $keringanan->fresh()->status);
    }

    public function test_tab_keringanan_tersembunyi_bagi_guru(): void
    {
        $murid = $this->buatMurid();

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create());
        $this->assertFalse(KeringananRelationManager::canViewForRecord($murid, LihatMurid::class));

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());
        $this->assertTrue(KeringananRelationManager::canViewForRecord($murid, LihatMurid::class));
    }

    public function test_izinkan_wali_menunggak_dari_halaman_pendaftaran(): void
    {
        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $periode = $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Bu Siti']);
        $anak = $this->buatMurid();
        $wali->anak()->attach($anak->id);
        $this->buatTagihanUji($anak, KodeJenisTagihan::BiayaKegiatan, ['jatuh_tempo' => '2027-02-28']);

        // Task 12.16: Bendahara ikut boleh, sedangkan Guru tidak dapat membuka halaman PPDB.
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());
        Livewire::test(ManagePendaftaran::class)->assertActionVisible('izinkanWaliMenunggak');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());
        Livewire::test(ManagePendaftaran::class)
            ->assertActionVisible('izinkanWaliMenunggak')
            ->callAction('izinkanWaliMenunggak', ['akun_id' => $wali->id, 'alasan' => 'Disetujui Kepala RA.'])
            ->assertHasNoFormErrors();

        $this->assertTrue(PengecualianTunggakanPpdb::query()->where('akun_id', $wali->id)->where('periode_ppdb_id', $periode->id)->exists());
    }

    public function test_rekap_keringanan_tampil_bagi_pemegang_laporan_keuangan(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());

        Livewire::test(RekapKeringanan::class)
            ->assertOk()
            ->assertSee('Rekap Keringanan 2027')
            ->assertSee('Anak pegawai')
            ->assertSee('Keringanan tagihan');
    }
}
