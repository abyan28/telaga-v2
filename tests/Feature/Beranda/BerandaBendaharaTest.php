<?php

namespace Tests\Feature\Beranda;

use App\Actions\Beranda\SusunBeranda;
use App\Actions\Keuangan\BuatSppBulanan;
use App\Actions\Keuangan\TutupBulan;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\CaraSetoran;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusSetoran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Sistem\Akun;
use App\Support\Beranda\BagianBeranda;
use App\Support\Beranda\BerandaBendahara;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Beranda Bendahara (ui 7, Task 3.10): bukti menunggu verifikasi, setoran belum diposting, dan keadaan tutup buku.
 */
class BerandaBendaharaTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private Akun $bendahara;

    private ?int $kelasId = null;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-04-10 09:00:00');
        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create(['nama' => 'Bu Bendahara']);
        AkunKas::factory()->create(['nama' => 'Kas Tunai', 'tanggal_saldo_awal' => '2027-01-01']);
    }

    /**
     * Bagian beranda Bendahara untuk akun bendahara uji.
     */
    private function bagian(): BagianBeranda
    {
        $bagian = app(BerandaBendahara::class)->bagian($this->bendahara);
        $this->assertNotNull($bagian);

        return $bagian;
    }

    /**
     * Membuat setoran kelas berstatus tertentu.
     */
    private function buatSetoran(StatusSetoran $status, string $tanggal = '2027-04-01'): SetoranTabungan
    {
        $this->kelasId ??= $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif))->id;

        return SetoranTabungan::query()->create([
            'cara' => CaraSetoran::LewatWaliKelas,
            'kelas_id' => $this->kelasId,
            'tanggal' => $tanggal,
            'status' => $status,
            'dicatat_oleh_id' => $this->bendahara->id,
        ]);
    }

    public function test_beranda_menampilkan_tiga_butir_bendahara(): void
    {
        $this->actingAs($this->bendahara);

        $this->get('/staf')->assertOk()
            ->assertSee('Bukti transfer menunggu verifikasi')
            ->assertSee('Setoran tabungan belum diterima')
            ->assertSee('Tutup buku bulanan')
            ->assertSee('SPP April 2027')
            ->assertDontSee('Selamat datang di');

        $bagian = app(SusunBeranda::class)->handle($this->bendahara);
        $this->assertSame(['Bendahara'], array_map(fn ($b) => $b->judul, $bagian));
    }

    public function test_bukti_menunggu_dihitung_dan_membuka_panel_periksa_yang_terlama(): void
    {
        $murid = $this->buatMurid();
        $this->bayarUji($this->buatTagihanUji($murid), 50_000);
        // Temuan gerbang 3.11 (T2): urutan menurut waktu unggah, bukan tanggal transfer yang diisi wali.
        $lama = $this->bayarUji($this->buatTagihanUji($murid, ubah: ['nama' => 'Buku']), 50_000, null, ['status' => StatusPembayaran::MenungguVerifikasi, 'tanggal_bayar' => '2027-04-08', 'created_at' => '2027-04-08 07:34:00']);
        $baru = $this->bayarUji($this->buatTagihanUji($murid, ubah: ['nama' => 'Pentas']), 50_000, null, ['status' => StatusPembayaran::MenungguVerifikasi, 'tanggal_bayar' => '2027-04-02', 'created_at' => '2027-04-08 07:40:00']);

        $butir = $this->bagian()->butir[0];

        $this->assertSame(2, $butir->jumlah);
        $this->assertStringEndsWith("/{$lama->id}/verifikasi", (string) $butir->url);
        $this->assertStringNotContainsString("/{$baru->id}/verifikasi", (string) $butir->url);
        $this->actingAs($this->bendahara)->get((string) $butir->url)->assertOk();
    }

    public function test_tanpa_bukti_menunggu_tautan_ke_daftar_tersaring(): void
    {
        $butir = $this->bagian()->butir[0];

        $this->assertSame(0, $butir->jumlah);
        $this->assertStringContainsString('tab=menunggu_verifikasi', (string) $butir->url);
    }

    public function test_setoran_yang_masih_dicatat_saja_yang_dihitung(): void
    {
        $this->buatSetoran(StatusSetoran::Dicatat);
        $this->buatSetoran(StatusSetoran::Dicatat);
        $this->buatSetoran(StatusSetoran::Diposting);
        $this->buatSetoran(StatusSetoran::Dibatalkan);

        $butir = $this->bagian()->butir[1];

        $this->assertSame(2, $butir->jumlah);
        $this->assertStringContainsString('tab=dicatat', (string) $butir->url);
    }

    public function test_keadaan_tutup_buku_mengikuti_bulan_yang_menunggu(): void
    {
        $this->assertSame('Buku Januari 2027 belum ditutup.', $this->bagian()->butir[2]->keterangan);

        foreach (['2027-01-01', '2027-02-01', '2027-03-01'] as $bulan) {
            app(TutupBulan::class)->handle($this->bendahara, Carbon::parse($bulan));
        }

        $this->assertSame('Buku Maret 2027 sudah ditutup.', $this->bagian()->butir[2]->keterangan);
        $this->assertNull($this->bagian()->butir[2]->jumlah);
    }

    public function test_belum_ada_bulan_yang_dapat_ditutup(): void
    {
        Carbon::setTestNow('2027-01-20 09:00:00');

        $this->assertSame('Belum ada bulan yang dapat ditutup.', $this->bagian()->butir[2]->keterangan);
    }

    public function test_butir_yang_izinnya_tidak_dipegang_disembunyikan(): void
    {
        Gate::before(fn (Akun $akun, string $izin) => $izin === 'tabungan.posting' ? false : null);

        $this->assertSame(
            ['Bukti transfer menunggu verifikasi', 'Tutup buku bulanan', 'SPP April 2027'],
            array_map(fn ($butir) => $butir->label, $this->bagian()->butir),
        );

        Gate::before(fn (Akun $akun, string $izin) => $izin === 'tagihan.kelola' ? false : null);

        $this->assertNotContains('SPP April 2027', array_map(fn ($butir) => $butir->label, $this->bagian()->butir));

        Gate::before(fn (Akun $akun, string $izin) => in_array($izin, ['pembayaran.verifikasi', 'kas.tutup_buku', 'tagihan.kelola'], true) ? false : null);

        $this->assertNull(app(BerandaBendahara::class)->bagian($this->bendahara));
    }

    /**
     * Butir SPP bulan berjalan (Task 14.10, catatan 175): setelah tanggal buat SPP di Pengaturan, bulan ini yang diperiksa.
     */
    public function test_butir_spp_belum_ditagih_menyebut_murid_dan_membuka_jendela_buat_spp(): void
    {
        $this->buatMurid(['nama_lengkap' => 'Zahra Nur']);
        $this->buatMurid(['nama_lengkap' => 'Aisyah Putri']);
        $this->buatMurid(['nama_lengkap' => 'Muhammad Fathan']);
        $this->buatMurid(['nama_lengkap' => 'Bima Sakti']);

        $butir = collect($this->bagian()->butir)->firstWhere('label', 'SPP April 2027 belum ditagih');

        $this->assertNotNull($butir);
        $this->assertTrue($butir->peringatan);
        $this->assertSame('4 murid', $butir->nilai);
        $this->assertSame('Aisyah Putri, Bima Sakti, Muhammad Fathan dan 1 lainnya.', $butir->keterangan);
        $this->assertStringContainsString('action=buatSpp', (string) $butir->url);
        $this->assertStringContainsString(urlencode('actionArguments[bulan]').'=2027-04', (string) $butir->url);
    }

    public function test_butir_spp_lengkap_bila_semua_sudah_ditagih_dan_memeriksa_bulan_lalu_sebelum_tanggal_buat(): void
    {
        $this->buatMurid(['nama_lengkap' => 'Aisyah Putri']);
        app(BuatSppBulanan::class)->handle(null, '2027-04');

        $butir = collect($this->bagian()->butir)->firstWhere('label', 'SPP April 2027');

        $this->assertNotNull($butir);
        $this->assertSame('Lengkap', $butir->nilai);
        $this->assertFalse($butir->peringatan);
        $this->assertNull($butir->url);

        // Tanggal buat SPP 15: tanggal 10 April belum tiba, jadi yang diperiksa bulan lalu (Maret), yang belum ditagih.
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['tanggal_buat_spp' => 15]);
        $this->assertSame('SPP Maret 2027 belum ditagih', collect($this->bagian()->butir)->last()->label);

        Carbon::setTestNow('2027-04-16 09:00:00');
        $this->assertSame('SPP April 2027', collect($this->bagian()->butir)->last()->label);
    }

    public function test_peran_lain_tidak_mendapat_bagian_bendahara(): void
    {
        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Operator, PeranBawaan::Guru] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            $this->assertNotContains('Bendahara', array_map(fn ($b) => $b->judul, app(SusunBeranda::class)->handle($akun)));
        }

        $this->assertContains(BerandaBendahara::class, SusunBeranda::PENYEDIA);
    }
}
