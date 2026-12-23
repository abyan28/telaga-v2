<?php

namespace Tests\Feature\Wali;

use App\Actions\Keuangan\BatalkanPembayaran;
use App\Actions\Keuangan\SahkanPembayaran;
use App\Actions\Keuangan\TolakPembayaran;
use App\Actions\Keuangan\UnggahBuktiPembayaran;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Beranda\BerandaWali;
use App\Livewire\Keuangan\TabunganWali;
use App\Livewire\Keuangan\TagihanWali;
use App\Livewire\Keuangan\UnggahBuktiWali;
use App\Livewire\Portal\PemilihAnak;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Notifications\Keuangan\BuktiTransferBaru;
use App\Notifications\Keuangan\PembayaranDitolak;
use App\Notifications\Keuangan\PembayaranSah;
use App\Notifications\Keuangan\TagihanBaru;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Portal\AnakWali;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Portal wali bagian keuangan (alur 6 dan 7, Yang dilihat wali; spec 3.9): halaman Tagihan, unggah bukti, riwayat
 * pembayaran dengan kuitansi, halaman Tabungan, kartu beranda, dan batas data. Memakai waktu nyata, karena Livewire
 * menghapus unggahan sementara yang lebih tua dari sehari menurut now().
 */
class PortalKeuanganTest extends TestCase
{
    use DataMuridUji;
    use DataTagihanUji;
    use GambarUji;
    use RefreshDatabase;

    private Akun $bendahara;

    private Akun $wali;

    private AkunKas $bank;

    private Murid $aisyah;

