<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\BatalkanPenarikan;
use App\Actions\Keuangan\SetoranLangsung;
use App\Actions\Keuangan\TarikTabungan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Keuangan\LaporanTabungan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Tabungan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\LaporanTabungan as Laporan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Laporan tabungan (spec 5.2): rekap mutasi dalam periode sama dengan hitungan manual, saldo akhir sama dengan saldo
 * rekening murid, dan saldo per kelas dijumlah menurut kelas pada akhir periode.
 */
class LaporanTabunganTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private Akun $bendahara;

    private AkunKas $tunai;

    private Murid $aisyah;

    private Murid $bima;

    private Murid $citra;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-03-20 09:00:00');

        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $this->tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'saldo_awal' => 100_000]);

        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $a1 = $this->buatKelas($tahun, 'A1');
        $a2 = $this->buatKelas($tahun, 'A2');
        $this->aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $this->bima = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $this->citra = $this->buatMurid(['nama_lengkap' => 'Citra']);
        $this->tempatkan($this->aisyah, $a1, '2026-07-12');
        $this->tempatkan($this->bima, $a1, '2026-07-12');
        $this->tempatkan($this->citra, $a2, '2026-07-12');
    }

    private function setor(Murid $murid, string $tanggal, int $nominal): void
    {
        app(SetoranLangsung::class)->handle($this->bendahara, ['murid_id' => $murid->id, 'tanggal' => $tanggal, 'nominal' => $nominal, 'akun_kas_id' => $this->tunai->id]);
    }

    /**
     * Februari: Aisyah 50.000 dan Bima 30.000. Maret: Aisyah 20.000, Citra 40.000, lalu Aisyah menarik 15.000 pada 10 Maret.
     */
    private function isiTabungan(): void
    {
        $this->setor($this->aisyah, '2027-02-10', 50_000);
        $this->setor($this->bima, '2027-02-12', 30_000);
        $this->setor($this->aisyah, '2027-03-02', 20_000);
        $this->setor($this->citra, '2027-03-03', 40_000);
        app(TarikTabungan::class)->handle($this->bendahara, [
            'murid_id' => $this->aisyah->id, 'tanggal' => '2027-03-10', 'akun_kas_id' => $this->tunai->id, 'nominal' => 15_000, 'penerima' => 'Ibu Aisyah', 'keterangan' => 'Uji',
        ]);
    }

    public function test_rekap_periode_sama_dengan_hitungan_manual(): void
    {
        $this->isiTabungan();

        $laporan = (new Laporan)->handle(Carbon::parse('2027-03-01'), Carbon::parse('2027-03-20'));

        $this->assertSame(80_000, $laporan['saldoAwal']);
        $this->assertSame(
            ['Saldo awal murid yang dicatat di periode' => 0, 'Setoran' => 60_000, 'Bayar tagihan' => 0, 'Penarikan tunai' => -15_000],
            collect($laporan['perJenis'])->pluck('jumlah', 'jenis')->all(),
        );
        $this->assertSame(125_000, $laporan['saldoAkhir']);
        $this->assertSame((int) Tabungan::query()->sum('saldo'), $laporan['saldoAkhir']);
    }

    public function test_saldo_per_kelas_dijumlah_menurut_kelas_pada_akhir_periode(): void
    {
        $this->isiTabungan();

        $laporan = (new Laporan)->handle(Carbon::parse('2027-03-01'), Carbon::parse('2027-03-20'));
        $perKelas = collect($laporan['perKelas'])->keyBy('kelas');

        $this->assertSame(['anak' => 2, 'saldo' => 85_000], ['anak' => $perKelas['A1']['anak'], 'saldo' => $perKelas['A1']['saldo']]);
        $this->assertSame(['anak' => 1, 'saldo' => 40_000], ['anak' => $perKelas['A2']['anak'], 'saldo' => $perKelas['A2']['saldo']]);
        $this->assertSame($laporan['saldoAkhir'], $perKelas->sum('saldo'));
    }

    public function test_saldo_per_kelas_pada_tanggal_lampau_memakai_mutasi_sampai_tanggal_itu(): void
    {
        $this->isiTabungan();

        $laporan = (new Laporan)->handle(Carbon::parse('2027-02-01'), Carbon::parse('2027-02-28'));
        $perKelas = collect($laporan['perKelas'])->keyBy('kelas');

        $this->assertSame(80_000, $laporan['saldoAkhir']);
        $this->assertSame(80_000, $perKelas['A1']['saldo']);
        $this->assertFalse($perKelas->has('A2'));
    }

    public function test_pembatalan_penarikan_menjadi_koreksi_bertanda_kebalikan(): void
    {
        $this->isiTabungan();
        $penarikan = $this->aisyah->tabungan->mutasi()->where('jenis', 'penarikan')->firstOrFail();

        app(BatalkanPenarikan::class)->handle($this->bendahara, $penarikan, 'Batal ambil');

        $laporan = (new Laporan)->handle(Carbon::parse('2027-03-01'), Carbon::parse('2027-03-20'));

        // Penarikan dan pembaliknya di bulan yang sama saling menghapus.
        $this->assertSame(0, collect($laporan['perJenis'])->firstWhere('jenis', 'Penarikan tunai')['jumlah']);
        $this->assertSame(140_000, $laporan['saldoAkhir']);
    }

    public function test_murid_tanpa_kelas_masuk_baris_tersendiri(): void
    {
        $this->setor($this->buatMurid(['nama_lengkap' => 'Dewi']), '2027-03-04', 25_000);

        $perKelas = collect((new Laporan)->handle(Carbon::parse('2027-03-01'), Carbon::parse('2027-03-20'))['perKelas']);

        $this->assertSame(['kelas' => Laporan::TANPA_KELAS, 'anak' => 1, 'saldo' => 25_000], $perKelas->first());
    }

    public function test_halaman_menampilkan_rekap_dan_mengikuti_periode(): void
    {
        $this->isiTabungan();
        $this->actingAs($this->bendahara);

        Livewire::test(LaporanTabungan::class)
            ->assertSuccessful()
            ->assertSee('Rp125.000')
            ->assertSee('Saldo per Kelas')
            ->assertSet('data.periode', 'bulan')
            ->set('data.nilai', '2027-02')
            ->assertSee('Rekap Februari 2027')
            ->assertSee('Rp80.000')
            ->set('data.periode', 'tahun')
            ->assertSet('data.nilai', '2027')
            ->assertSee('Rekap Tahun 2027');
    }

    public function test_halaman_dengan_periode_tidak_sah_kembali_ke_bulan_ini(): void
    {
        $this->actingAs($this->bendahara);

        Livewire::test(LaporanTabungan::class)
            ->set('data.periode', 'semester')
            ->set('data.nilai', '99999')
            ->assertSuccessful()
            ->assertSee('Rekap Maret 2027')
            ->set('data.periode', 'bukan-periode')
            ->assertSuccessful();
    }
}
