<?php

namespace Tests\Feature\Grafik;

use App\Actions\Absensi\SimpanAbsensiKelas;
use App\Actions\Keuangan\SetoranLangsung;
use App\Actions\Keuangan\TarikTabungan;
use App\Enums\Absensi\StatusAbsensi;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Absensi\AbsensiWali;
use App\Livewire\Keuangan\TabunganWali;
use App\Livewire\Keuangan\TagihanWali;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\AkunKas;
use App\Models\Sistem\Akun;
use App\Support\Grafik\Grafik;
use App\Support\Portal\AnakWali;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Grafik portal wali (spec 7A.4): kehadiran, tabungan, dan tagihan hanya dari anak yang tertaut ke akun.
 * Waktu uji: 15/09/2027, tahun ajaran 2027/2028 (mulai 12/07/2027).
 */
class GrafikWaliTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private TahunAjaran $tahun;

    private Kelas $kelas;

    private Murid $anak;

    private Murid $anakLain;

    private Akun $wali;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-09-15 09:00:00');
        $this->tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $this->kelas = $this->buatKelas($this->tahun, 'A1');
        $this->anak = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $this->anakLain = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $this->tempatkan($this->anak, $this->kelas, '2027-07-12');
        $this->tempatkan($this->anakLain, $this->kelas, '2027-07-12');
        $this->wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->wali->anak()->attach($this->anak->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Nilai grafik di halaman sebagai pasangan nama seri dan daftar nilai.
     *
     * @param  Testable<Component>  $halaman
     * @return array<string, list<int|float|null>>
     */
    private function nilai(Testable $halaman, string $kunci): array
    {
        $grafik = $halaman->viewData($kunci);
        $this->assertInstanceOf(Grafik::class, $grafik);

        return collect($grafik->seri)->mapWithKeys(fn ($s): array => [$s->nama => $s->nilai])->all();
    }

    public function test_kehadiran_anak_sendiri_per_bulan(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $simpan = fn (string $tanggal, StatusAbsensi $aisyah) => app(SimpanAbsensiKelas::class)->handle($operator, $this->kelas->id, $tanggal, [
            ['murid_id' => $this->anak->id, 'status' => $aisyah->value],
            ['murid_id' => $this->anakLain->id, 'status' => StatusAbsensi::Alpa->value],
        ]);
        $simpan('2027-08-02', StatusAbsensi::Hadir);
        $simpan('2027-08-03', StatusAbsensi::Sakit);

        $halaman = Livewire::actingAs($this->wali)->test(AbsensiWali::class)->assertSee('Kehadiran per Bulan');

        $this->assertSame([null, 50.0, null], $this->nilai($halaman, 'grafikKehadiran')['Hadir']);
    }

    public function test_saldo_tabungan_akhir_bulan(): void
    {
        $bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $kas = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'tanggal_saldo_awal' => '2027-07-01']);
        $setor = fn (Murid $murid, string $tanggal, int $nominal) => app(SetoranLangsung::class)->handle($bendahara, [
            'murid_id' => $murid->id, 'tanggal' => $tanggal, 'nominal' => $nominal, 'akun_kas_id' => $kas->id,
        ]);
        $setor($this->anak, '2027-08-05', 40_000);
        $setor($this->anak, '2027-09-03', 25_000);
        $setor($this->anakLain, '2027-09-04', 900_000);
        app(TarikTabungan::class)->handle($bendahara, ['murid_id' => $this->anak->id, 'tanggal' => '2027-09-10', 'akun_kas_id' => $kas->id, 'nominal' => 5_000, 'penerima' => $this->wali->nama, 'keterangan' => 'Uji']);

        $halaman = Livewire::actingAs($this->wali)->test(TabunganWali::class)->assertSee('Saldo per Bulan');

        // Juli sebelum setoran pertama dikosongkan.
        $this->assertSame([null, 40_000, 60_000], $this->nilai($halaman, 'grafikTabungan')['Saldo']);
    }

    public function test_tagihan_terbayar_dan_belum_per_bulan(): void
    {
        $this->buatTagihanUji($this->anak, KodeJenisTagihan::Spp, ['bulan' => '2027-07-01', 'jatuh_tempo' => '2027-07-31', 'nominal' => 200_000, 'terbayar' => 200_000]);
        $this->buatTagihanUji($this->anak, KodeJenisTagihan::Spp, ['bulan' => '2027-08-01', 'jatuh_tempo' => '2027-08-31', 'nominal' => 200_000, 'terbayar' => 50_000]);
        // Belum jatuh tempo, di bulan yang belum tiba: tetap tampil.
        $this->buatTagihanUji($this->anak, ubah: ['jatuh_tempo' => '2027-11-30', 'nominal' => 80_000]);
        $this->buatTagihanUji($this->anak, ubah: ['jatuh_tempo' => '2027-08-31', 'nominal' => 999_000, 'status' => StatusTagihan::Dibatalkan]);
        $this->buatTagihanUji($this->anakLain, ubah: ['jatuh_tempo' => '2027-07-31', 'nominal' => 777_000]);

        $halaman = Livewire::actingAs($this->wali)->test(TagihanWali::class)->assertSee('Tagihan per Bulan');
        $nilai = $this->nilai($halaman, 'grafikTagihan');

        $this->assertSame([200_000, 50_000, 0, 0, 0], $nilai['Terbayar']);
        $this->assertSame([0, 150_000, 0, 0, 80_000], $nilai['Belum dibayar']);
    }

    public function test_anak_orang_lain_tidak_dapat_dipilih(): void
    {
        foreach ([AbsensiWali::class, TabunganWali::class, TagihanWali::class] as $halaman) {
            Livewire::actingAs($this->wali)->test($halaman)->call('pilihAnak', $this->anakLain->id);
            $this->assertSame($this->anak->id, app(AnakWali::class)->terpilih($this->wali)['id'] ?? null);
        }
    }

    public function test_pilihan_tahun_hanya_tahun_yang_sudah_dimulai_dan_nilai_palsu_diabaikan(): void
    {
        $lalu = $this->buatTahun(2026, StatusTahunAjaran::Selesai);
        $depan = $this->buatTahun(2028);
        $this->buatTagihanUji($this->anak, KodeJenisTagihan::Spp, ['bulan' => '2027-02-01', 'jatuh_tempo' => '2027-02-28', 'nominal' => 100_000]);

        $halaman = Livewire::actingAs($this->wali)->test(TagihanWali::class);

        $this->assertSame([$this->tahun->id, $lalu->id], array_keys($halaman->viewData('saringanTahun')->pilihan));
        $halaman->assertSee('Belum ada tagihan pada tahun ajaran ini.')
            ->set('tahunGrafik', (string) $lalu->id)
            ->assertDontSee('Belum ada tagihan pada tahun ajaran ini.')
            ->set('tahunGrafik', (string) $depan->id);

        $this->assertSame((string) $this->tahun->id, $halaman->viewData('saringanTahun')->nilai);
    }

    public function test_halaman_tanpa_data_tetap_terbuka(): void
    {
        $this->actingAs($this->wali);

        Livewire::test(TabunganWali::class)->assertOk()->assertDontSee('Saldo per Bulan');
        Livewire::test(TagihanWali::class)->assertOk()->assertDontSee('Tagihan per Bulan');
        Livewire::test(AbsensiWali::class)->assertOk()->assertSee('Belum ada absensi yang diisi pada tahun ajaran ini.');
    }
}
