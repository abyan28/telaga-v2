<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\BatalkanTransaksiKas;
use App\Actions\Keuangan\BukaBulan;
use App\Actions\Keuangan\CatatKas;
use App\Actions\Keuangan\SetoranLangsung;
use App\Actions\Keuangan\SimpanAkunKas;
use App\Actions\Keuangan\TutupBulan;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Keuangan\CaraSetoran;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusSetoran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Keuangan\TutupBuku\Pages\ManageTutupBuku;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Keuangan\TutupBuku;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Keuangan\TutupBukuBulanan;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Tutup buku bulanan (alur 7, spec 3.6): urutan, pemeriksaan, penguncian kas dan tabungan, buka kembali, izin, dan
 * halaman Tutup Buku.
 */
class TutupBukuTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private Akun $bendahara;

    private Akun $admin;

    private AkunKas $tunai;

    private KategoriKas $infak;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-04-10 09:00:00');
        Notification::fake();

        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create(['nama' => 'Bu Bendahara']);
        $this->admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'saldo_awal' => 100_000, 'tanggal_saldo_awal' => '2027-01-01']);
        $this->infak = KategoriKas::query()->create(['nama' => 'Infak', 'arah' => ArahKategori::Masuk]);
        app(SimpanPengaturan::class)->handle($this->admin, [
            'akun_kas_tunai_bawaan_id' => $this->tunai->id,
            'akun_kas_tabungan_bawaan_id' => $this->tunai->id,
        ]);
    }

    private function tutup(string $bulan, ?Akun $pelaku = null): TutupBuku
    {
        return app(TutupBulan::class)->handle($pelaku ?? $this->bendahara, Carbon::parse($bulan));
    }

    private function catatMasuk(string $tanggal): TransaksiKas
    {
        return app(CatatKas::class)->handle($this->bendahara, [
            'jenis' => 'masuk',
            'tanggal' => $tanggal,
            'akun_kas_id' => $this->tunai->id,
            'kategori_kas_id' => $this->infak->id,
            'nominal' => 25_000,
        ]);
    }

    private function assertDitolak(callable $kerja, string $isian, ?string $pesan = null): void
    {
        try {
            $kerja();
            $this->fail("Seharusnya ditolak pada isian {$isian}.");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($isian, $e->errors());

            if ($pesan !== null) {
                $this->assertStringContainsString($pesan, $e->errors()[$isian][0]);
            }
        }
    }

    public function test_bulan_ditutup_berurutan_mulai_bulan_tanggal_mulai(): void
    {
        $buku = app(TutupBukuBulanan::class);
        $this->assertSame('2027-01-01', $buku->bulanDapatDitutup()?->toDateString());

        $this->assertDitolak(fn () => $this->tutup('2027-02-01'), 'bulan', 'Tutup dulu bulan Januari 2027');
        $this->assertDitolak(fn () => $this->tutup('2026-12-01'), 'bulan', 'sudah ditutup atau sebelum tanggal mulai pembukuan');

        $januari = $this->tutup('2027-01-15');
        $this->assertSame('2027-01-01', $januari->bulan->toDateString());
        $this->assertSame($this->bendahara->id, $januari->ditutup_oleh_id);
        $this->assertDitolak(fn () => $this->tutup('2027-01-01'), 'bulan', 'sudah ditutup');

        $this->tutup('2027-02-01');
        $this->tutup('2027-03-01');
        $this->assertSame(3, TutupBuku::query()->count());
    }

    public function test_bulan_berjalan_belum_dapat_ditutup(): void
    {
        $this->tutup('2027-01-01');
        $this->tutup('2027-02-01');
        $this->tutup('2027-03-01');

        $this->assertNull(app(TutupBukuBulanan::class)->bulanDapatDitutup());
        $this->assertDitolak(fn () => $this->tutup('2027-04-01'), 'bulan', 'belum berakhir');

        Carbon::setTestNow('2027-05-01 00:10:00');
        $this->assertSame('2027-04-01', $this->tutup('2027-04-01')->bulan->toDateString());
    }

    public function test_tanpa_akun_kas_belum_ada_bulan_yang_dapat_ditutup(): void
    {
        AkunKas::query()->update(['tanggal_saldo_awal' => '2027-01-01']);
        app(SimpanPengaturan::class)->handle($this->admin, ['akun_kas_tunai_bawaan_id' => null, 'akun_kas_tabungan_bawaan_id' => null]);
        KategoriKas::query()->delete();
        AkunKas::query()->delete();

        $this->assertNull(app(TutupBukuBulanan::class)->bulanBerikutnya());
        $this->assertDitolak(fn () => $this->tutup('2027-01-01'), 'bulan', 'Belum ada akun kas');
    }

    public function test_peringatan_bukti_menunggu_dan_setoran_belum_diposting_tidak_memblokir(): void
    {
        $buku = app(TutupBukuBulanan::class);
        $this->assertCount(0, $buku->peringatan(Carbon::parse('2027-01-01')));

        $murid = $this->buatMurid();
        $this->bayarUji($this->buatTagihanUji($murid), 50_000, null, ['status' => StatusPembayaran::MenungguVerifikasi, 'tanggal_bayar' => '2027-01-20']);
        $this->bayarUji($this->buatTagihanUji($murid, ubah: ['nama' => 'Pentas']), 50_000, null, ['status' => StatusPembayaran::MenungguVerifikasi, 'tanggal_bayar' => '2027-02-03']);
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif), 'A1');
        SetoranTabungan::query()->create(['cara' => CaraSetoran::LewatWaliKelas, 'kelas_id' => $kelas->id, 'tanggal' => '2027-01-28', 'status' => StatusSetoran::Dicatat, 'dicatat_oleh_id' => $this->bendahara->id]);
        SetoranTabungan::query()->create(['cara' => CaraSetoran::LewatWaliKelas, 'kelas_id' => $kelas->id, 'tanggal' => '2027-01-21', 'status' => StatusSetoran::Dibatalkan, 'dicatat_oleh_id' => $this->bendahara->id]);

        $peringatan = $buku->peringatan(Carbon::parse('2027-01-01'));
        $this->assertCount(2, $peringatan);
        $this->assertStringStartsWith('1 bukti transfer', $peringatan[0]);
        $this->assertStringStartsWith('1 setoran tabungan', $peringatan[1]);

        $this->tutup('2027-01-01');
        $log = LogAktivitas::query()->where('aksi', 'kas.tutup_buku')->sole();
        $this->assertSame($peringatan, $log->data_tambahan['peringatan']);
        $this->assertSame(['bulan' => '01/2027'], $log->nilai_baru);
    }

    public function test_bulan_ditutup_mengunci_kas_tabungan_dan_saldo_awal_akun(): void
    {
        $januari = $this->catatMasuk('2027-01-10');
        $this->tutup('2027-01-01');

        $this->assertDitolak(fn () => $this->catatMasuk('2027-01-31'), 'tanggal', 'sudah ditutup');
        $this->assertSame('2027-02-01', $this->catatMasuk('2027-02-01')->tanggal->toDateString());

        $murid = $this->buatMurid();
        $this->assertDitolak(fn () => app(SetoranLangsung::class)->handle($this->bendahara, ['murid_id' => $murid->id, 'tanggal' => '2027-01-20', 'nominal' => 10_000, 'akun_kas_id' => $this->tunai->id]), 'tanggal');

        $this->assertDitolak(fn () => app(SimpanAkunKas::class)->handle($this->bendahara, [
            'nama' => 'Kas Kecil', 'jenis' => 'tunai', 'saldo_awal' => 0, 'tanggal_saldo_awal' => '2027-01-15',
        ]), 'tanggal_saldo_awal', 'sudah ditutup');
        $this->assertSame('2027-02-01', app(SimpanAkunKas::class)->handle($this->bendahara, [
            'nama' => 'Kas Kecil', 'jenis' => 'tunai', 'saldo_awal' => 0, 'tanggal_saldo_awal' => '2027-02-01',
        ])->tanggal_saldo_awal->toDateString());

        // Pembatalan catatan bulan yang ditutup tetap boleh, dengan tanggal hari pembatalan.
        $pembalik = app(BatalkanTransaksiKas::class)->handle($this->bendahara, $januari, 'Salah catat');
        $this->assertSame('2027-04-10', $pembalik->tanggal->toDateString());
    }

    public function test_admin_membuka_kembali_hanya_bulan_terakhir_dan_tercatat_di_log(): void
    {
        $januari = $this->tutup('2027-01-01');
        $februari = $this->tutup('2027-02-01');

        $this->assertDitolak(fn () => app(BukaBulan::class)->handle($this->admin, $januari), 'bulan', 'Buka dulu bulan Februari 2027');

        app(BukaBulan::class)->handle($this->admin, $februari);
        $this->assertFalse(TutupBuku::query()->whereKey($februari->id)->exists());
        $this->assertSame('2027-02-01', app(TutupBukuBulanan::class)->bulanDapatDitutup()?->toDateString());
        $this->assertSame('2027-02-20', $this->catatMasuk('2027-02-20')->tanggal->toDateString());

        $log = LogAktivitas::query()->where('aksi', 'kas.buka_bulan')->sole();
        $this->assertSame('02/2027', $log->nilai_lama['bulan']);
        $this->assertSame('Bu Bendahara', $log->nilai_lama['ditutup_oleh']);
        $this->assertDitolak(fn () => app(BukaBulan::class)->handle($this->admin, $februari), 'bulan', 'sudah dibuka kembali');
    }

    public function test_izin_tutup_dan_buka_bulan(): void
    {
        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Operator, PeranBawaan::Guru] as $peran) {
            try {
                $this->tutup('2027-01-01', Akun::factory()->berperan($peran)->create());
                $this->fail("{$peran->value} seharusnya tidak dapat menutup buku.");
            } catch (AuthorizationException) {
                $this->assertSame(0, TutupBuku::query()->count());
            }
        }

        $this->tutup('2027-01-01', $this->admin);
        $baris = TutupBuku::query()->sole();

        $this->expectException(AuthorizationException::class);
        app(BukaBulan::class)->handle($this->bendahara, $baris);
    }

    public function test_halaman_tutup_buku_menutup_dan_membuka_kembali(): void
    {
        $this->actingAs($this->bendahara);

        Livewire::test(ManageTutupBuku::class)
            ->assertActionVisible('tutupBuku')
            ->assertActionEnabled('tutupBuku')
            ->assertActionHasLabel('tutupBuku', 'Tutup Buku Januari 2027')
            ->callAction('tutupBuku')
            ->assertNotified('Buku bulan Januari 2027 ditutup.');

        $januari = TutupBuku::query()->sole();

        Livewire::test(ManageTutupBuku::class)
            ->assertCanSeeTableRecords([$januari])
            ->assertSee('Januari 2027')
            ->assertSee('Bu Bendahara')
            ->assertActionHasLabel('tutupBuku', 'Tutup Buku Februari 2027')
            ->assertActionHidden(TestAction::make('bukaKembali')->table($januari));

        $this->actingAs($this->admin);
        Livewire::test(ManageTutupBuku::class)
            ->assertActionVisible(TestAction::make('bukaKembali')->table($januari))
            ->callAction(TestAction::make('bukaKembali')->table($januari))
            ->assertNotified('Buku bulan Januari 2027 dibuka kembali.');

        $this->assertSame(0, TutupBuku::query()->count());
    }

    /**
     * Temuan gerbang 3.11: setelah menutup satu bulan, tombol di halaman yang sama masih berlabel bulan lama dan
     * klik berikutnya mencoba menutup bulan itu lagi.
     */
    public function test_tombol_tutup_buku_langsung_beralih_ke_bulan_berikutnya_tanpa_muat_ulang(): void
    {
        $this->actingAs($this->bendahara);

        Livewire::test(ManageTutupBuku::class)
            ->callAction('tutupBuku')
            ->assertNotified('Buku bulan Januari 2027 ditutup.')
            ->assertActionHasLabel('tutupBuku', 'Tutup Buku Februari 2027')
            ->callAction('tutupBuku')
            ->assertNotified('Buku bulan Februari 2027 ditutup.');

        $this->assertSame(2, TutupBuku::query()->count());
    }

    public function test_halaman_tanpa_bulan_yang_dapat_ditutup_dan_kepala_ra_hanya_melihat(): void
    {
        Carbon::setTestNow('2027-01-20 09:00:00');
        $this->actingAs($this->bendahara);
        Livewire::test(ManageTutupBuku::class)->assertActionDisabled('tutupBuku');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());
        Livewire::test(ManageTutupBuku::class)->assertOk()->assertActionHidden('tutupBuku');
    }
}
