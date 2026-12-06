<?php

namespace Tests\Feature\Keuangan;

use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Keuangan\RekapTunggakan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\RekapTunggakan as Rekap;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPpdbUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Rekap tunggakan (spec 5.1): angka ringkasan, rekap per kelas, dan daftar per murid sama dengan jumlah sisa tagihan
 * yang jatuh temponya sudah lewat dan belum lunas.
 */
class RekapTunggakanTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataPpdbUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private Kelas $a1;

    private Kelas $a2;

    private Murid $aisyah;

    private Murid $bima;

    private Murid $citra;

    private Murid $dewi;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-20 09:00:00');

        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->a1 = $this->buatKelas($tahun, 'A1');
        $this->a2 = $this->buatKelas($tahun, 'A2');

        $this->aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $this->bima = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $this->citra = $this->buatMurid(['nama_lengkap' => 'Citra']);
        $this->dewi = $this->buatMurid(['nama_lengkap' => 'Dewi', 'status' => StatusMurid::Pindah]);
        $this->tempatkan($this->aisyah, $this->a1, '2026-07-12');
        $this->tempatkan($this->bima, $this->a1, '2026-07-12');
        $this->tempatkan($this->citra, $this->a2, '2026-07-12');
        $this->tempatkan($this->dewi, $this->a2, '2026-07-12', '2027-02-28');
    }

    /**
     * Data uji: Aisyah dua tunggakan (satu dicicil), Bima satu tunggakan, Citra lunas dan satu belum jatuh tempo,
     * Dewi (sudah pindah) satu tunggakan, dan satu tagihan Dibatalkan.
     */
    private function isiTagihan(): void
    {
        $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::Spp, ['nama' => 'SPP April', 'nominal' => 160_000, 'jatuh_tempo' => '2027-04-30']);
        $sebagian = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::UangPangkal, ['nama' => 'Uang pangkal', 'nominal' => 500_000, 'jatuh_tempo' => '2027-03-31']);
        $this->bayarUji($sebagian, 200_000);
        $this->buatTagihanUji($this->bima, KodeJenisTagihan::Spp, ['nama' => 'SPP Mei', 'nominal' => 160_000, 'jatuh_tempo' => '2027-05-19']);
        $lunas = $this->buatTagihanUji($this->citra, KodeJenisTagihan::Spp, ['nama' => 'SPP April', 'nominal' => 160_000, 'jatuh_tempo' => '2027-04-30']);
        $this->bayarUji($lunas, 160_000);
        $this->buatTagihanUji($this->citra, KodeJenisTagihan::Spp, ['nama' => 'SPP Juni', 'nominal' => 160_000, 'jatuh_tempo' => '2027-06-30']);
        $this->buatTagihanUji($this->dewi, KodeJenisTagihan::Spp, ['nama' => 'SPP Januari', 'nominal' => 160_000, 'jatuh_tempo' => '2027-01-31']);
        $this->buatTagihanUji($this->bima, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Salah buat', 'nominal' => 70_000, 'jatuh_tempo' => '2027-03-01', 'status' => StatusTagihan::Dibatalkan]);
    }

    public function test_ringkasan_sama_dengan_hitungan_manual(): void
    {
        $this->isiTagihan();

        $ringkasan = (new Rekap)->ringkasan();

        // Aisyah 160.000 + 300.000, Bima 160.000, Dewi 160.000. Citra lunas atau belum jatuh tempo, dan tagihan Dibatalkan tidak ikut.
        $this->assertSame(780_000, $ringkasan['total']);
        $this->assertSame(4, $ringkasan['tagihan']);
        $this->assertSame(3, $ringkasan['anak']);
        $this->assertSame(0, $ringkasan['pendaftar_total']);
    }

    public function test_tagihan_yang_jatuh_temponya_hari_ini_belum_menunggak(): void
    {
        $this->buatTagihanUji($this->bima, KodeJenisTagihan::Spp, ['nominal' => 160_000, 'jatuh_tempo' => '2027-05-20']);

        $this->assertSame(0, (new Rekap)->ringkasan()['total']);

        Carbon::setTestNow('2027-05-21 09:00:00');

        $this->assertSame(160_000, (new Rekap)->ringkasan()['total']);
    }

    public function test_rekap_per_kelas_sama_dengan_jumlah_sisa_tagihan_murid_di_kelas_itu(): void
    {
        $this->isiTagihan();

        $perKelas = (new Rekap)->perKelas()->keyBy('kelas');

        $this->assertSame('A1', $perKelas->keys()->first());
        $this->assertSame(['anak' => 2, 'tagihan' => 3, 'total' => 620_000], collect($perKelas['A1'])->only(['anak', 'tagihan', 'total'])->all());
        $this->assertFalse($perKelas->has('A2'));
        // Dewi sudah pindah, penempatannya sudah selesai, jadi masuk Tanpa kelas.
        $this->assertSame(['anak' => 1, 'tagihan' => 1, 'total' => 160_000], collect($perKelas[Rekap::TANPA_KELAS])->only(['anak', 'tagihan', 'total'])->all());
        $this->assertSame((new Rekap)->ringkasan()['total'], $perKelas->sum('total'));
    }

    public function test_tagihan_pendaftar_yang_belum_menjadi_murid_ikut_total_dan_rekap(): void
    {
        $this->isiTagihan();
        $periode = $this->buatPeriode($this->buatTahun(2027));
        $pendaftaran = $this->buatPendaftaran($periode);
        Tagihan::query()->create([
            'pendaftaran_id' => $pendaftaran->id,
            'jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::BiayaPendaftaran)->id,
            'nama' => 'Biaya pendaftaran',
            'nominal' => 100_000,
            'jatuh_tempo' => '2027-05-10',
        ]);

        $rekap = new Rekap;
        $ringkasan = $rekap->ringkasan();

        $this->assertSame(880_000, $ringkasan['total']);
        $this->assertSame(100_000, $ringkasan['pendaftar_total']);
        $this->assertSame(4, $ringkasan['anak']);
        $this->assertSame(['anak' => 1, 'tagihan' => 1, 'total' => 100_000], collect($rekap->perKelas()->firstWhere('kelas', Rekap::PENDAFTAR))->only(['anak', 'tagihan', 'total'])->all());
        $this->assertSame($ringkasan['total'], $rekap->perKelas()->sum('total'));
        $this->assertSame(780_000, $rekap->kueriMurid()->get()->sum(fn (Murid $m): int => (int) $m->getAttribute('total_tunggakan')));
    }

    public function test_hitungan_per_murid_sama_dengan_sisa_tagihan_murid_itu(): void
    {
        $this->isiTagihan();

        $murid = (new Rekap)->kueriMurid()->get()->keyBy('nama_lengkap');

        $this->assertSame(['Aisyah', 'Bima', 'Dewi'], $murid->keys()->sort()->values()->all());
        $this->assertSame(460_000, (int) $murid['Aisyah']->getAttribute('total_tunggakan'));
        $this->assertSame(2, (int) $murid['Aisyah']->getAttribute('jumlah_tunggakan'));
        $this->assertSame('2027-03-31', $murid['Aisyah']->getAttribute('tunggakan_tertua'));
        $this->assertSame(160_000, (int) $murid['Bima']->getAttribute('total_tunggakan'));
    }

    public function test_halaman_menampilkan_murid_bertunggakan_dan_dapat_disaring_per_kelas(): void
    {
        $this->isiTagihan();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());

        Livewire::test(RekapTunggakan::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$this->aisyah, $this->bima, $this->dewi])
            ->assertCanNotSeeTableRecords([$this->citra])
            ->assertSee('Rp780.000')
            ->filterTable('kelas', $this->a1->id)
            ->assertCanSeeTableRecords([$this->aisyah, $this->bima])
            ->assertCanNotSeeTableRecords([$this->dewi]);
    }

    public function test_aksi_rincian_menampilkan_tagihan_bertunggakan_murid(): void
    {
        $this->isiTagihan();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());

        Livewire::test(RekapTunggakan::class)
            ->mountAction(TestAction::make('rincian')->table($this->aisyah))
            ->assertActionMounted(TestAction::make('rincian')->table($this->aisyah));

        $tampilan = view('filament.keuangan.rincian-tunggakan', ['tagihan' => (new Rekap)->tagihanMurid($this->aisyah)])->render();

        $this->assertStringContainsString('Uang pangkal', $tampilan);
        $this->assertStringContainsString('SPP April', $tampilan);
        $this->assertStringContainsString('Rp300.000', $tampilan);
        $this->assertStringContainsString('Rp460.000', $tampilan);
    }

    public function test_halaman_tanpa_tunggakan_tampil_kosong_tanpa_galat(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());

        Livewire::test(RekapTunggakan::class)->assertSuccessful()->assertSee('Tidak ada tunggakan');
    }
}
