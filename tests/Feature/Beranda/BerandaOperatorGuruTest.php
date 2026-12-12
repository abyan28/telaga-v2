<?php

namespace Tests\Feature\Beranda;

use App\Actions\Absensi\AjukanIzin;
use App\Actions\Absensi\SimpanAbsensiKelas;
use App\Actions\Absensi\SimpanHariLibur;
use App\Actions\Beranda\SusunBeranda;
use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Ppdb\KirimPendaftaran;
use App\Actions\Ppdb\SimpanFormulirPendaftaran;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\CaraSetoran;
use App\Enums\Keuangan\StatusSetoran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Sistem\Akun;
use App\Support\Absensi\RekapAbsensi;
use App\Support\Beranda\BagianBeranda;
use App\Support\Beranda\BerandaGuru;
use App\Support\Beranda\BerandaOperator;
use App\Support\Beranda\ButirBeranda;
use App\Support\Beranda\PenyediaBeranda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Beranda Operator dan Guru (ui 7, Task 6.6): pekerjaan yang menunggu, tautan, dan batas data. Waktu uji: Rabu 18/08/2027,
 * hari efektif di dalam semester Ganjil 2027/2028.
 */
class BerandaOperatorGuruTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private Kelas $kelas;

    private Kelas $kelasLain;

    private Akun $waliKelas;

    private Akun $operator;

    private Murid $aisyah;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-18 09:00:00');
        Storage::fake('local');
        Notification::fake();
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $this->kelas = $this->buatKelas($tahun, 'A1');
        $this->kelasLain = $this->buatKelas($tahun, 'B1');
        $this->waliKelas = $this->buatGuru('Bu Wali Kelas');
        $this->buatPenugasan($this->kelas, $this->waliKelas, JenisPenugasan::WaliKelas, '2027-07-12');
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $this->tempatkan($this->aisyah, $this->kelas, '2027-07-12');
        $bima = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $this->tempatkan($bima, $this->kelasLain, '2027-07-12');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Bagian beranda satu penyedia untuk akun yang sedang masuk (halaman Filament membaca izin dari akun itu).
     *
     * @param  class-string<PenyediaBeranda>  $penyedia
     */
    private function bagian(string $penyedia, Akun $akun): ?BagianBeranda
    {
        $this->actingAs($akun);

        return app($penyedia)->bagian($akun);
    }

    /**
     * Butir beranda satu penyedia menurut labelnya.
     *
     * @return array<string, ButirBeranda>
     */
    private function butir(BagianBeranda $bagian): array
    {
        return collect($bagian->butir)->keyBy(fn ($butir) => $butir->label)->all();
    }

    private function simpanAbsensi(Kelas $kelas, string $tanggal = '2027-08-18'): void
    {
        $murid = Murid::query()->whereHas('penempatan', fn ($p) => $p->where('kelas_id', $kelas->id))->first();
        app(SimpanAbsensiKelas::class)->handle($this->operator, $kelas->id, $tanggal, [['murid_id' => $murid->id, 'status' => 'hadir']]);
    }

    private function ajukan(Murid $murid, string $mulai = '2027-08-19'): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach($murid->id);
        app(AjukanIzin::class)->handle($wali, ['murid_id' => $murid->id, 'jenis' => 'sakit', 'tanggal_mulai' => $mulai, 'tanggal_selesai' => $mulai, 'keterangan' => 'demam']);
    }

    public function test_beranda_operator_menampilkan_butirnya_dan_bukan_sapaan(): void
    {
        $this->actingAs($this->operator);

        $this->get('/staf')->assertOk()
            ->assertSee('Pendaftaran PPDB menunggu pemeriksaan')
            ->assertSee('Kelas belum diisi absensinya hari ini')
            ->assertSee('Pengajuan izin murid menunggu')
            ->assertDontSee('Selamat datang di');

        $this->assertSame(['Operator'], array_map(fn ($b) => $b->judul, app(SusunBeranda::class)->handle($this->operator)));
    }

    public function test_operator_melihat_kelas_belum_diisi_hari_ini_dan_berkurang_setelah_disimpan(): void
    {
        $butir = $this->butir($this->bagian(BerandaOperator::class, $this->operator))['Kelas belum diisi absensinya hari ini'];

        $this->assertSame(2, $butir->jumlah);
        $this->assertStringContainsString('A1', (string) $butir->keterangan);
        $this->assertStringContainsString('B1', (string) $butir->keterangan);

        $this->simpanAbsensi($this->kelas);
        $butir = $this->butir($this->bagian(BerandaOperator::class, $this->operator))['Kelas belum diisi absensinya hari ini'];

        $this->assertSame(1, $butir->jumlah);
        $this->assertStringNotContainsString('A1', (string) $butir->keterangan);
    }

    public function test_hari_libur_dan_akhir_pekan_tidak_dihitung_belum_diisi(): void
    {
        Carbon::setTestNow('2027-08-21 09:00:00');
        $butir = $this->butir($this->bagian(BerandaOperator::class, $this->operator))['Kelas belum diisi absensinya hari ini'];
        $this->assertSame(0, $butir->jumlah);
        $this->assertSame('Hari ini bukan hari sekolah.', $butir->keterangan);

        Carbon::setTestNow('2027-08-18 09:00:00');
        app(SimpanHariLibur::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['tanggal_mulai' => '2027-08-18', 'tanggal_selesai' => '2027-08-18', 'keterangan' => 'Libur uji']);
        $this->assertSame(0, $this->butir($this->bagian(BerandaOperator::class, $this->operator))['Kelas belum diisi absensinya hari ini']->jumlah);
    }

    public function test_kelas_tanpa_murid_aktif_dan_tahun_selesai_tidak_dihitung(): void
    {
        $this->kelasLain->tahunAjaran->update(['status' => StatusTahunAjaran::Selesai]);
        $this->aisyah->update(['status' => StatusMurid::Lulus]);

        $this->assertSame([], app(RekapAbsensi::class)->kelasBelumDiisiPada(today()));
    }

    public function test_operator_melihat_semua_pengajuan_menunggu_dengan_tautan_tab(): void
    {
        $this->ajukan($this->aisyah);
        $this->ajukan(Murid::query()->where('nama_lengkap', 'Bima')->first(), '2027-08-20');

        $butir = $this->butir($this->bagian(BerandaOperator::class, $this->operator))['Pengajuan izin murid menunggu'];

        $this->assertSame(2, $butir->jumlah);
        $this->assertStringContainsString('tab=menunggu', (string) $butir->url);
        $this->actingAs($this->operator)->get((string) $butir->url)->assertOk();
    }

    public function test_operator_menghitung_pendaftaran_yang_siap_diperiksa(): void
    {
        $this->buatWilayahUji();
        $periode = $this->buatPeriode($this->buatTahun(2028), StatusPeriodePpdb::Dibuka);
        $tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'tanggal_saldo_awal' => '2027-01-01']);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['akun_kas_tunai_bawaan_id' => $tunai->id]);

        // Periode 2028 menerima anak kelahiran 1 Juni 2022 sampai 30 Juni 2024 (Task 12.13).
        $kirim = function (string $nik, bool $lunas): void {
            $wali = Akun::factory()->create();
            $pendaftaran = app(SimpanFormulirPendaftaran::class)->handle($wali, $this->isianFormulirLengkap(['nik' => $nik, 'tanggal_lahir' => '2023-05-12']));
            $this->unggahSemuaDokumen($pendaftaran);
            $pendaftaran = app(KirimPendaftaran::class)->handle($wali, $pendaftaran->refresh())->refresh();

            if ($lunas) {
                app(CatatPembayaran::class)->handle(Akun::factory()->berperan(PeranBawaan::Bendahara)->create(), [
                    'tagihan' => [$pendaftaran->tagihanBiayaPendaftaran()?->id], 'jumlah' => 100_000, 'metode' => 'tunai', 'tanggal_bayar' => '2027-08-18',
                ]);
            }
        };
        $kirim('3215010101220001', true);
        $kirim('3215010101220002', false);

        $butir = $this->butir($this->bagian(BerandaOperator::class, $this->operator))['Pendaftaran PPDB menunggu pemeriksaan'];

        $this->assertSame(1, $butir->jumlah);
        $this->assertStringContainsString('tab=perlu_diperiksa', (string) $butir->url);
    }

    public function test_butir_operator_tanpa_izin_halamannya_disembunyikan(): void
    {
        $label = 'Pendaftaran PPDB menunggu pemeriksaan';
        $this->assertArrayHasKey($label, $this->butir($this->bagian(BerandaOperator::class, $this->operator) ?? new BagianBeranda('Operator', [])));

        Gate::before(fn (Akun $akun, string $izin) => in_array($izin, ['ppdb.lihat', 'ppdb.terima'], true) ? false : null);

        $bagian = $this->bagian(BerandaOperator::class, $this->operator);

        $this->assertNotNull($bagian);
        $this->assertArrayNotHasKey($label, $this->butir($bagian));
        $this->assertArrayHasKey('Pengajuan izin murid menunggu', $this->butir($bagian));
    }

    public function test_guru_melihat_absensi_kelasnya_saja_dengan_tautan_ke_kelas_itu(): void
    {
        $butir = $this->butir($this->bagian(BerandaGuru::class, $this->waliKelas))['Absensi kelas hari ini'];

        $this->assertSame(1, $butir->jumlah);
        $this->assertStringContainsString('A1', (string) $butir->keterangan);
        $this->assertStringNotContainsString('B1', (string) $butir->keterangan);
        $this->assertStringContainsString('kelas='.$this->kelas->id, (string) $butir->url);

        $this->simpanAbsensi($this->kelas);
        $butir = $this->butir($this->bagian(BerandaGuru::class, $this->waliKelas))['Absensi kelas hari ini'];

        $this->assertSame(0, $butir->jumlah);
        $this->assertSame('Absensi semua kelas Anda sudah diisi.', $butir->keterangan);
    }

    public function test_guru_pendamping_dan_guru_tanpa_kelas(): void
    {
        $pendamping = $this->buatGuru('Bu Pendamping');
        $this->buatPenugasan($this->kelasLain, $pendamping, JenisPenugasan::GuruPendamping, '2027-07-12');
        $tanpaKelas = $this->buatGuru('Bu Tanpa Kelas');

        $butirPendamping = $this->butir($this->bagian(BerandaGuru::class, $pendamping) ?? new BagianBeranda('Guru', []));
        $this->assertStringContainsString('B1', (string) ($butirPendamping['Absensi kelas hari ini']->keterangan ?? ''));

        $bagian = $this->bagian(BerandaGuru::class, $tanpaKelas);
        $this->assertArrayNotHasKey('Absensi kelas hari ini', $bagian === null ? [] : $this->butir($bagian));
    }

    public function test_pengajuan_izin_di_beranda_guru_hanya_kelas_yang_diwalikan(): void
    {
        $this->ajukan($this->aisyah);
        $this->ajukan(Murid::query()->where('nama_lengkap', 'Bima')->first(), '2027-08-20');

        $butir = $this->butir($this->bagian(BerandaGuru::class, $this->waliKelas))['Pengajuan izin dari wali'];

        $this->assertSame(1, $butir->jumlah);
    }

    public function test_pengajuan_izin_tidak_tampil_untuk_guru_pendamping(): void
    {
        $pendamping = $this->buatGuru('Bu Pendamping');
        $this->buatPenugasan($this->kelas, $pendamping, JenisPenugasan::GuruPendamping, '2027-07-12');
        $this->ajukan($this->aisyah);

        $butir = $this->butir($this->bagian(BerandaGuru::class, $pendamping) ?? new BagianBeranda('Guru', []));

        $this->assertSame(0, $butir['Pengajuan izin dari wali']->jumlah ?? 0);
    }

    public function test_setoran_tabungan_belum_diposting_hanya_kelas_sendiri(): void
    {
        foreach ([$this->kelas, $this->kelasLain] as $kelas) {
            SetoranTabungan::query()->create([
                'cara' => CaraSetoran::LewatWaliKelas, 'kelas_id' => $kelas->id, 'tanggal' => '2027-08-17',
                'status' => StatusSetoran::Dicatat, 'dicatat_oleh_id' => $kelas->is($this->kelas) ? $this->waliKelas->id : $this->operator->id,
            ]);
        }

        $butir = $this->butir($this->bagian(BerandaGuru::class, $this->waliKelas))['Setoran tabungan kelas belum diterima'];

        $this->assertSame(1, $butir->jumlah);
    }

    public function test_halaman_beranda_guru_tampil_di_panel(): void
    {
        $this->actingAs($this->waliKelas)->get('/staf')->assertOk()->assertSee('Absensi kelas hari ini')->assertDontSee('Selamat datang di');
    }
}
