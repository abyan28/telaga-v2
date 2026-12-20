<?php

namespace Tests\Feature\Filament;

use App\Actions\Keuangan\CatatKas;
use App\Actions\Keuangan\TolakPembayaran;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Keuangan\Pembayaran\Pages\ManagePembayaran;
use App\Filament\Resources\Keuangan\Tagihan\Pages\ManageTagihan;
use App\Filament\Resources\Keuangan\TransaksiKas\Pages\ManageTransaksiKas;
use App\Filament\Resources\Ppdb\Pendaftaran\Pages\ManagePendaftaran;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\Tagihan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPpdbUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Urutan bawaan tabel bertab status (Task 14.7, keputusan kelompok 9): antrean paling lama di atas, status akhir menurut
 * waktu status itu tercapai (terbaru di atas), Semua menurut waktu dibuat, dan Catatan Kas menurut waktu dicatat.
 */
class UrutanBawaanTabelTest extends TestCase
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
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create());
    }

    /**
     * Mengatur kolom waktu sebuah baris langsung di database.
     *
     * @param  array<string, mixed>  $kolom
     */
    private function atur(string $tabel, int $id, array $kolom): void
    {
        DB::table($tabel)->where('id', $id)->update($kolom);
    }

    /**
     * Tabel Filament dari komponen Livewire yang diuji.
     *
     * @param  Testable<*>  $komponen
     */
    private function tabel(Testable $komponen): Table
    {
        $halaman = $komponen->instance();
        $this->assertInstanceOf(HasTable::class, $halaman);

        return $halaman->getTable();
    }

    public function test_tagihan_mengisi_lunas_pada_saat_lunas_dan_mengosongkannya_saat_tidak_lagi_lunas(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid(['nama_lengkap' => 'Aisyah']));
        $this->assertNull($tagihan->lunas_pada);

        $this->bayarUji($tagihan, 50_000);
        $tagihan->refresh();
        $this->assertSame(StatusTagihan::Lunas, $tagihan->status);
        $this->assertSame('2027-03-10 09:00:00', $tagihan->lunas_pada?->toDateTimeString());

        // Waktu lunas tidak bergeser saat tagihan dihitung ulang dalam keadaan yang sama.
        Carbon::setTestNow('2027-03-12 09:00:00');
        $tagihan->perbaruiStatus();
        $tagihan->save();
        $this->assertSame('2027-03-10 09:00:00', $tagihan->refresh()->lunas_pada?->toDateTimeString());

        $tagihan->terbayar = 20_000;
        $tagihan->perbaruiStatus();
        $tagihan->save();
        $this->assertSame(StatusTagihan::Sebagian, $tagihan->refresh()->status);
        $this->assertNull($tagihan->lunas_pada);
    }

    public function test_tolak_pembayaran_mengisi_ditolak_pada(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid(['nama_lengkap' => 'Aisyah']));
        $bukti = $this->bayarUji($tagihan, 50_000, null, ['status' => StatusPembayaran::MenungguVerifikasi]);

        app(TolakPembayaran::class)->handle(Akun::query()->first(), $bukti, 'Bukti tidak terbaca');

        $this->assertSame('2027-03-10 09:00:00', $bukti->refresh()->ditolak_pada?->toDateTimeString());
    }

    public function test_pembayaran_diurutkan_menurut_waktu_status_pada_tiap_tab(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $buat = fn (array $ubah) => $this->bayarUji($this->buatTagihanUji($murid, ubah: ['nama' => 'T'.uniqid()]), 10_000, null, $ubah);

        // Sah: urutan disahkan, bukan urutan dibuat.
        $sahA = $buat([]);
        $sahB = $buat([]);
        $sahC = $buat([]);
        $this->atur('pembayaran', $sahA->id, ['created_at' => '2027-03-01 08:00:00', 'sah_pada' => '2027-03-02 08:00:00']);
        $this->atur('pembayaran', $sahB->id, ['created_at' => '2027-03-02 08:00:00', 'sah_pada' => '2027-03-08 08:00:00']);
        $this->atur('pembayaran', $sahC->id, ['created_at' => '2027-03-03 08:00:00', 'sah_pada' => '2027-03-05 08:00:00']);

        // Menunggu verifikasi: yang paling lama menunggu di atas.
        $tungguA = $buat(['status' => StatusPembayaran::MenungguVerifikasi]);
        $tungguB = $buat(['status' => StatusPembayaran::MenungguVerifikasi]);
        $this->atur('pembayaran', $tungguA->id, ['created_at' => '2027-03-09 08:00:00']);
        $this->atur('pembayaran', $tungguB->id, ['created_at' => '2027-03-04 08:00:00']);

        // Ditolak: yang terakhir ditolak di atas.
        $tolakA = $buat(['status' => StatusPembayaran::Ditolak]);
        $tolakB = $buat(['status' => StatusPembayaran::Ditolak]);
        $this->atur('pembayaran', $tolakA->id, ['ditolak_pada' => '2027-03-03 08:00:00']);
        $this->atur('pembayaran', $tolakB->id, ['ditolak_pada' => '2027-03-06 08:00:00']);

        $tab = fn (string $kunci) => Livewire::test(ManagePembayaran::class)->set('activeTab', $kunci);

        $tab('sah')->assertCanSeeTableRecords([$sahB, $sahC, $sahA], inOrder: true);
        $tab('menunggu_verifikasi')->assertCanSeeTableRecords([$tungguB, $tungguA], inOrder: true);
        $tab('ditolak')->assertCanSeeTableRecords([$tolakB, $tolakA], inOrder: true);
        // Semua: yang dibuat terakhir di atas.
        $tab('semua')->assertCanSeeTableRecords([$tungguA->refresh(), $sahC->refresh(), $sahB->refresh()], inOrder: true);
    }

    public function test_pembayaran_menyediakan_kolom_waktu_tersembunyi_bawaan(): void
    {
        $komponen = Livewire::test(ManagePembayaran::class);

        foreach (['created_at', 'sah_pada', 'ditolak_pada', 'dibatalkan_pada'] as $kolom) {
            $komponen->assertTableColumnExists($kolom);
            $this->assertTrue($this->tabel($komponen)->getColumn($kolom)->isToggledHiddenByDefault(), "Kolom {$kolom} tersembunyi bawaan");
        }
    }

    public function test_tagihan_diurutkan_menurut_waktu_status_pada_tiap_tab(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $lunasA = $this->buatTagihanUji($murid, ubah: ['nama' => 'Lunas A', 'terbayar' => 50_000]);
        $lunasB = $this->buatTagihanUji($murid, ubah: ['nama' => 'Lunas B', 'terbayar' => 50_000]);
        $this->atur('tagihan', $lunasA->id, ['lunas_pada' => '2027-03-08 08:00:00', 'created_at' => '2027-03-01 08:00:00']);
        $this->atur('tagihan', $lunasB->id, ['lunas_pada' => '2027-03-03 08:00:00', 'created_at' => '2027-03-02 08:00:00']);

        $belumA = $this->buatTagihanUji($murid, ubah: ['nama' => 'Belum A']);
        $belumB = $this->buatTagihanUji($murid, ubah: ['nama' => 'Belum B']);
        $this->atur('tagihan', $belumA->id, ['created_at' => '2027-03-05 08:00:00']);
        $this->atur('tagihan', $belumB->id, ['created_at' => '2027-03-06 08:00:00']);

        $batalA = $this->buatTagihanUji($murid, ubah: ['nama' => 'Batal A', 'status' => StatusTagihan::Dibatalkan]);
        $batalB = $this->buatTagihanUji($murid, ubah: ['nama' => 'Batal B', 'status' => StatusTagihan::Dibatalkan]);
        $this->atur('tagihan', $batalA->id, ['dibatalkan_pada' => '2027-03-02 08:00:00']);
        $this->atur('tagihan', $batalB->id, ['dibatalkan_pada' => '2027-03-07 08:00:00']);

        $tab = fn (string $kunci) => Livewire::test(ManageTagihan::class)->set('activeTab', $kunci);

        $tab('lunas')->assertCanSeeTableRecords([$lunasA, $lunasB], inOrder: true);
        $tab('belum_dibayar')->assertCanSeeTableRecords([$belumB, $belumA], inOrder: true);
        $tab('dibatalkan')->assertCanSeeTableRecords([$batalB, $batalA], inOrder: true);
    }

    public function test_pendaftaran_antrean_paling_lama_di_atas_dan_status_akhir_menurut_riwayat(): void
    {
        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $periode = $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);

        $lama = $this->buatPendaftaran($periode, StatusPendaftaran::PerluPerbaikan, ubah: ['nama_lengkap' => 'Lama', 'dikirim_pada' => '2027-03-01 08:00:00']);
        $baru = $this->buatPendaftaran($periode, StatusPendaftaran::PerluPerbaikan, ubah: ['nama_lengkap' => 'Baru', 'dikirim_pada' => '2027-03-05 08:00:00']);

        $diterimaA = $this->buatPendaftaran($periode, StatusPendaftaran::Diterima, ubah: ['nama_lengkap' => 'Diterima A', 'dikirim_pada' => '2027-03-01 08:00:00']);
        $diterimaB = $this->buatPendaftaran($periode, StatusPendaftaran::Diterima, ubah: ['nama_lengkap' => 'Diterima B', 'dikirim_pada' => '2027-03-02 08:00:00']);
        $waktu = [$diterimaA->id => '2027-03-09 08:00:00', $diterimaB->id => '2027-03-04 08:00:00'];

        foreach ($waktu as $id => $saat) {
            DB::table('riwayat_pendaftaran')->insert(['pendaftaran_id' => $id, 'status_lama' => 'dikirim', 'status_baru' => 'diterima', 'created_at' => $saat]);
        }

        $tab = fn (string $kunci) => Livewire::test(ManagePendaftaran::class)
            ->set('tableFilters.periode_ppdb_id.value', $periode->id)
            ->set('activeTab', $kunci);

        $tab('perlu_perbaikan')->assertCanSeeTableRecords([$lama, $baru], inOrder: true);
        $tab('diterima')->assertCanSeeTableRecords([$diterimaA, $diterimaB], inOrder: true);
    }

    public function test_catatan_kas_diurutkan_menurut_waktu_dicatat_dan_punya_kolom_dicatat_tersembunyi(): void
    {
        $tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'saldo_awal' => 500_000]);
        $atk = KategoriKas::query()->create(['nama' => 'ATK', 'arah' => ArahKategori::Keluar]);
        $bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();

        // Dicatat belakangan tetapi bertanggal mundur: tetap di atas.
        $baru = app(CatatKas::class)->handle($bendahara, ['jenis' => 'keluar', 'tanggal' => '2027-03-02', 'akun_kas_id' => $tunai->id, 'kategori_kas_id' => $atk->id, 'nominal' => 10_000, 'keterangan' => 'Dicatat belakangan']);
        $lama = app(CatatKas::class)->handle($bendahara, ['jenis' => 'keluar', 'tanggal' => '2027-03-09', 'akun_kas_id' => $tunai->id, 'kategori_kas_id' => $atk->id, 'nominal' => 20_000, 'keterangan' => 'Dicatat lebih dulu']);
        $this->atur('transaksi_kas', $lama->id, ['created_at' => '2027-03-05 08:00:00']);
        $this->atur('transaksi_kas', $baru->id, ['created_at' => '2027-03-09 08:00:00']);

        $komponen = Livewire::test(ManageTransaksiKas::class)
            ->assertCanSeeTableRecords([TransaksiKas::find($baru->id), TransaksiKas::find($lama->id)], inOrder: true);

        $this->assertTrue($this->tabel($komponen)->getColumn('created_at')->isToggledHiddenByDefault());
    }
}
