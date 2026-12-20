<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\BatalkanTransaksiKas;
use App\Actions\Keuangan\CatatKas;
use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Keuangan\PindahDana;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Keuangan\JenisTransaksiKas;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Sistem\Pengaturan as HalamanPengaturan;
use App\Filament\Resources\Keuangan\AkunKas\AkunKasResource;
use App\Filament\Resources\Keuangan\AkunKas\Pages\ManageAkunKas;
use App\Filament\Resources\Keuangan\KategoriKas\Pages\ManageKategoriKas;
use App\Filament\Resources\Keuangan\TransaksiKas\Pages\ManageTransaksiKas;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\BukuKas;
use App\Support\Pengaturan;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPengaturanUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Halaman Catatan Kas, Akun Kas, Kategori, dan isian akun bawaan di Pengaturan (spec 3.5).
 */
class KasHalamanTest extends TestCase
{
    use DataMuridUji;
    use DataPengaturanUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private AkunKas $tunai;

    private AkunKas $bank;

    private KategoriKas $atk;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-03-10 09:00:00');
        Storage::fake('local');
        Notification::fake();

        $this->tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'saldo_awal' => 500_000]);
        $this->bank = AkunKas::factory()->bank()->create(['nama' => 'BSI Sekolah', 'saldo_awal' => 1_000_000]);
        $this->atk = KategoriKas::query()->create(['nama' => 'ATK', 'arah' => ArahKategori::Keluar]);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['akun_kas_tunai_bawaan_id' => $this->tunai->id]);
    }

    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    public function test_catatan_kas_menampilkan_baris_manual_dan_pembayaran(): void
    {
        $bendahara = $this->sebagai(PeranBawaan::Bendahara);
        $manual = app(CatatKas::class)->handle($bendahara, ['jenis' => 'keluar', 'tanggal' => '2027-03-09', 'akun_kas_id' => $this->tunai->id, 'kategori_kas_id' => $this->atk->id, 'nominal' => 85_000, 'keterangan' => 'Kertas HVS']);
        $tagihan = $this->buatTagihanUji($this->buatMurid());
        $pembayaran = app(CatatPembayaran::class)->handle($bendahara, ['tagihan' => [$tagihan->id], 'jumlah' => 50_000, 'metode' => 'tunai', 'tanggal_bayar' => '2027-03-10']);
        $otomatis = TransaksiKas::query()->where('pembayaran_id', $pembayaran->id)->sole();
        $this->sebagai(PeranBawaan::KepalaRa);

        Livewire::test(ManageTransaksiKas::class)
            ->assertCanSeeTableRecords([$manual, $otomatis])
            // Kolom Sumber tersembunyi bawaan (temuan gerbang 3.11, T4), dimunculkan lewat Atur Kolom.
            ->toggleAllTableColumns()
            ->assertSee('Kertas HVS')
            ->assertSee('Rp85.000')
            ->assertSee('09/03/2027')
            ->assertSee('Pembayaran KW-2027-00001')
            // Baris yang berlaku tidak diberi lencana status (keputusan 173).
            ->assertDontSee('Berlaku')
            ->assertActionHidden('catatMasuk')
            ->assertActionHidden('pindahDana')
            ->assertActionHidden(TestAction::make('batalkan')->table($manual))
            ->filterTable('jenis', JenisTransaksiKas::Masuk->value)
            ->assertCanSeeTableRecords([$otomatis])
            ->assertCanNotSeeTableRecords([$manual]);
    }

    public function test_catat_uang_keluar_pindah_dana_dan_batalkan_dari_halaman(): void
    {
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(ManageTransaksiKas::class)
            ->callAction('catatKeluar', ['tanggal' => '2027-03-09', 'akun_kas_id' => $this->tunai->id, 'kategori_kas_id' => $this->atk->id, 'nominal' => 85_000, 'keterangan' => 'Spidol'])
            ->assertHasNoFormErrors()
            ->assertNotified('Uang keluar dicatat.')
            ->callAction('pindahDana', ['tanggal' => '2027-03-10', 'akun_kas_id' => $this->tunai->id, 'akun_kas_tujuan_id' => $this->bank->id, 'nominal' => 100_000])
            ->assertHasNoFormErrors()
            ->assertNotified('Pindah dana dicatat.');

        $keluar = TransaksiKas::query()->where('jenis', JenisTransaksiKas::Keluar)->sole();
        $this->assertSame(315_000, app(BukuKas::class)->saldo($this->tunai));

        Livewire::test(ManageTransaksiKas::class)
            ->assertSee('Kas Tunai → BSI Sekolah')
            ->callAction(TestAction::make('batalkan')->table($keluar), ['alasan' => 'Salah nominal'])
            ->assertNotified('Catatan kas dibatalkan.')
            ->assertSee('Koreksi')
            ->assertSee('Dibatalkan');

        $this->assertSame(400_000, app(BukuKas::class)->saldo($this->tunai));
    }

    public function test_catatan_kas_membedakan_masuk_keluar_titipan_koreksi_dan_pindah_dana(): void
    {
        $bendahara = $this->sebagai(PeranBawaan::Bendahara);
        $keluar = app(CatatKas::class)->handle($bendahara, ['jenis' => 'keluar', 'tanggal' => '2027-03-09', 'akun_kas_id' => $this->tunai->id, 'kategori_kas_id' => $this->atk->id, 'nominal' => 85_000]);
        $batal = app(CatatKas::class)->handle($bendahara, ['jenis' => 'keluar', 'tanggal' => '2027-03-09', 'akun_kas_id' => $this->tunai->id, 'kategori_kas_id' => $this->atk->id, 'nominal' => 40_000]);
        app(BatalkanTransaksiKas::class)->handle($bendahara, $batal, 'Salah catat');
        $koreksi = TransaksiKas::query()->where('membatalkan_id', $batal->id)->sole();
        $pindah = app(PindahDana::class)->handle($bendahara, ['tanggal' => '2027-03-10', 'akun_kas_id' => $this->tunai->id, 'akun_kas_tujuan_id' => $this->bank->id, 'nominal' => 100_000]);
        $tagihan = $this->buatTagihanUji($this->buatMurid());
        $pembayaran = app(CatatPembayaran::class)->handle($bendahara, ['tagihan' => [$tagihan->id], 'jumlah' => 50_000, 'metode' => 'tunai', 'tanggal_bayar' => '2027-03-10']);
        $masuk = TransaksiKas::query()->where('pembayaran_id', $pembayaran->id)->sole();

        $halaman = Livewire::test(ManageTransaksiKas::class)
            // Uang masuk hijau bertanda +, uang keluar merah bertanda −.
            ->assertTableColumnStateSet('masuk', '+Rp50.000', $masuk)
            ->assertTableColumnStateSet('keluar', null, $masuk)
            ->assertTableColumnStateSet('keluar', '−Rp85.000', $keluar)
            // Lencana status hanya untuk Dibatalkan dan Koreksi, baris koreksi berwarna kuning bertanda −.
            ->assertTableColumnStateSet('status', null, $keluar)
            ->assertTableColumnStateSet('status', 'Dibatalkan', $batal->refresh())
            ->assertTableColumnStateSet('status', 'Koreksi', $koreksi)
            ->assertTableColumnStateSet('keluar', '−Rp40.000', $koreksi)
            // Pindah dana mengosongkan Masuk dan Keluar, jumlahnya ada di keterangan.
            ->assertTableColumnStateSet('masuk', null, $pindah)
            ->assertTableColumnStateSet('keluar', null, $pindah)
            ->assertTableColumnHasDescription('keterangan', 'Rp100.000 · tidak dihitung masuk atau keluar', $pindah);

        $this->assertSame('success', $this->warnaKolom($halaman, 'masuk', $masuk));
        $this->assertSame('danger', $this->warnaKolom($halaman, 'keluar', $keluar));
        $this->assertSame('warning', $this->warnaKolom($halaman, 'keluar', $koreksi));
        $this->assertSame('info', $this->warnaKolom($halaman, 'jenis', $pindah));
        $this->assertSame('success', $this->warnaKolom($halaman, 'jenis', $masuk));
        $this->assertSame('danger', $this->warnaKolom($halaman, 'jenis', $keluar));
    }

    /**
     * Warna kolom tabel untuk satu baris.
     *
     * @param  Testable<*>  $halaman
     */
    private function warnaKolom(Testable $halaman, string $kolom, Model $baris): mixed
    {
        $tabel = $halaman->instance();
        $this->assertInstanceOf(HasTable::class, $tabel);
        $kolomTabel = $tabel->getTable()->getColumn($kolom);
        $this->assertInstanceOf(TextColumn::class, $kolomTabel);
        $kolomTabel->record($baris);

        return $kolomTabel->getColor($kolomTabel->getState());
    }

    public function test_pilihan_kategori_catat_tidak_memuat_kategori_otomatis(): void
    {
        $this->sebagai(PeranBawaan::Bendahara);
        $spp = KategoriKas::untukJenis(JenisTagihan::berkode(KodeJenisTagihan::Spp));

        Livewire::test(ManageTransaksiKas::class)
            ->mountAction('catatMasuk')
            ->assertFormFieldExists('kategori_kas_id', fn ($field): bool => ! array_key_exists($spp->id, $field->getOptions()));
    }

    public function test_akun_kas_menampilkan_saldo_dan_dapat_ditambah(): void
    {
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(ManageAkunKas::class)
            ->assertCanSeeTableRecords([$this->tunai, $this->bank])
            ->assertSee('Rp1.000.000')
            ->callAction('create', ['nama' => 'Kas Kecil', 'jenis' => 'tunai', 'saldo_awal' => 0, 'tanggal_saldo_awal' => '2027-03-01'])
            ->assertHasNoFormErrors()
            ->assertNotified('Akun kas ditambahkan.')
            ->callAction('create', ['nama' => 'BRI', 'jenis' => 'bank', 'saldo_awal' => 0, 'tanggal_saldo_awal' => '2027-03-01'])
            ->assertHasFormErrors(['nama_bank' => 'required', 'nomor_rekening' => 'required', 'atas_nama' => 'required']);

        $kecil = AkunKas::query()->where('nama', 'Kas Kecil')->sole();

        Livewire::test(ManageAkunKas::class)
            ->callAction(TestAction::make('aturAktif')->table($kecil))
            ->assertNotified('Akun kas dinonaktifkan.')
            ->callAction(TestAction::make('aturAktif')->table($this->tunai))
            ->assertNotified('Tidak dapat diproses');

        $this->assertFalse($kecil->fresh()?->aktif);
        $this->assertTrue($this->tunai->fresh()?->aktif);
    }

    public function test_isian_tanggal_akun_kas_pertama_memilih_bulan_dan_akun_berikutnya_memilih_tanggal(): void
    {
        $this->sebagai(PeranBawaan::Bendahara);

        // Akun berikutnya: tanggal, bukan bulan; tanggal di masa depan ditolak.
        $this->assertFalse(AkunKasResource::akunPertama(null));
        Livewire::test(ManageAkunKas::class)
            ->callAction('create', ['nama' => 'Kas Kecil', 'jenis' => 'tunai', 'saldo_awal' => 0, 'tanggal_saldo_awal' => '2027-03-11'])
            ->assertHasActionErrors(['tanggal_saldo_awal']);
        $this->assertSame('2027-03-10', Livewire::test(ManageAkunKas::class)->mountAction('create')->get('mountedActions.0.data.tanggal_saldo_awal'));

        // Belum ada akun: pilihan bulan mulai pembukuan, tanggal 1 saja.
        TransaksiKas::query()->toBase()->delete();
        AkunKas::query()->toBase()->delete();
        $this->assertTrue(AkunKasResource::akunPertama(null));
        $pilihan = AkunKasResource::pilihanBulanMulai(null);
        $this->assertSame('Maret 2027', $pilihan['2027-03-01']);
        $this->assertArrayHasKey('2024-03-01', $pilihan);
        $this->assertArrayHasKey('2028-03-01', $pilihan);
        $this->assertArrayNotHasKey('2028-04-01', $pilihan);

        Livewire::test(ManageAkunKas::class)
            ->callAction('create', ['nama' => 'Kas Tunai Baru', 'jenis' => 'tunai', 'saldo_awal' => 0, 'tanggal_saldo_awal' => '2027-03-01'])
            ->assertHasNoActionErrors();
        $this->assertSame('2027-03-01', AkunKas::query()->where('nama', 'Kas Tunai Baru')->sole()->tanggal_saldo_awal->toDateString());
    }

    public function test_mengubah_nama_akun_paling_awal_dari_halaman_tidak_ditolak(): void
    {
        $this->sebagai(PeranBawaan::Bendahara);
        $this->tunai->update(['tanggal_saldo_awal' => '2027-01-01']);
        $this->bank->update(['tanggal_saldo_awal' => '2027-03-01']);

        // Akun paling awal memilih bulan, dan akun yang tanggalnya lebih lambat memilih tanggal.
        $this->assertTrue(AkunKasResource::akunPertama($this->tunai->refresh()));
        $this->assertFalse(AkunKasResource::akunPertama($this->bank->refresh()));
        $this->assertArrayNotHasKey('2027-04-01', AkunKasResource::pilihanBulanMulai($this->tunai));

        Livewire::test(ManageAkunKas::class)
            ->callAction(TestAction::make('edit')->table($this->tunai), ['nama' => 'Kas Tunai Utama'])
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame('Kas Tunai Utama', $this->tunai->fresh()?->nama);
        $this->assertSame('2027-01-01', $this->tunai->refresh()->tanggal_saldo_awal->toDateString());
    }

    public function test_kategori_otomatis_tampil_tanpa_aksi_dan_kategori_manual_dapat_dikelola(): void
    {
        $this->sebagai(PeranBawaan::Bendahara);
        $spp = KategoriKas::untukJenis(JenisTagihan::berkode(KodeJenisTagihan::Spp));

        Livewire::test(ManageKategoriKas::class)
            ->assertCanSeeTableRecords([$spp, $this->atk])
            ->assertSee('Jenis tagihan SPP')
            ->assertActionHidden(TestAction::make('edit')->table($spp))
            ->assertActionHidden(TestAction::make('delete')->table($spp))
            ->assertActionVisible(TestAction::make('edit')->table($this->atk))
            ->callAction('create', ['nama' => 'Listrik', 'arah' => 'keluar'])
            ->assertNotified('Kategori ditambahkan.')
            ->searchTable('Listrik')
            ->assertCanNotSeeTableRecords([$this->atk]);

        $this->assertSame(ArahKategori::Keluar, KategoriKas::query()->where('nama', 'Listrik')->sole()->arah);
    }

    public function test_akun_bawaan_dapat_diatur_di_pengaturan(): void
    {
        $this->isiIdentitas();
        $this->sebagai(PeranBawaan::Admin);

        Livewire::test(HalamanPengaturan::class)
            ->assertSet('data.akun_kas_tunai_bawaan_id', $this->tunai->id)
            ->set('data.akun_kas_tabungan_bawaan_id', $this->bank->id)
            ->call('simpan')
            ->assertNotified('Pengaturan disimpan.');

        $this->assertSame($this->bank->id, (int) app(Pengaturan::class)->ambil(KunciPengaturan::AkunKasTabunganBawaanId));
    }

    public function test_guru_dan_operator_tidak_dapat_membuka_halaman_kas(): void
    {
        foreach ([PeranBawaan::Guru, PeranBawaan::Operator] as $peran) {
            $this->sebagai($peran);

            foreach (['/staf/kas/catatan-kas', '/staf/kas/akun-kas', '/staf/kas/kategori'] as $alamat) {
                $this->get($alamat)->assertForbidden();
            }
        }
    }
}
