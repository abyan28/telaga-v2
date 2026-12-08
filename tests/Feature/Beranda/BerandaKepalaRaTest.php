<?php

namespace Tests\Feature\Beranda;

use App\Actions\Absensi\AjukanKetidakhadiran;
use App\Actions\Beranda\SusunBeranda;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Sistem\Akun;
use App\Support\Beranda\BerandaKepalaRa;
use App\Support\Beranda\ButirBeranda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPegawaiUji;
use Tests\Support\DataRaporUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Beranda Kepala RA (ui 7, Task 8.6). Waktu uji: Senin 26/07/2027, hari kerja.
 */
class BerandaKepalaRaTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataPegawaiUji;
    use DataRaporUji;
    use DataTagihanUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->siapkanRapor();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Butir beranda Kepala RA menurut labelnya.
     *
     * @return array<string, ButirBeranda>
     */
    private function butir(): array
    {
        $this->actingAs($this->kepala);

        return collect(app(BerandaKepalaRa::class)->bagian($this->kepala)?->butir)->keyBy(fn (ButirBeranda $b) => $b->label)->all();
    }

    public function test_beranda_kepala_ra_menampilkan_semua_butirnya(): void
    {
        $this->actingAs($this->kepala)->get('/staf')->assertOk()
            ->assertSee('Rapor menunggu persetujuan')
            ->assertSee('Rapor hafalan menunggu persetujuan')
            ->assertSee('Pengajuan ketidakhadiran pegawai menunggu')
            ->assertSee('Pegawai hadir hari ini')
            ->assertSee('Total tunggakan');

        $this->assertSame(['Kepala RA'], array_map(fn ($b) => $b->judul, app(SusunBeranda::class)->handle($this->kepala)));
    }

    public function test_rapor_yang_diajukan_dihitung_dan_tautannya_membawa_semester(): void
    {
        $this->assertSame(0, $this->butir()['Rapor menunggu persetujuan']->jumlah);

        $this->ajukan($this->lengkapi($this->aisyah));
        $butir = $this->butir()['Rapor menunggu persetujuan'];

        $this->assertSame(1, $butir->jumlah);
        $this->assertStringContainsString("semester={$this->ganjil->id}", (string) $butir->url);
        $this->assertSame(0, $this->butir()['Rapor hafalan menunggu persetujuan']->jumlah);
        $this->get((string) $butir->url)->assertOk();
    }

    public function test_pengajuan_pegawai_dan_kehadiran_hari_ini_dihitung(): void
    {
        $hadir = $this->buatPegawai('Bu Hadir');
        $izin = $this->buatPegawai('Bu Izin');
        $this->buatPegawai('Bu Belum');
        AbsensiPegawai::query()->create(['akun_id' => $hadir->id, 'tanggal' => '2027-07-26', 'jam_masuk' => '07:00:00']);
        app(AjukanKetidakhadiran::class)->handle($izin, [
            'jenis_ketidakhadiran_id' => JenisKetidakhadiran::query()->where('nama', 'Izin')->firstOrFail()->id,
            'tanggal_mulai' => '2027-07-27', 'tanggal_selesai' => '2027-07-27', 'keterangan' => 'keperluan keluarga',
        ]);

        $butir = $this->butir();

        $this->assertSame(1, $butir['Pengajuan ketidakhadiran pegawai menunggu']->jumlah);
        $this->assertStringContainsString('tab=menunggu', (string) $butir['Pengajuan ketidakhadiran pegawai menunggu']->url);
        $this->assertSame(1, $butir['Pegawai hadir hari ini']->jumlah);
        $this->assertSame('Dari 3 pegawai: 0 tidak hadir dengan keterangan, 2 belum absen.', $butir['Pegawai hadir hari ini']->keterangan);
    }

    public function test_hari_libur_tidak_menghitung_kehadiran_pegawai(): void
    {
        Carbon::setTestNow('2027-08-01 09:00:00');

        $butir = $this->butir()['Pegawai hadir hari ini'];

        $this->assertNull($butir->jumlah);
        $this->assertSame('Hari ini bukan hari kerja.', $butir->keterangan);
    }

    public function test_total_tunggakan_hanya_yang_lewat_jatuh_tempo(): void
    {
        $this->buatTagihanUji($this->aisyah, ubah: ['nominal' => 150_000, 'jatuh_tempo' => '2027-07-01']);
        $this->buatTagihanUji($this->bima, ubah: ['nominal' => 90_000, 'jatuh_tempo' => '2027-08-31']);

        $butir = $this->butir()['Total tunggakan'];

        $this->assertSame('Rp150.000', $butir->nilai);
        $this->assertSame('1 tagihan dari 1 anak sudah lewat jatuh tempo.', $butir->keterangan);
    }

    public function test_peran_lain_tidak_mendapat_bagian_kepala_ra(): void
    {
        foreach ([PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::Bendahara, PeranBawaan::Guru] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();
            $this->actingAs($akun);

            $this->assertNotContains('Kepala RA', array_map(fn ($b) => $b->judul, app(SusunBeranda::class)->handle($akun)), $peran->nama());
        }
    }
}
