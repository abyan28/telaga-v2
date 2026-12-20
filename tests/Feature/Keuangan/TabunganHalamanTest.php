<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\SetoranLangsung;
use App\Actions\Keuangan\SimpanSetoranKelas;
use App\Actions\Keuangan\TarikTabungan;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusSetoran;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Keuangan\CatatSetoranKelas;
use App\Filament\Pages\Keuangan\PembagianAkhirTahun;
use App\Filament\Resources\Keuangan\Penagihan\Pages\ManagePenagihan;
use App\Filament\Resources\Keuangan\Penagihan\PenagihanResource;
use App\Filament\Resources\Keuangan\SaldoTabungan\Pages\ManageSaldoTabungan;
use App\Filament\Resources\Keuangan\SaldoTabungan\SaldoTabunganResource;
use App\Filament\Resources\Keuangan\SetoranTabungan\Pages\ManageSetoranTabungan;
use App\Filament\Support\Notifikasi;
use App\Http\Controllers\Keuangan\CetakPembagianTabungan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\MutasiTabungan;
use App\Models\Keuangan\Penagihan;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Keuangan\PembagianTabungan;
use App\Support\Rupiah;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification as NotifikasiFilament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Halaman Saldo Tabungan, Setoran, Catat Setoran Kelas, Pembagian Akhir Tahun, cetak tanda terima, dan aksi Bayar dari
 * Tabungan di Penagihan (spec 3.7).
 */
class TabunganHalamanTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private Akun $bendahara;

    private Akun $wali;

    private AkunKas $tunai;

    private Kelas $kelas;

    private Murid $aisyah;

    private Murid $bima;

    private Murid $citra;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-20 09:00:00');
        Notification::fake();

        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $this->tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'saldo_awal' => 100_000]);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), [
            'akun_kas_tunai_bawaan_id' => $this->tunai->id,
            'akun_kas_tabungan_bawaan_id' => $this->tunai->id,
        ]);

        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->kelas = $this->buatKelas($tahun, 'A1');
        $kelasLain = $this->buatKelas($tahun, 'A2');
        $this->wali = $this->buatGuru('Bu Wali');
        $this->buatPenugasan($this->kelas, $this->wali, JenisPenugasan::WaliKelas, '2026-07-12');

        $this->aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah', 'ibu_nama' => 'Ibu Aisyah']);
        $this->bima = $this->buatMurid(['nama_lengkap' => 'Bima', 'ibu_nama' => 'Ibu Bima']);
        $this->citra = $this->buatMurid(['nama_lengkap' => 'Citra', 'ibu_nama' => 'Ibu Citra']);
        $this->tempatkan($this->aisyah, $this->kelas, '2026-07-12');
        $this->tempatkan($this->bima, $this->kelas, '2026-07-12');
        $this->tempatkan($this->citra, $kelasLain, '2026-07-12');
    }

    private function setor(Murid $murid, int $nominal): void
    {
        app(SetoranLangsung::class)->handle($this->bendahara, ['murid_id' => $murid->id, 'tanggal' => today()->toDateString(), 'nominal' => $nominal]);
    }

    private function saldo(Murid $murid): int
    {
        return app(BukuTabungan::class)->saldo($murid);
    }

    public function test_wali_kelas_mencatat_setoran_dari_halaman_catat_setoran_kelas(): void
    {
        $this->actingAs($this->wali);

        Livewire::test(CatatSetoranKelas::class)
            ->assertSet('data.kelas_id', $this->kelas->id)
            ->assertSet('data.rincian', fn (array $baris): bool => array_column(array_values($baris), 'nama') === ['Aisyah', 'Bima'])
            ->set('data.rincian', [
                ['murid_id' => $this->aisyah->id, 'nominal' => 5_000],
                ['murid_id' => $this->bima->id, 'nominal' => null],
            ])
            ->call('simpan')
            ->assertHasNoFormErrors()
            ->assertNotified('Setoran dicatat.')
            ->assertRedirect();

        $setoran = SetoranTabungan::query()->sole();
        $this->assertSame(StatusSetoran::Dicatat, $setoran->status);
        $this->assertSame([5_000], $setoran->rincian()->pluck('nominal_dicatat')->all());
    }

    public function test_wali_kelas_mengubah_setoran_lalu_bendahara_memposting_dari_daftar_setoran(): void
    {
        $setoran = app(SimpanSetoranKelas::class)->handle($this->wali, ['kelas_id' => $this->kelas->id, 'tanggal' => '2027-05-19', 'rincian' => [
            ['murid_id' => $this->aisyah->id, 'nominal' => 5_000],
        ]]);
        $this->actingAs($this->wali);

        Livewire::test(ManageSetoranTabungan::class)
            ->assertCanSeeTableRecords([$setoran])
            ->assertActionHidden(TestAction::make('posting')->table($setoran))
            ->callAction(TestAction::make('ubah')->table($setoran), [
                'tanggal' => '2027-05-19',
                'rincian' => [['murid_id' => $this->aisyah->id, 'nominal' => 7_000], ['murid_id' => $this->bima->id, 'nominal' => 3_000]],
            ])
            ->assertNotified('Setoran diubah.');

        $this->actingAs($this->bendahara);
        $rincian = $setoran->rincian()->orderBy('murid_id')->get();

        Livewire::test(ManageSetoranTabungan::class)
            ->assertActionVisible(TestAction::make('posting')->table($setoran))
            ->assertActionHidden(TestAction::make('ubah')->table($setoran))
            ->mountAction(TestAction::make('posting')->table($setoran))
            ->setActionData([
                'tanggal_diposting' => '2027-05-20',
                'akun_kas_id' => $this->tunai->id,
                'rincian' => [
                    ['id' => $rincian[0]->id, 'nominal_diterima' => 7_000, 'keterangan' => null],
                    ['id' => $rincian[1]->id, 'nominal_diterima' => 2_000, 'keterangan' => 'Kurang seribu'],
                ],
            ])
            ->callMountedAction()
            ->assertNotified('Setoran diterima.');

        $this->assertSame(StatusSetoran::Diposting, $setoran->fresh()?->status);
        $this->assertSame(7_000, $this->saldo($this->aisyah));
        $this->assertSame(2_000, $this->saldo($this->bima));
    }

    public function test_bendahara_membatalkan_setoran_dari_daftar_dengan_tab_status(): void
    {
        $this->setor($this->aisyah, 10_000);
        $setoran = SetoranTabungan::query()->sole();
        $this->actingAs($this->bendahara);

        Livewire::test(ManageSetoranTabungan::class)
            ->assertSee('Langsung · Aisyah')
            ->callAction(TestAction::make('batalkan')->table($setoran), ['alasan' => 'Salah murid'])
            ->assertNotified('Setoran dibatalkan.')
            ->set('activeTab', StatusSetoran::Dibatalkan->value)
            ->assertCanSeeTableRecords([$setoran]);

        $this->assertSame(0, $this->saldo($this->aisyah));
    }

    /**
     * Pilihan tagihan di aksi Bayar Tagihan memuat murid sekaligus, karena labelnya membaca nama anak (T14 uji akhir).
     */
    public function test_pilihan_tagihan_bayar_dari_tabungan_memuat_murid_sekaligus(): void
    {
        $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::BiayaKegiatan, ['nominal' => 30_000]);

        $tagihan = PembagianTabungan::dapatDipotong($this->aisyah)->get();

        $this->assertCount(1, $tagihan);
        $this->assertTrue($tagihan->every(fn ($t): bool => $t->relationLoaded('murid') && $t->relationLoaded('jenis')));
    }

    public function test_saldo_tabungan_setoran_langsung_mutasi_bayar_dan_tarik(): void
    {
        $tagihan = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::BiayaKegiatan, ['nominal' => 30_000]);
        $this->actingAs($this->bendahara);

        Livewire::test(ManageSaldoTabungan::class)
            ->callAction('setoranLangsung', ['murid_id' => $this->aisyah->id, 'tanggal' => '2027-05-19', 'nominal' => 100_000, 'akun_kas_id' => $this->tunai->id])
            ->assertNotified('Setoran langsung dicatat.');

        Livewire::test(ManageSaldoTabungan::class)
            ->assertCanSeeTableRecords([$this->aisyah, $this->bima, $this->citra])
            ->assertSee('Rp100.000')
            ->mountAction(TestAction::make('mutasi')->table($this->aisyah))
            ->assertActionMounted(TestAction::make('mutasi')->table($this->aisyah));

        $riwayat = SaldoTabunganResource::riwayat($this->aisyah);
        $this->assertSame(['Setoran', 'Setoran langsung', 100_000, 100_000], [$riwayat[0]['jenis'], $riwayat[0]['keterangan'], $riwayat[0]['masuk'], $riwayat[0]['saldo']]);

        Livewire::test(ManageSaldoTabungan::class)
            ->assertActionHidden(TestAction::make('tarik')->table($this->bima))
            ->callAction(TestAction::make('bayarTagihan')->table($this->aisyah), ['tagihan' => [$tagihan->id], 'akun_kas_id' => $this->tunai->id])
            ->assertNotified('Tagihan dibayar dari tabungan Rp30.000.');

        $this->assertSame(StatusTagihan::Lunas, $this->statusTagihan($tagihan));

        Livewire::test(ManageSaldoTabungan::class)
            ->callAction(TestAction::make('tarik')->table($this->aisyah), ['tanggal' => '2027-05-20', 'akun_kas_id' => $this->tunai->id, 'nominal' => 20_000, 'penerima' => 'Ibu Aisyah'])
            ->assertNotified('Penarikan tabungan dicatat.');

        $penarikan = MutasiTabungan::query()->where('jenis', JenisMutasiTabungan::Penarikan)->sole();

        Livewire::test(ManageSaldoTabungan::class)
            ->callAction(TestAction::make('batalkanPenarikan')->table($this->aisyah), ['mutasi_id' => $penarikan->id, 'alasan' => 'Salah catat'])
            ->assertNotified('Penarikan dibatalkan.');

        $this->assertSame(70_000, $this->saldo($this->aisyah));
    }

    public function test_kepala_ra_hanya_melihat_dan_wali_kelas_hanya_kelasnya(): void
    {
        $this->setor($this->aisyah, 10_000);
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());

        Livewire::test(ManageSaldoTabungan::class)
            ->assertCanSeeTableRecords([$this->aisyah, $this->citra])
            ->assertActionHidden('setoranLangsung')
            ->assertActionHidden(TestAction::make('bayarTagihan')->table($this->aisyah))
            ->assertActionHidden(TestAction::make('tarik')->table($this->aisyah));

        $this->actingAs($this->wali);

        Livewire::test(ManageSaldoTabungan::class)
            ->assertCanSeeTableRecords([$this->aisyah, $this->bima])
            ->assertCanNotSeeTableRecords([$this->citra]);
    }

    public function test_bayar_dari_tabungan_sekaligus_dari_halaman_penagihan(): void
    {
        $penagihan = Penagihan::query()->create(['jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::BiayaKegiatan)->id, 'nama' => 'Outbound', 'nominal' => 50_000, 'jatuh_tempo' => '2027-05-31', 'sasaran' => ['label' => 'Kelas A1']]);
        $lunas = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::BiayaKegiatan, ['penagihan_id' => $penagihan->id]);
        $this->buatTagihanUji($this->bima, KodeJenisTagihan::BiayaKegiatan, ['penagihan_id' => $penagihan->id]);
        $this->setor($this->aisyah, 60_000);
        $this->actingAs($this->bendahara);

        Livewire::test(ManagePenagihan::class)
            ->callAction(TestAction::make('bayarDariTabungan')->table($penagihan), ['akun_kas_id' => $this->tunai->id])
            ->assertNotified('1 murid dibayar dari tabungan, 1 dilewati.');

        $this->assertSame(StatusTagihan::Lunas, $this->statusTagihan($lunas));
    }

    public function test_murid_yang_dilewati_tampil_sebagai_daftar_per_murid(): void
    {
        $isi = PenagihanResource::daftarDilewati(['Bima <b>' => 'Saldo tabungan nol.', 'Citra' => 'Saldo kurang.'])->toHtml();

        $this->assertSame(2, substr_count($isi, '<li>'));
        $this->assertStringStartsWith('<ul', $isi);
        $this->assertStringContainsString('<li><strong>Bima &lt;b&gt;</strong>: Saldo tabungan nol.</li>', $isi);
    }

    public function test_pembagian_akhir_tahun_atur_potongan_serahkan_dan_cetak(): void
    {
        $spp = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::Spp, ['nama' => 'SPP April 2027', 'bulan' => '2027-04-01', 'nominal' => 160_000, 'jatuh_tempo' => '2027-04-10']);
        $kegiatan = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::BiayaKegiatan, ['nominal' => 20_000, 'jatuh_tempo' => '2027-06-30']);
        $this->setor($this->aisyah, 200_000);
        $this->setor($this->bima, 40_000);
        $this->actingAs($this->bendahara);

        $halaman = Livewire::test(PembagianAkhirTahun::class)
            ->assertCanSeeTableRecords([$this->aisyah, $this->bima])
            ->assertCanNotSeeTableRecords([$this->citra])
            ->assertSee('Rp160.000')
            ->assertSee('Rp40.000')
            ->callAction(TestAction::make('aturPotongan')->table($this->aisyah), ['tagihan' => [$spp->id, $kegiatan->id]])
            ->assertNotified('Potongan Aisyah menjadi Rp180.000.');

        $this->get(route('tabungan.pembagian.cetak', ['kelas' => $this->kelas->id, 'potongan' => [$this->aisyah->id => "{$spp->id},{$kegiatan->id}"]]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $isi = view('cetak.pembagian-tabungan', CetakPembagianTabungan::data((string) $this->kelas->id, [$this->aisyah->id => "{$spp->id},{$kegiatan->id}"]))->render();
        $this->assertStringContainsString('Kelas A1', $isi);
        $this->assertStringContainsString('Rp180.000', $isi);
        $this->assertStringContainsString('Rp20.000', $isi);

        $halaman
            ->callAction(TestAction::make('serahkan')->table($this->aisyah), ['akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu Aisyah'])
            ->assertNotified('Tabungan Aisyah diserahkan.')
            ->callTableBulkAction('serahkanMassal', [$this->bima], ['akun_kas_id' => $this->tunai->id, 'anak' => [['murid_id' => $this->bima->id, 'penerima' => 'Ibu Bima']]])
            ->assertNotified('1 anak diserahkan.');

        $this->assertSame(0, $this->saldo($this->aisyah));
        $this->assertSame(0, $this->saldo($this->bima));
        $this->assertSame(StatusTagihan::Lunas, $this->statusTagihan($kegiatan));
        // Aisyah: potongan dan penarikan; Bima: penarikan saja.
        $this->assertSame(3, MutasiTabungan::query()->where('pembagian_akhir_tahun', true)->count());
    }

    /**
     * Temuan gerbang 3.11 (T1): murid tanpa data ayah, ibu, dan akun wali mendapat isian nama penerima yang diketik di
     * Tarik Tunai, Serahkan, dan Serahkan massal.
     */
    public function test_murid_tanpa_data_orang_tua_dapat_ditarik_dan_diserahkan_dengan_nama_diketik(): void
    {
        $evi = $this->buatMurid(['nama_lengkap' => 'Evi', 'ayah_nama' => null, 'ibu_nama' => null]);
        $fajar = $this->buatMurid(['nama_lengkap' => 'Fajar', 'ayah_nama' => null, 'ibu_nama' => null]);
        $this->tempatkan($evi, $this->kelas, '2026-07-12');
        $this->tempatkan($fajar, $this->kelas, '2026-07-12');
        $this->setor($evi, 50_000);
        $this->setor($fajar, 30_000);
        $this->actingAs($this->bendahara);

        Livewire::test(ManageSaldoTabungan::class)
            ->callAction(TestAction::make('tarik')->table($evi), ['tanggal' => '2027-05-20', 'akun_kas_id' => $this->tunai->id, 'nominal' => 20_000, 'penerima' => 'Nenek Evi'])
            ->assertHasNoFormErrors()
            ->assertNotified('Penarikan tabungan dicatat.');

        $this->assertSame('Nenek Evi', MutasiTabungan::query()->where('jenis', JenisMutasiTabungan::Penarikan)->sole()->penerima);

        Livewire::test(PembagianAkhirTahun::class)
            ->callAction(TestAction::make('serahkan')->table($evi), ['akun_kas_id' => $this->tunai->id, 'penerima' => 'Paman Evi'])
            ->assertNotified('Tabungan Evi diserahkan.')
            ->callTableBulkAction('serahkanMassal', [$fajar], ['akun_kas_id' => $this->tunai->id, 'anak' => [['murid_id' => $fajar->id, 'penerima_ketik' => 'Kakek Fajar']]])
            ->assertNotified('1 anak diserahkan.');

        $this->assertSame(0, $this->saldo($evi));
        $this->assertSame(0, $this->saldo($fajar));
        $this->assertSame('Kakek Fajar', MutasiTabungan::query()->where('pembagian_akhir_tahun', true)->latest('id')->firstOrFail()->penerima);
    }

    /**
     * Temuan 10.3 (T15): di jendela Serahkan massal, anak tanpa data ayah, ibu, dan akun wali harus tampil dengan
     * isian ketik nama penerima.
     */
    public function test_jendela_serahkan_massal_menampilkan_isian_ketik_untuk_anak_tanpa_orang_tua(): void
    {
        $evi = $this->buatMurid(['nama_lengkap' => 'Evi', 'ayah_nama' => null, 'ibu_nama' => null]);
        $this->tempatkan($evi, $this->kelas, '2026-07-12');
        $this->setor($evi, 50_000);
        $this->actingAs($this->bendahara);

        Livewire::test(PembagianAkhirTahun::class)
            ->mountTableBulkAction('serahkanMassal', [$evi])
            ->tap(function ($uji): void {
                $skema = (new \ReflectionMethod($uji->instance(), 'getMountedActionSchema'))->invoke($uji->instance());

                $this->assertStringContainsString('Ketik nama penerima', (string) $skema->toHtml());
            });
    }

    /**
     * Temuan gerbang 3.11 (T8): tagihan yang tidak boleh dicicil dan lebih besar dari saldo diberi keterangan di Atur
     * Potongan, dan pesan hasilnya menyebut tagihan yang tidak terpotong beserta alasannya.
     */
    public function test_atur_potongan_menjelaskan_tagihan_yang_tidak_terpotong(): void
    {
        $spp = $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::Spp, ['nama' => 'SPP Mei 2027', 'bulan' => '2027-05-01', 'nominal' => 160_000, 'jatuh_tempo' => '2027-05-31']);
        $this->setor($this->aisyah, 30_000);
        $this->actingAs($this->bendahara);

        $this->assertSame(
            [$spp->id => 'Tidak boleh dicicil, dan saldo Rp30.000 belum cukup melunasinya.'],
            PembagianAkhirTahun::keteranganPilihanPotongan($this->aisyah->fresh(), 30_000),
        );

        Livewire::test(PembagianAkhirTahun::class)
            ->callAction(TestAction::make('aturPotongan')->table($this->aisyah), ['tagihan' => [$spp->id]])
            ->assertNotified(Notifikasi::lama(NotifikasiFilament::make()->warning()->title('Potongan Aisyah menjadi Rp0.')->body('Tidak terpotong: SPP Mei 2027 (tidak boleh dicicil, dan sisa saldo belum cukup melunasinya).')));
    }

    public function test_cetak_tanda_terima_hanya_untuk_pemegang_izin_pembagian(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());
        $this->get(route('tabungan.pembagian.cetak'))->assertForbidden();

        $this->actingAs($this->bendahara);
        $this->get(route('tabungan.pembagian.cetak'))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('Tidak ada tabungan yang perlu dibagikan.', view('cetak.pembagian-tabungan', CetakPembagianTabungan::data(null, []))->render());
    }

    /**
     * Tanda terima pembagian tabungan berbentuk PDF A4 tegak berkop (keputusan pemilik projek, 2026-12-04): judul resmi,
     * tahun ajaran, kelas dan wali kelasnya, baris Jumlah, dan tanda tangan Kepala RA dari pengaturan penanda tangan.
     */
    public function test_tanda_terima_pdf_berkop_dengan_jumlah_dan_tanda_tangan_kepala_ra(): void
    {
        $kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create(['nama' => 'Ustazah Kepala']);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['akun_penanda_tangan_id' => $kepala->id]);
        $pangkal = $this->buatTagihanUji($this->bima, KodeJenisTagihan::UangPangkal, ['nama' => 'Uang Pangkal', 'nominal' => 25_000, 'jatuh_tempo' => '2027-04-30']);
        $this->setor($this->aisyah, 30_000);
        $this->setor($this->bima, 95_000);
        $this->actingAs($this->bendahara);

        $isi = html_entity_decode(view('cetak.pembagian-tabungan', CetakPembagianTabungan::data((string) $this->kelas->id, []))->render(), ENT_QUOTES);

        $this->assertStringContainsString('TANDA TERIMA PEMBAGIAN TABUNGAN', $isi);
        $this->assertStringContainsString('Tahun Ajaran 2026/2027', $isi);
        $this->assertStringContainsString('Kelas A1', $isi);
        $this->assertStringContainsString('Wali Kelas: Bu Wali', $isi);
        // Potongan menyebut nama tagihan saja, tanpa mengulang nama murid.
        $this->assertStringContainsString('Uang Pangkal', $isi);
        $this->assertStringNotContainsString('Uang Pangkal Bima', $isi);
        // Jumlah: saldo 125.000, potongan 25.000, diterima 100.000.
        $this->assertMatchesRegularExpression('/Jumlah.*Rp125\.000.*Rp25\.000.*Rp100\.000/s', $isi);
        $this->assertStringContainsString('Kepala RA', $isi);
        $this->assertStringContainsString('Ustazah Kepala', $isi);
        $this->assertStringNotContainsString('Bendahara', $isi);
    }

    /**
     * Temuan cek ulang gerbang 3.11 (U2): tanpa penanda tangan, tempat nama berupa titik-titik tanpa garis bawah
     * tambahan. Garis bawah hanya untuk nama yang terisi.
     */
    public function test_tempat_nama_kepala_ra_kosong_tanpa_garis_bawah(): void
    {
        $this->setor($this->aisyah, 30_000);
        $this->actingAs($this->bendahara);

        $isi = view('cetak.pembagian-tabungan', CetakPembagianTabungan::data((string) $this->kelas->id, []))->render();

        $this->assertStringContainsString('<div class="titik">(....................................)</div>', $isi);
        $this->assertStringNotContainsString('<div class="nama">(....', $isi);
    }

    public function test_penarikan_melebihi_saldo_ditolak_dengan_batas_dalam_rupiah(): void
    {
        $this->actingAs($this->bendahara);
        $this->setor($this->aisyah, 70_000);
        $saldo = $this->saldo($this->aisyah);
        $this->assertSame(70_000, $saldo);

        $uji = Livewire::test(ManageSaldoTabungan::class)
            ->callAction(TestAction::make('tarik')->table($this->aisyah), ['tanggal' => '2027-05-20', 'akun_kas_id' => $this->tunai->id, 'nominal' => $saldo + 1, 'penerima' => 'Ibu Aisyah'])
            ->assertHasActionErrors(['nominal']);

        $this->assertSame(['Nominal tidak boleh lebih dari '.Rupiah::format($saldo).'.'], $uji->errors()->get('mountedActions.0.data.nominal'));
    }

    public function test_tarik_di_luar_bulan_pembagian_mewajibkan_keterangan(): void
    {
        Carbon::setTestNow('2027-03-10 09:00:00');
        $this->setor($this->bima, 10_000);
        $this->actingAs($this->bendahara);

        Livewire::test(ManageSaldoTabungan::class)
            ->mountAction(TestAction::make('tarik')->table($this->bima))
            ->setActionData(['tanggal' => '2027-03-10', 'akun_kas_id' => $this->tunai->id, 'nominal' => 10_000, 'penerima' => 'Ibu Bima', 'keterangan' => null])
            ->callMountedAction()
            ->assertHasActionErrors(['keterangan' => 'required']);

        $this->assertSame(10_000, app(BukuTabungan::class)->saldo($this->bima));
        $this->assertTrue(app(TarikTabungan::class)->perluKeterangan($this->bima, today()));
    }

    public function test_jumlah_kueri_pembagian_akhir_tahun_tidak_bertambah_per_anak(): void
    {
        $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::Spp, ['nama' => 'SPP April 2027', 'bulan' => '2027-04-01', 'jatuh_tempo' => '2027-04-10']);
        $this->setor($this->aisyah, 200_000);
        $this->actingAs($this->bendahara);
        $buka = fn () => Livewire::test(PembagianAkhirTahun::class)->assertSee('SPP April 2027 Aisyah');
        $buka();
        $satuAnak = $this->jumlahKueri($buka);

        foreach ([$this->bima, $this->citra] as $murid) {
            $this->buatTagihanUji($murid, KodeJenisTagihan::Spp, ['nama' => 'SPP April 2027', 'bulan' => '2027-04-01', 'jatuh_tempo' => '2027-04-10']);
            $this->setor($murid, 200_000);
        }

        $this->assertSame($satuAnak, $this->jumlahKueri($buka));
    }
}
