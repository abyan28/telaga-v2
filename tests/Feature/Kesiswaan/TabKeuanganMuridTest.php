<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Keuangan\SetoranLangsung;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Filament\Resources\Kesiswaan\Murid\RelationManagers\PembayaranRelationManager;
use App\Filament\Resources\Kesiswaan\Murid\RelationManagers\TagihanRelationManager;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Sistem\Akun;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Tab Keuangan di profil murid (Task 14.20): ringkasan, tabel Tagihan dan Pembayaran, mutasi tabungan, dan batas izin per bagian.
 */
class TabKeuanganMuridTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private Akun $bendahara;

    private Akun $waliKelas;

    private Akun $pendamping;

    private Murid $aisyah;

    private Murid $bima;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-20 09:00:00');

        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'saldo_awal' => 100_000]);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), [
            'akun_kas_tunai_bawaan_id' => $tunai->id,
            'akun_kas_tabungan_bawaan_id' => $tunai->id,
        ]);

        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $kelas = $this->buatKelas($tahun, 'A1');
        $this->waliKelas = $this->buatGuru('Bu Wali');
        $this->pendamping = $this->buatGuru('Bu Pendamping');
        $this->buatPenugasan($kelas, $this->waliKelas, JenisPenugasan::WaliKelas, '2026-07-12');
        $this->buatPenugasan($kelas, $this->pendamping, JenisPenugasan::GuruPendamping, '2026-07-12');

        $this->aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $this->bima = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $this->tempatkan($this->aisyah, $kelas, '2026-07-12');
        $this->tempatkan($this->bima, $kelas, '2026-07-12');
    }

    /**
     * Dua tagihan Aisyah (satu lewat jatuh tempo, satu sebagian) dan setoran tabungan Rp7.000.
     */
    private function isiKeuangan(): void
    {
        $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Outbound', 'nominal' => 100_000, 'jatuh_tempo' => '2027-05-10']);
        $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Buku Cerita', 'nominal' => 50_000, 'terbayar' => 20_000, 'jatuh_tempo' => '2027-06-30']);
        app(SetoranLangsung::class)->handle($this->bendahara, ['murid_id' => $this->aisyah->id, 'tanggal' => today()->toDateString(), 'nominal' => 7_000]);
    }

    public function test_bendahara_melihat_ringkasan_tagihan_dan_saldo_di_tab_keuangan(): void
    {
        $this->isiKeuangan();
        $this->actingAs($this->bendahara);

        $this->get("/staf/murid/{$this->aisyah->id}")->assertOk()
            ->assertSee('Keuangan')
            ->assertSee('Ringkasan Keuangan')
            ->assertSee('Belum Dibayar')
            ->assertSee('Rp130.000')
            ->assertSee('Lewat Jatuh Tempo')
            ->assertSee('Rp100.000')
            ->assertSee('Saldo Tabungan')
            ->assertSee('Rp7.000')
            ->assertSee('Mutasi Tabungan (20 Terakhir)');
    }

    public function test_tabel_tagihan_menampilkan_sisa_dan_hanya_tagihan_murid_itu(): void
    {
        $this->isiKeuangan();
        $punyaBima = $this->buatTagihanUji($this->bima, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Tagihan Bima']);
        $this->actingAs($this->bendahara);

        $tagihan = $this->aisyah->tagihan()->get();

        Livewire::test(TagihanRelationManager::class, ['ownerRecord' => $this->aisyah, 'pageClass' => LihatMurid::class])
            ->assertCanSeeTableRecords($tagihan)
            ->assertCanNotSeeTableRecords([$punyaBima])
            ->assertSee('Outbound')
            ->assertSee('Rp30.000');
    }

    public function test_tabel_pembayaran_menampilkan_jumlah_untuk_murid_itu_saja_pada_pembayaran_bersama_saudara(): void
    {
        $milikAisyah = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Outbound', 'nominal' => 100_000]);
        $milikBima = $this->buatTagihanUji($this->bima, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Outbound Bima', 'nominal' => 50_000]);
        $pembayaran = $this->bayarUji($milikAisyah, 150_000, [$milikAisyah->id => 100_000, $milikBima->id => 50_000]);
        $this->actingAs($this->bendahara);

        $uji = Livewire::test(PembayaranRelationManager::class, ['ownerRecord' => $this->aisyah, 'pageClass' => LihatMurid::class]);
        $bagian = $this->aisyah->bagianPembayaran()->get();

        $this->assertCount(1, $bagian);
        $uji->assertCanSeeTableRecords($bagian)
            ->assertSee('Rp100.000')
            ->assertSee('Outbound')
            ->assertSee((string) $pembayaran->nomor_kuitansi)
            ->assertDontSee('Rp150.000')
            ->assertDontSee('Outbound Bima');
    }

    public function test_guru_pendamping_tidak_melihat_tab_keuangan_dan_tabelnya_tertolak(): void
    {
        $this->isiKeuangan();
        $this->actingAs($this->pendamping);

        $this->get("/staf/murid/{$this->aisyah->id}")->assertOk()
            ->assertDontSee('Ringkasan Keuangan')
            ->assertDontSee('Mutasi Tabungan (20 Terakhir)');

        $this->assertFalse(TagihanRelationManager::canViewForRecord($this->aisyah, LihatMurid::class));
        $this->assertFalse(PembayaranRelationManager::canViewForRecord($this->aisyah, LihatMurid::class));
    }

    public function test_wali_kelas_hanya_melihat_saldo_tabungan_murid_kelasnya(): void
    {
        $this->isiKeuangan();
        $this->actingAs($this->waliKelas);

        $this->get("/staf/murid/{$this->aisyah->id}")->assertOk()
            ->assertSee('Ringkasan Keuangan')
            ->assertSee('Saldo Tabungan')
            ->assertSee('Rp7.000')
            ->assertDontSee('Belum Dibayar')
            ->assertDontSee('Lewat Jatuh Tempo')
            ->assertDontSee('Mutasi Tabungan (20 Terakhir)');
    }

    public function test_mutasi_tabungan_dibatasi_dua_puluh_baris_terbaru(): void
    {
        for ($i = 1; $i <= 22; $i++) {
            app(SetoranLangsung::class)->handle($this->bendahara, ['murid_id' => $this->aisyah->id, 'tanggal' => today()->toDateString(), 'nominal' => 1_000 + $i]);
        }

        $this->actingAs($this->bendahara);
        $html = (string) $this->get("/staf/murid/{$this->aisyah->id}")->assertOk()->getContent();

        // Setoran ke-22 (Rp1.022) tampil, setoran ke-1 dan ke-2 (Rp1.001 dan Rp1.002) tidak.
        $this->assertStringContainsString('Rp1.022', $html);
        $this->assertStringNotContainsString('Rp1.001', $html);
        $this->assertStringNotContainsString('Rp1.002', $html);
    }

    public function test_halaman_tab_keuangan_tidak_memicu_lazy_loading_dan_kueri_ringkasan_sedikit(): void
    {
        $this->isiKeuangan();
        $this->actingAs($this->bendahara);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get("/staf/murid/{$this->aisyah->id}")->assertOk();
        $kueri = collect(DB::getQueryLog())->pluck('query');

        // Ringkasan tagihan dihitung dalam satu kueri agregat, tidak satu kueri per tagihan.
        $this->assertSame(1, $kueri->filter(fn (string $sql): bool => str_contains($sql, 'COALESCE(SUM(nominal - terbayar)'))->count());
    }
}
