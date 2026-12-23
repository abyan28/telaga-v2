<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Keuangan\SahkanPembayaran;
use App\Actions\Keuangan\UnggahBuktiPembayaran;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Keuangan\CaraPembayaran;
use App\Enums\Keuangan\KanalPembayaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusPengembalian;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Keuangan\Pembayaran\Pages\ManagePembayaran;
use App\Filament\Resources\Keuangan\Pembayaran\Pages\VerifikasiPembayaran;
use App\Filament\Resources\Keuangan\Pembayaran\PembayaranResource;
use App\Filament\Resources\Keuangan\Pengembalian\Pages\ManagePengembalian;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Pengembalian;
use App\Models\Keuangan\Tagihan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Halaman Daftar Pembayaran, Verifikasi Pembayaran, dan Pengembalian di panel staf (spec 3.3).
 */
class PembayaranHalamanTest extends TestCase
{
    use DataMuridUji;
    use DataTagihanUji;
    use GambarUji;
    use RefreshDatabase;

    private AkunKas $tunai;

    private AkunKas $bank;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-03-10 09:00:00');
        Storage::fake('local');
        Notification::fake();

        $this->tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai']);
        $this->bank = AkunKas::factory()->bank()->create(['nama' => 'BSI Sekolah']);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['akun_kas_tunai_bawaan_id' => $this->tunai->id]);
    }

    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    /**
     * Wali yang tertaut ke murid ini.
     */
    private function wali(Murid $murid): Akun
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Ibu Aisyah']);
        $wali->anak()->attach($murid->id);

        return $wali;
    }

    /**
     * Bukti transfer yang diunggah wali.
     *
     * @param  list<Tagihan>  $tagihan
     */
    private function unggah(Akun $wali, array $tagihan, int $jumlah): Pembayaran
    {
        return app(UnggahBuktiPembayaran::class)->handle($wali, [
            'tagihan' => array_map(fn (Tagihan $t): int => $t->id, $tagihan),
            'jumlah' => $jumlah,
            'tanggal_bayar' => '2027-03-09',
            'bank_asal' => 'BRI',
            'akun_kas_id' => $this->bank->id,
        ], UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg(800, 600)));
    }

    public function test_kolom_kanal_menurut_cara_dan_peran_pencatat_tanpa_kueri_per_baris(): void
    {
        $this->sebagai(PeranBawaan::Bendahara);
        $murid = $this->buatMurid();
        $buat = fn (CaraPembayaran $cara, ?Akun $pencatat): Pembayaran => $this->bayarUji(
            $this->buatTagihanUji($murid), 1_000, null, ['cara' => $cara] + ($pencatat === null ? [] : ['dicatat_oleh_id' => $pencatat->id]),
        );
        $bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $ganda = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $ganda->peran()->attach(Peran::query()->where('kode', PeranBawaan::Operator->value)->value('id'));
        $wali = $buat(CaraPembayaran::UnggahWali, $bendahara);
        $oleh = [
            'bendahara' => $buat(CaraPembayaran::DicatatBendahara, $bendahara),
            'operator' => $buat(CaraPembayaran::DicatatBendahara, $operator),
            'admin' => $buat(CaraPembayaran::DicatatBendahara, $admin),
            'ganda' => $buat(CaraPembayaran::DicatatBendahara, $ganda),
        ];
        $tabungan = $buat(CaraPembayaran::DariTabungan, $bendahara);
        $awal = $this->bayarUji($this->buatTagihanUji($murid), 1_000, null, ['cara' => CaraPembayaran::SaldoAwal, 'akun_kas_id' => null, 'dicatat_oleh_id' => $bendahara->id]);

        $this->assertSame(KanalPembayaran::Wali, KanalPembayaran::dari($wali->load('dicatatOleh.peran')));
        $this->assertSame(KanalPembayaran::Bendahara, KanalPembayaran::dari($oleh['bendahara']->load('dicatatOleh.peran')));
        $this->assertSame(KanalPembayaran::Operator, KanalPembayaran::dari($oleh['operator']->load('dicatatOleh.peran')));
        $this->assertSame(KanalPembayaran::Admin, KanalPembayaran::dari($oleh['admin']->load('dicatatOleh.peran')));
        // Peran ganda memakai urutan Bendahara, Operator, Admin: Admin dan Operator menjadi Operator.
        $this->assertSame(KanalPembayaran::Operator, KanalPembayaran::dari($oleh['ganda']->load('dicatatOleh.peran')));
        $this->assertSame(KanalPembayaran::Tabungan, KanalPembayaran::dari($tabungan->load('dicatatOleh.peran')));
        $this->assertSame(KanalPembayaran::SaldoAwal, KanalPembayaran::dari($awal->load('dicatatOleh.peran')));

        // Rumus SQL (urut dan saring) sepakat dengan penentuan di PHP untuk semua baris.
        foreach (Pembayaran::query()->with('dicatatOleh.peran')->get() as $pembayaran) {
            $this->assertSame(
                KanalPembayaran::dari($pembayaran)->value,
                DB::table('pembayaran')->where('id', $pembayaran->id)->selectRaw(KanalPembayaran::rumusSql().' AS kanal')->value('kanal'),
            );
        }

        $this->sebagai(PeranBawaan::Bendahara);
        $halaman = Livewire::test(ManagePembayaran::class)
            ->assertTableColumnStateSet('kanal', 'Wali', $wali)
            ->assertTableColumnStateSet('kanal', 'Operator', $oleh['operator'])
            ->assertTableColumnStateSet('kanal', 'Saldo Awal', $awal)
            ->assertTableColumnVisible('metode')
            ->assertTableColumnDoesNotExist('cara')
            ->filterTable('kanal', 'tabungan')
            ->assertCanSeeTableRecords([$tabungan])
            ->assertCanNotSeeTableRecords([$wali, $awal, $oleh['operator']])
            ->resetTableFilters()
            ->sortTable('kanal');

        $tabel = $halaman->instance();
        $this->assertInstanceOf(HasTable::class, $tabel);
        $urut = collect($tabel->getTableRecords()->all())->map(fn (Pembayaran $p): string => KanalPembayaran::dari($p)->value)->all();
        $this->assertSame(['admin', 'bendahara', 'operator', 'operator', 'saldo_awal', 'tabungan', 'wali'], $urut);

        // Peran pencatat dimuat sekaligus: jumlah kueri tidak bertambah menurut jumlah baris.
        DB::enableQueryLog();
        Livewire::test(ManagePembayaran::class)->assertCanSeeTableRecords([$wali, $tabungan]);
        $peran = collect(DB::getQueryLog())->filter(fn (array $q): bool => str_contains($q['query'], 'from `peran`'))->count();
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(3, $peran);
    }

    public function test_daftar_pembayaran_menampilkan_rupiah_tanggal_status_dan_tab(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $menunggu = $this->unggah($this->wali($murid), [$this->buatTagihanUji($murid)], 50_000);
        $sah = $this->bayarUji($this->buatTagihanUji($this->buatMurid(['nama_lengkap' => 'Bima']), KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Rekreasi', 'nominal' => 75_000]), 75_000);
        $this->sebagai(PeranBawaan::KepalaRa);

        Livewire::test(ManagePembayaran::class)
            ->assertCanSeeTableRecords([$menunggu, $sah])
            ->assertSee('Aisyah')
            ->assertSee('Rp75.000')
            ->assertSee('09/03/2027')
            ->assertSee('Menunggu verifikasi')
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('periksa')->table($menunggu))
            ->assertActionVisible(TestAction::make('rincian')->table($menunggu))
            ->assertActionHidden(TestAction::make('batalkan')->table($sah))
            ->set('activeTab', StatusPembayaran::MenungguVerifikasi->value)
            ->assertCanSeeTableRecords([$menunggu])
            ->assertCanNotSeeTableRecords([$sah]);
    }

    public function test_catat_pembayaran_dari_halaman_dengan_pembagian_otomatis(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $kegiatan = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['jatuh_tempo' => '2027-01-31']);
        $pangkal = $this->buatTagihanUji($murid, KodeJenisTagihan::UangPangkal, ['nama' => 'Uang Pangkal', 'nominal' => 300_000, 'jatuh_tempo' => '2027-02-28']);
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(ManagePembayaran::class)
            ->mountAction('create')
            ->fillForm(['murid_id' => $murid->id])
            ->fillForm(['tagihan' => [$kegiatan->id, $pangkal->id]])
            ->fillForm(['jumlah' => 150_000])
            ->assertSchemaStateSet(fn (array $state): bool => array_column($state['pembagian'], 'jumlah', 'tagihan_id') === [$kegiatan->id => 50_000, $pangkal->id => 100_000])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified('Pembayaran dicatat dengan kuitansi KW-2027-00001.');

        $this->assertSame(StatusTagihan::Lunas, $this->statusTagihan($kegiatan));
        $this->assertSame(100_000, $pangkal->fresh()->terbayar);
    }

    public function test_mencentang_tagihan_mengisi_jumlah_dan_bagian_otomatis(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $kegiatan = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['jatuh_tempo' => '2027-01-31']);
        $pangkal = $this->buatTagihanUji($murid, KodeJenisTagihan::UangPangkal, ['nama' => 'Uang Pangkal', 'nominal' => 300_000, 'terbayar' => 100_000, 'jatuh_tempo' => '2027-02-28']);
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(ManagePembayaran::class)
            ->mountAction('create')
            ->fillForm(['murid_id' => $murid->id])
            // Jumlah terisi total sisa (50.000 + 200.000) dan tiap bagian sebesar sisanya (Task 14.10, catatan 193).
            ->fillForm(['tagihan' => [$kegiatan->id, $pangkal->id]])
            ->assertSchemaStateSet(fn (array $state): bool => (int) $state['jumlah'] === 250_000
                && array_column($state['pembagian'], 'jumlah', 'tagihan_id') === [$kegiatan->id => 50_000, $pangkal->id => 200_000])
            // Jumlah dikecilkan: bagian dihitung ulang dari tagihan paling lama.
            ->fillForm(['jumlah' => 80_000])
            ->assertSchemaStateSet(fn (array $state): bool => array_column($state['pembagian'], 'jumlah', 'tagihan_id') === [$kegiatan->id => 50_000, $pangkal->id => 30_000])
            // Satu tagihan dilepas: jumlah dan bagian mengikuti sisa yang tinggal.
            ->fillForm(['tagihan' => [$pangkal->id]])
            ->assertSchemaStateSet(fn (array $state): bool => (int) $state['jumlah'] === 200_000
                && array_column($state['pembagian'], 'jumlah', 'tagihan_id') === [$pangkal->id => 200_000])
            // Semua dilepas: jumlah kosong lagi.
            ->fillForm(['tagihan' => []])
            ->assertSchemaStateSet(fn (array $state): bool => blank($state['jumlah']));
    }

    public function test_catat_pembayaran_yang_salah_ditolak_dengan_pesan(): void
    {
        $murid = $this->buatMurid();
        $kegiatan = $this->buatTagihanUji($murid);
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(ManagePembayaran::class)
            ->callAction('create', ['murid_id' => $murid->id, 'tagihan' => [$kegiatan->id], 'jumlah' => 30_000])
            ->assertNotified('Tidak dapat diproses');

        $this->assertSame(0, Pembayaran::query()->count());
    }

    public function test_verifikasi_menampilkan_bukti_lalu_sahkan_dengan_pembagian_ubahan(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $kegiatan = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['jatuh_tempo' => '2027-01-31']);
        $pangkal = $this->buatTagihanUji($murid, KodeJenisTagihan::UangPangkal, ['nama' => 'Uang Pangkal', 'nominal' => 300_000, 'jatuh_tempo' => '2027-02-28']);
        $pembayaran = $this->unggah($this->wali($murid), [$kegiatan, $pangkal], 100_000);
        $this->sebagai(PeranBawaan::Bendahara);

        $this->get(VerifikasiPembayaran::getUrl(['record' => $pembayaran]))->assertOk()->assertSee("/berkas/bukti-transfer/{$pembayaran->slug}", false)->assertSee('grid-cols-[minmax(0,1fr)]', false); // T2 (uji 10.4): kolom boleh menyempit agar gambar tidak melebar di ponsel

        Livewire::test(VerifikasiPembayaran::class, ['record' => $pembayaran->id])
            ->assertSee('Ibu Aisyah')
            ->assertSee('Rp100.000')
            ->assertSet('pembagian', [$kegiatan->id => 50_000, $pangkal->id => 50_000])
            ->set("pembagian.{$kegiatan->id}", 0)
            ->set("pembagian.{$pangkal->id}", 100_000)
            ->callAction('sahkan')
            ->assertNotified('Pembayaran Sah dengan kuitansi KW-2027-00001.')
            ->assertActionHidden('sahkan')
            ->assertActionHidden('tolak')
            ->assertSee('Sah');

        $this->assertSame(StatusTagihan::BelumDibayar, $this->statusTagihan($kegiatan));
        $this->assertSame(100_000, $pangkal->fresh()->terbayar);
    }

    public function test_sahkan_di_jendela_kedua_yang_basi_ditolak_dengan_pesan_dan_kas_tidak_bertambah_dua_kali(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Nabila']);
        $tagihan = $this->buatTagihanUji($murid);
        $pembayaran = $this->unggah($this->wali($murid), [$tagihan], 50_000);
        $bendahara = $this->sebagai(PeranBawaan::Bendahara);

        // Jendela kedua dibuka saat bukti masih menunggu, lalu jendela pertama mengesahkannya lebih dulu (catatan 164).
        $jendelaKedua = Livewire::test(VerifikasiPembayaran::class, ['record' => $pembayaran->id])->assertActionVisible('sahkan');
        app(SahkanPembayaran::class)->handle($bendahara, $pembayaran);
        $kasSesudahPertama = TransaksiKas::query()->count();
        $this->assertSame(1, $kasSesudahPertama);

        $jendelaKedua
            ->callAction('sahkan')
            ->assertNotified('Pembayaran ini sudah diproses')
            ->assertActionHidden('sahkan')
            ->assertActionHidden('tolak')
            ->assertSee('Sah');

        $jendelaKetiga = Livewire::test(VerifikasiPembayaran::class, ['record' => $pembayaran->id]);
        $this->assertSame($kasSesudahPertama, TransaksiKas::query()->count());
        $this->assertSame(50_000, $tagihan->fresh()->terbayar);
        $jendelaKetiga->assertActionHidden('sahkan');
    }

    public function test_tolak_di_jendela_kedua_yang_basi_ditolak_dengan_pesan(): void
    {
        $murid = $this->buatMurid();
        $tagihan = $this->buatTagihanUji($murid);
        $pembayaran = $this->unggah($this->wali($murid), [$tagihan], 50_000);
        $bendahara = $this->sebagai(PeranBawaan::Bendahara);

        $jendelaKedua = Livewire::test(VerifikasiPembayaran::class, ['record' => $pembayaran->id]);
        app(SahkanPembayaran::class)->handle($bendahara, $pembayaran);

        $jendelaKedua->callAction('tolak', ['alasan' => 'Terlambat'])->assertNotified('Pembayaran ini sudah diproses');

        $this->assertSame(StatusPembayaran::Sah, $pembayaran->fresh()->status);
    }

    public function test_pilihan_tagihan_catat_pembayaran_menandai_dan_mengunci_tagihan_yang_buktinya_menunggu(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $menunggu = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Rekreasi', 'nominal' => 75_000]);
        $bebas = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Outbound', 'nominal' => 60_000]);
        $this->unggah($this->wali($murid), [$menunggu], 75_000);

        $pilihan = PembayaranResource::pilihanTagihan((string) $murid->id);

        $this->assertStringContainsString('bukti menunggu verifikasi', $pilihan[$menunggu->id]);
        $this->assertStringNotContainsString('menunggu verifikasi', $pilihan[$bebas->id]);
        $this->assertSame([$menunggu->id], PembayaranResource::idTagihanMenunggu([$menunggu->id, $bebas->id]));
    }

    public function test_verifikasi_pembagian_salah_ditolak_dan_tolak_wajib_alasan(): void
    {
        $murid = $this->buatMurid();
        $tagihan = $this->buatTagihanUji($murid);
        $pembayaran = $this->unggah($this->wali($murid), [$tagihan], 50_000);
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(VerifikasiPembayaran::class, ['record' => $pembayaran->id])
            ->set("pembagian.{$tagihan->id}", 40_000)
            ->callAction('sahkan')
            ->assertNotified('Tidak dapat diproses');

        $this->assertSame(StatusPembayaran::MenungguVerifikasi, $pembayaran->fresh()->status);

        Livewire::test(VerifikasiPembayaran::class, ['record' => $pembayaran->id])
            ->assertActionVisible('tolak')
            ->callAction('tolak', ['alasan' => ''])
            ->assertHasActionErrors(['alasan' => 'required'])
            ->fillForm(['alasan' => 'Tidak ada di mutasi.'])
            ->callMountedAction()
            ->assertNotified('Bukti transfer ditolak. Wali dikabari lewat email dan notifikasi portal.')
            ->assertSee('Tidak ada di mutasi.');

        $this->assertSame(StatusPembayaran::Ditolak, $pembayaran->fresh()->status);
    }

    public function test_pembagian_bertitik_ribuan_dari_isian_panel_dibaca_sebagai_bilangan_bulat(): void
    {
        $murid = $this->buatMurid();
        $tagihan = $this->buatTagihanUji($murid);
        $pembayaran = $this->unggah($this->wali($murid), [$tagihan], 50_000);
        $this->sebagai(PeranBawaan::Bendahara);

        // Isiannya bertopeng uang (50.000), jadi yang dikirim peramban berupa teks bertitik.
        Livewire::test(VerifikasiPembayaran::class, ['record' => $pembayaran->id])
            ->set("pembagian.{$tagihan->id}", '50.000')
            ->assertSee('Rp50.000')
            ->callAction('sahkan');

        $this->assertSame(StatusPembayaran::Sah, $pembayaran->fresh()->status);
    }

    public function test_kepala_ra_hanya_melihat_verifikasi_dan_guru_ditolak(): void
    {
        $murid = $this->buatMurid();
        $pembayaran = $this->unggah($this->wali($murid), [$this->buatTagihanUji($murid)], 50_000);

        $this->sebagai(PeranBawaan::KepalaRa);
        Livewire::test(VerifikasiPembayaran::class, ['record' => $pembayaran->id])
            ->assertActionHidden('sahkan')
            ->assertActionHidden('tolak')
            ->assertSee('Anda hanya dapat melihat pembayaran ini.');

        $this->sebagai(PeranBawaan::Guru);
        $this->get(VerifikasiPembayaran::getUrl(['record' => $pembayaran]))->assertForbidden();
    }

    public function test_batalkan_pembayaran_dari_daftar(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid());
        $this->sebagai(PeranBawaan::Bendahara);
        $pembayaran = app(CatatPembayaran::class)->handle(Akun::query()->latest('id')->firstOrFail(), [
            'tagihan' => [$tagihan->id], 'jumlah' => 50_000, 'metode' => 'tunai', 'tanggal_bayar' => '2027-03-10',
        ]);

        Livewire::test(ManagePembayaran::class)
            ->assertActionHidden(TestAction::make('periksa')->table($pembayaran))
            ->assertActionVisible(TestAction::make('rincian')->table($pembayaran))
            ->callAction(TestAction::make('batalkan')->table($pembayaran), ['alasan' => 'Salah murid'])
            ->assertNotified('Pembayaran dibatalkan.');

        $this->assertSame(StatusPembayaran::Dibatalkan, $pembayaran->fresh()->status);
        $this->assertSame(StatusTagihan::BelumDibayar, $this->statusTagihan($tagihan));
    }

    public function test_judul_batalkan_tanpa_nomor_kuitansi_tidak_memuat_spasi_sebelum_tanda_tanya(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid());
        $this->sebagai(PeranBawaan::Bendahara);
        $pembayaran = app(CatatPembayaran::class)->handle(Akun::query()->latest('id')->firstOrFail(), [
            'tagihan' => [$tagihan->id], 'jumlah' => 50_000, 'metode' => 'tunai', 'tanggal_bayar' => '2027-03-10',
        ]);
        // Pembayaran lama tidak punya nomor kuitansi.
        $pembayaran->forceFill(['nomor_kuitansi' => null])->save();

        $komponen = Livewire::test(ManagePembayaran::class);
        $halaman = $komponen->instance();
        $this->assertInstanceOf(ManagePembayaran::class, $halaman);
        $judul = $halaman->getTable()->getAction('batalkan')->record($pembayaran)->getModalHeading();

        $this->assertSame('Batalkan Pembayaran?', $judul);
    }

    public function test_pesan_tanggal_bayar_pembayaran_lama_tidak_memuat_stempel_waktu_mentah(): void
    {
        $this->sebagai(PeranBawaan::Bendahara);
        AkunKas::query()->create([
            'nama' => 'Kas Uji', 'jenis' => 'tunai', 'saldo_awal' => 0, 'tanggal_saldo_awal' => '2027-03-01',
        ]);

        $komponen = Livewire::test(ManagePembayaran::class)
            ->callAction('catatSebelumMulai', ['tanggal_bayar' => '2027-03-05', 'metode' => 'tunai', 'jumlah' => 1000]);

        $pesan = implode(' | ', $komponen->errors()->all());
        $this->assertStringContainsString('sebelum tanggal mulai pembukuan', $pesan);
        $this->assertStringNotContainsString('23:59:59', $pesan);
    }

    public function test_catat_dan_batalkan_pengembalian_dari_halaman(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $tagihan = $this->buatTagihanUji($murid, KodeJenisTagihan::UangPangkal, ['nama' => 'Uang Pangkal', 'nominal' => 300_000]);
        $this->bayarUji($tagihan, 300_000);
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(ManagePengembalian::class)
            ->callAction('create', [
                'tagihan_id' => $tagihan->id,
                'jumlah' => 100_000,
                'tanggal' => '2027-03-10',
                'akun_kas_id' => $this->tunai->id,
                'penerima' => 'Ibu Aisyah',
                'alasan' => 'Mundur sebelum masuk',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified('Pengembalian dicatat.');

        $pengembalian = Pengembalian::query()->sole();
        $this->assertSame(200_000, $tagihan->fresh()->terbayar);

        Livewire::test(ManagePengembalian::class)
            ->assertCanSeeTableRecords([$pengembalian])
            ->assertSee('Rp100.000')
            ->callAction(TestAction::make('batalkan')->table($pengembalian), ['alasan' => 'Salah catat'])
            ->assertNotified('Pengembalian dibatalkan.');

        $this->assertSame(StatusPengembalian::Dibatalkan, $pengembalian->fresh()->status);
        $this->assertSame(300_000, $tagihan->fresh()->terbayar);
    }
}