    private Murid $bima;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();

        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $this->bank = AkunKas::factory()->bank()->create(['nama' => 'BSI Sekolah', 'nomor_rekening' => '7123456789', 'tanggal_saldo_awal' => today()->subYear()->startOfMonth()]);
        $this->wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Ibu Siti']);
        $this->aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah Putri']);
        $this->bima = $this->buatMurid(['nama_lengkap' => 'Bima Sakti']);
        $this->wali->anak()->attach([$this->aisyah->id, $this->bima->id]);
    }

    /**
     * Tagihan biaya kegiatan anak, jatuh tempo bawaan akhir bulan ini.
     */
    private function tagihan(Murid $murid, string $nama, int $nominal, ?string $jatuhTempo = null, bool $cicil = false): Tagihan
    {
        return $this->buatTagihanUji($murid, $cicil ? KodeJenisTagihan::UangPangkal : KodeJenisTagihan::BiayaKegiatan, [
            'nama' => $nama, 'nominal' => $nominal, 'jatuh_tempo' => $jatuhTempo ?? today()->endOfMonth()->toDateString(),
        ]);
    }

    /**
     * Bukti transfer dari wali uji lewat action.
     *
     * @param  list<Tagihan>  $tagihan
     */
    private function unggah(array $tagihan, int $jumlah, ?Akun $wali = null): Pembayaran
    {
        return app(UnggahBuktiPembayaran::class)->handle($wali ?? $this->wali, [
            'tagihan' => array_map(fn (Tagihan $t): int => $t->id, $tagihan),
            'jumlah' => $jumlah,
            'tanggal_bayar' => today()->toDateString(),
            'bank_asal' => 'BRI',
            'akun_kas_id' => $this->bank->id,
        ], UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg(400, 300)));
    }

    public function test_halaman_tagihan_menampilkan_tagihan_anak_terpilih_dengan_ringkasan_dan_tanda_menunggu(): void
    {
        $lewat = $this->tagihan($this->aisyah, 'SPP Bulan Lalu', 160_000, today()->subMonthNoOverflow()->endOfMonth()->toDateString());
        $this->tagihan($this->aisyah, 'Outbound', 75_000);
        $lunas = $this->tagihan($this->aisyah, 'Buku Paket', 50_000);
        $this->bayarUji($lunas, 50_000);
        $this->tagihan($this->bima, 'Tagihan Bima', 99_000);
        $this->tagihan($this->buatMurid(['nama_lengkap' => 'Anak Lain']), 'Tagihan Orang Lain', 11_000);
        app(AnakWali::class)->pilih($this->wali, $this->aisyah->id);
        $this->unggah([$lewat], 160_000);

        $this->actingAs($this->wali)->get(route('portal.tagihan'))->assertOk()->assertSee('Daftar Tagihan');

        $halaman = Livewire::actingAs($this->wali)->test(TagihanWali::class);
        $halaman->assertSeeInOrder(['Sisa Tagihan Aisyah', 'Rp235.000', '2 tagihan belum lunas.', 'Tunggakan Rp160.000']);
        $halaman->assertSeeInOrder(['SPP Bulan Lalu', 'Menunggu verifikasi', 'Outbound', 'Buku Paket', 'Lunas']);
        // Tanpa tombol bayar per baris: satu tombol Unggah Bukti Transfer di ringkasan (Task 14.25).
        $halaman->assertDontSee('Bayar Tagihan Ini')->assertSee('Unggah Bukti Transfer');
        $halaman->assertDontSee('Tagihan Bima')
            ->assertDontSee('Tagihan Orang Lain');

        Livewire::actingAs($this->wali)->test(PemilihAnak::class)->call('pilih', $this->bima->id);
        Livewire::actingAs($this->wali)->test(TagihanWali::class)
            ->assertSee('Tagihan Bima')
            ->assertDontSee('Outbound');
    }

    public function test_riwayat_pembayaran_semua_status_dengan_alasan_tolak_dan_kuitansi_hanya_yang_sah(): void
    {
        $spp = $this->tagihan($this->aisyah, 'SPP Maret', 160_000);
        $kegiatan = $this->tagihan($this->aisyah, 'Outbound', 75_000);
        $buku = $this->tagihan($this->aisyah, 'Buku Paket', 50_000);
        $ditolak = $this->unggah([$spp], 160_000);
        app(TolakPembayaran::class)->handle($this->bendahara, $ditolak, 'Nominal tidak ada di mutasi rekening.');
        $sah = app(SahkanPembayaran::class)->handle($this->bendahara, $this->unggah([$kegiatan], 75_000));
        $batal = app(SahkanPembayaran::class)->handle($this->bendahara, $this->unggah([$buku], 50_000));
        app(BatalkanPembayaran::class)->handle($this->bendahara, $batal, 'Salah catat');
        $menunggu = $this->unggah([$spp], 160_000);

        $komponen = Livewire::actingAs($this->wali)->test(TagihanWali::class)
            ->assertSee('Alasan ditolak: Nominal tidak ada di mutasi rekening.')
            ->assertSee((string) $sah->nomor_kuitansi)
            ->assertSee(route('kuitansi', $sah), false)
            ->assertDontSee(route('kuitansi', $batal), false)
            ->assertSee(route('berkas', ['jenis' => 'bukti-transfer', 'id' => $menunggu->slug]), false);

        foreach ([StatusPembayaran::MenungguVerifikasi, StatusPembayaran::Sah, StatusPembayaran::Ditolak, StatusPembayaran::Dibatalkan] as $status) {
            $komponen->assertSee($status->label());
        }

        $this->actingAs($this->wali)->get(route('kuitansi', $sah))->assertOk();
    }

    public function test_unggah_bukti_dari_tombol_bayar_lalu_kembali_ke_tagihan_dengan_pesan(): void
    {
        $outbound = $this->tagihan($this->aisyah, 'Outbound', 75_000);
        $this->tagihan($this->bima, 'Rekreasi', 40_000);

        Livewire::actingAs($this->wali)->withQueryParams(['tagihan' => $outbound->slug])->test(UnggahBuktiWali::class)
            ->assertSet('pilihan', [$outbound->id])
            ->assertSet('jumlah', '75000')
            ->assertSet('akun_kas_id', (string) $this->bank->id)
            ->assertSeeInOrder(['Aisyah Putri', 'Outbound', 'Bima Sakti', 'Rekreasi'])
            ->assertSee('7123456789')
            ->set('bank_asal', 'BRI')
            ->set('bukti', UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg(400, 300)))
            ->call('kirim')
            ->assertHasNoErrors()
            ->assertRedirect(route('portal.tagihan'));

        $pembayaran = Pembayaran::query()->sole();
        $this->assertSame(StatusPembayaran::MenungguVerifikasi, $pembayaran->status);
        $this->assertSame($this->wali->id, $pembayaran->akun_id);
        $this->assertSame([$outbound->id], $pembayaran->pembagian()->pluck('tagihan_id')->all());
        $this->assertSame(['pesan' => 'Bukti transfer terkirim. Bendahara akan memeriksanya.', 'jenis' => 'sukses'], session('toast'));
        Notification::assertSentTo($this->bendahara, BuktiTransferBaru::class);

        $this->actingAs($this->wali)->get(route('portal.tagihan'))->assertSee('Bukti transfer terkirim. Bendahara akan memeriksanya.');
    }

    /**
     * Temuan gerbang 3.11 (T3): tampilan Jumlah Transfer mengikuti nilai Livewire, baik saat halaman dibuka dari
     * Bayar Tagihan Ini maupun saat centang berubah, karena isian tersembunyi baru diisi Livewire setelah Alpine mulai.
     */
    public function test_tampilan_jumlah_transfer_mengikuti_nilai_livewire(): void
    {
        $outbound = $this->tagihan($this->aisyah, 'Outbound', 75_000);

        Livewire::actingAs($this->wali)->withQueryParams(['tagihan' => $outbound->slug])->test(UnggahBuktiWali::class)
            ->assertSeeHtml('data-model="jumlah"')
            ->assertSeeHtml('$wire.$watch(model');
    }

    public function test_satu_bukti_untuk_tagihan_dua_anak_dan_jumlah_mengikuti_centang(): void
    {
        $outbound = $this->tagihan($this->aisyah, 'Outbound', 75_000);
        $rekreasi = $this->tagihan($this->bima, 'Rekreasi', 40_000);

        Livewire::actingAs($this->wali)->test(UnggahBuktiWali::class)
            ->assertSet('pilihan', [])
            ->set('pilihan', [(string) $outbound->id, (string) $rekreasi->id])
            ->assertSet('jumlah', '115000')
            ->set('pilihan', [(string) $rekreasi->id])
            ->assertSet('jumlah', '40000')
            ->set('pilihan', [(string) $outbound->id, (string) $rekreasi->id])
            ->set('bank_asal', 'Mandiri')
            ->set('bukti', UploadedFile::fake()->createWithContent('bukti.pdf', $this->pdf()))
            ->call('kirim')
            ->assertHasNoErrors();

        $this->assertEqualsCanonicalizing([$outbound->id, $rekreasi->id], Pembayaran::query()->sole()->pembagian()->pluck('tagihan_id')->all());
    }

    public function test_galat_unggah_tampil_di_bawah_isiannya(): void
    {
        $outbound = $this->tagihan($this->aisyah, 'Outbound', 75_000);
        $orangLain = $this->tagihan($this->buatMurid(['nama_lengkap' => 'Anak Lain']), 'Tagihan Orang Lain', 11_000);

        Livewire::actingAs($this->wali)->withQueryParams(['tagihan' => $orangLain->slug])->test(UnggahBuktiWali::class)
            ->assertSet('pilihan', [])
            ->assertDontSee('Tagihan Orang Lain')
            ->call('kirim')
            ->assertHasErrors(['pilihan', 'bank_asal', 'bukti'])
            ->set('pilihan', [(string) $orangLain->id])
            ->set('jumlah', '11000')
            ->set('bank_asal', 'BRI')
            ->set('bukti', UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg(400, 300)))
            ->call('kirim')
            ->assertHasErrors(['pilihan'])
            ->assertSee('Tagihan ini bukan milik anak Anda.')
            ->set('pilihan', [(string) $outbound->id])
            ->set('jumlah', '50000')
            ->set('bukti', UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg(400, 300)))
            ->call('kirim')
            ->assertHasErrors(['jumlah']);

        $this->assertSame(0, Pembayaran::query()->count());
    }

    public function test_tagihan_yang_buktinya_menunggu_tidak_dapat_dicentang_lagi(): void
    {
        $outbound = $this->tagihan($this->aisyah, 'Outbound', 75_000);
        $this->unggah([$outbound], 75_000);

        Livewire::actingAs($this->wali)->withQueryParams(['tagihan' => $outbound->slug])->test(UnggahBuktiWali::class)
            ->assertSet('pilihan', [])
            ->assertSee('Bukti sebelumnya masih menunggu verifikasi');

        Livewire::actingAs($this->wali)->test(TagihanWali::class)->assertDontSee('Bayar Tagihan Ini');
    }

    public function test_wali_anak_lulus_tetap_dapat_mengunggah_bukti_tunggakan(): void
    {
        $this->aisyah->update(['status' => StatusMurid::Lulus]);
        $this->wali->anak()->detach($this->bima->id);
        $sisa = $this->tagihan($this->aisyah, 'SPP Juni', 160_000, today()->subMonthNoOverflow()->endOfMonth()->toDateString());

        Livewire::actingAs($this->wali)->withQueryParams(['tagihan' => $sisa->slug])->test(UnggahBuktiWali::class)
            ->set('bank_asal', 'BRI')
            ->set('bukti', UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg(400, 300)))
            ->call('kirim')
            ->assertHasNoErrors();

        $this->assertSame(1, Pembayaran::query()->count());
    }

    public function test_tanpa_rekening_tujuan_atau_tanpa_tagihan_formulir_tidak_tampil(): void
    {
        Livewire::actingAs($this->wali)->test(UnggahBuktiWali::class)->assertSee('Semua tagihan lunas');

        $this->tagihan($this->aisyah, 'Outbound', 75_000);
        $this->bank->update(['tampil_ke_wali' => false]);
        Livewire::actingAs($this->wali)->test(UnggahBuktiWali::class)->assertSee('Rekening sekolah belum tersedia')->assertDontSee('Kirim Bukti Transfer');
    }

    public function test_halaman_tabungan_saldo_dan_riwayat_bertahap_hanya_anak_sendiri(): void
    {
        $buku = app(BukuTabungan::class);
        $rekening = $buku->rekening($this->aisyah, false);
        $buku->catat($rekening, ['tanggal' => today()->toDateString(), 'jenis' => JenisMutasiTabungan::SaldoAwal, 'nominal' => 5_000, 'keterangan' => 'Impor saldo awal'], $this->bendahara);

        foreach (range(1, TabunganWali::PER_TAHAP + 1) as $i) {
            $buku->catat($buku->rekening($this->aisyah, false), ['tanggal' => today()->toDateString(), 'jenis' => JenisMutasiTabungan::Penarikan, 'nominal' => 100, 'penerima' => "Penerima {$i}"], $this->bendahara);
        }

        $lain = $this->buatMurid(['nama_lengkap' => 'Anak Lain']);
        $buku->catat($buku->rekening($lain, false), ['tanggal' => today()->toDateString(), 'jenis' => JenisMutasiTabungan::SaldoAwal, 'nominal' => 9_999], $this->bendahara);
        app(AnakWali::class)->pilih($this->wali, $this->aisyah->id);

        $this->actingAs($this->wali)->get(route('portal.tabungan'))->assertOk()->assertSee('Saldo Tabungan');

        Livewire::actingAs($this->wali)->test(TabunganWali::class)
            ->assertSee('Rp2.900')
            ->assertSee('Penerima 21')
            ->assertDontSee('Saldo per tanggal mulai pembukuan')
            ->assertSee('Muat Lebih Banyak')
            ->call('muatLagi')
            ->assertSee('Saldo per tanggal mulai pembukuan')
            ->assertDontSee('Muat Lebih Banyak')
            ->assertDontSee('Rp9.999');

        // Berganti anak memuat ulang halaman, jadi daftar kembali ke tahap pertama.
        Livewire::actingAs($this->wali)->test(PemilihAnak::class)->call('pilih', $this->bima->id);
        Livewire::actingAs($this->wali)->test(TabunganWali::class)
            ->assertSee('Belum ada riwayat')
            ->assertSet('batas', TabunganWali::PER_TAHAP);
    }

    public function test_beranda_menampilkan_sisa_tagihan_atau_lunas_dan_saldo_tabungan(): void
    {
        app(AnakWali::class)->pilih($this->wali, $this->aisyah->id);

        Livewire::actingAs($this->wali)->test(BerandaWali::class)
            ->assertSee('Semua tagihan Aisyah lunas')
            ->assertSee('Saldo Tabungan')
            ->assertSee(route('portal.tabungan'), false);

        $this->tagihan($this->aisyah, 'Outbound', 75_000);

        Livewire::actingAs($this->wali)->test(BerandaWali::class)
            ->assertSee('Tagihan Aisyah Belum Dibayar')
            ->assertSee('Rp75.000')
            ->assertSee(route('portal.tagihan.unggah'), false);
    }

    public function test_notifikasi_tagihan_dan_pembayaran_menuju_halaman_tagihan_portal(): void
    {
        foreach ([TagihanBaru::class, PembayaranSah::class, PembayaranDitolak::class] as $kelas) {
            $notifikasi = (new \ReflectionClass($kelas))->newInstanceWithoutConstructor();
            $this->assertSame('/portal/tagihan', $notifikasi->url(), $kelas);
        }
    }

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get(route('portal.tagihan'))->assertRedirect('/login');
        $this->get(route('portal.tagihan.unggah'))->assertRedirect('/login');
        $this->get(route('portal.tabungan'))->assertRedirect('/login');
    }
}
