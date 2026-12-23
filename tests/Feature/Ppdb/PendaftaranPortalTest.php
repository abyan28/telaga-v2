<?php

namespace Tests\Feature\Ppdb;

use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Ppdb\BuatTagihanPendaftaran;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Beranda\BerandaWali;
use App\Livewire\Keuangan\UnggahBuktiWali;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\DokumenPendaftaran;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Ppdb\RiwayatPendaftaran;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\PendaftaranDibuatSekolah;
use App\Notifications\Ppdb\StatusPendaftaranBerubah;
use App\Support\Portal\KeuanganWali;
use App\Support\Portal\PenandaMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\Support\DataTagihanUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Menu Pendaftaran di portal (spec 4.6): daftar dan rincian pendaftaran, navigasi calon wali, kartu Beranda, unggah
 * bukti biaya pendaftaran, dan tautan yang dipindah. Memakai waktu nyata, karena Livewire menghapus unggahan sementara
 * yang lebih tua dari sehari menurut now().
 */
class PendaftaranPortalTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use DataTagihanUji;
    use GambarUji;
    use RefreshDatabase;

    private PeriodePpdb $periode;

    private Akun $calon;

    private AkunKas $bank;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();

        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->periode = $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);
        $this->calon = Akun::factory()->create(['nama' => 'Ibu Siti']);
        $this->bank = AkunKas::factory()->bank()->create(['nama' => 'BSI Sekolah', 'nomor_rekening' => '7123456789', 'tanggal_saldo_awal' => today()->subYear()->startOfMonth()]);
        $tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'tanggal_saldo_awal' => today()->subYear()->startOfMonth()]);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['akun_kas_tunai_bawaan_id' => $tunai->id]);
    }

    /**
     * Pendaftaran milik calon wali uji yang sudah dikirim, beserta tagihan biaya pendaftarannya.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function terkirim(StatusPendaftaran $status = StatusPendaftaran::Dikirim, ?Akun $akun = null, array $ubah = []): Pendaftaran
    {
        $pendaftaran = $this->buatPendaftaran($this->periode, $status, akun: $akun ?? $this->calon, ubah: array_merge(['nama_lengkap' => 'Budi Santoso', 'nomor' => '2027-0001'], $ubah));
        app(BuatTagihanPendaftaran::class)->handle($pendaftaran, null, kabari: false);

        return $pendaftaran->refresh();
    }

    public function test_rincian_hanya_untuk_pemilik_dan_alamat_lama_dialihkan(): void
    {
        $pendaftaran = $this->terkirim();
        $alamat = route('portal.pendaftaran.rincian', $pendaftaran);

        $this->get($alamat)->assertRedirect(route('login'));
        $this->actingAs(Akun::factory()->create())->get($alamat)->assertForbidden();
        // Id angka tidak dikenal, hanya slug acak.
        $this->actingAs($pendaftaran->akun)->get('/portal/pendaftaran/'.$pendaftaran->id)->assertNotFound();
        $this->actingAs($pendaftaran->akun)->get('/ppdb/formulir/'.$pendaftaran->id)->assertNotFound();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create())->get($alamat)->assertForbidden();
        $this->actingAs($this->calon)->get($alamat)->assertOk()->assertSee('Budi Santoso');
        $this->get('/ppdb/formulir')->assertRedirect('/portal/pendaftaran');
    }

    public function test_daftar_menuju_rincian_dan_formulir_yang_dapat_diubah(): void
    {
        $terkirim = $this->terkirim();
        $draf = $this->buatPendaftaran($this->periode, StatusPendaftaran::Draf, akun: $this->calon, ubah: ['nama_lengkap' => 'Ani Draf']);

        $this->actingAs($this->calon)->get(route('portal.pendaftaran'))->assertOk()
            ->assertSee('aria-label="Menu utama"', false)
            ->assertSee(route('portal.pendaftaran.rincian', $terkirim), false)
            ->assertSee(route('ppdb.formulir.ubah', $draf), false)
            ->assertDontSee(route('ppdb.formulir.ubah', $terkirim), false)
            ->assertSee('Daftarkan Anak');
    }

    public function test_rincian_menampilkan_catatan_berkas_tagihan_riwayat_dan_kuitansi(): void
    {
        $pendaftaran = $this->terkirim(StatusPendaftaran::PerluPerbaikan);
        RiwayatPendaftaran::query()->create([
            'pendaftaran_id' => $pendaftaran->id, 'status_lama' => StatusPendaftaran::Dikirim, 'status_baru' => StatusPendaftaran::PerluPerbaikan, 'catatan' => 'Foto KK buram.',
        ]);
        $jenis = JenisDokumen::query()->orderBy('id')->firstOrFail();
        DokumenPendaftaran::query()->create([
            'pendaftaran_id' => $pendaftaran->id, 'jenis_dokumen_id' => $jenis->id, 'berkas' => 'uji/kk.jpg', 'nama_berkas_asli' => 'kk.jpg',
            'ukuran' => 1000, 'status' => StatusDokumen::Ditolak, 'catatan' => 'Tidak terbaca.',
        ]);
        $tagihan = $pendaftaran->tagihanBiayaPendaftaran();
        $this->assertInstanceOf(Tagihan::class, $tagihan);
        $this->actingAs($this->calon);

        $this->get(route('portal.pendaftaran.rincian', $pendaftaran))->assertOk()
            ->assertSee('Perlu perbaikan')
            ->assertSee('Catatan perbaikan dari sekolah')
            ->assertSee('Foto KK buram.')
            ->assertSee('Alasan ditolak: Tidak terbaca.')
            ->assertSee('Belum diunggah')
            ->assertSee($tagihan->nama)
            ->assertSee(route('portal.tagihan.unggah', ['tagihan' => $tagihan->slug]), false)
            ->assertSee('Lanjutkan Mengisi')
            ->assertSee('Belum ada pembayaran');

        $pembayaran = app(CatatPembayaran::class)->handle(Akun::factory()->berperan(PeranBawaan::Bendahara)->create(), [
            'tagihan' => [$tagihan->id], 'jumlah' => $tagihan->nominal, 'metode' => 'tunai', 'tanggal_bayar' => today()->toDateString(),
        ]);

        $this->get(route('portal.pendaftaran.rincian', $pendaftaran))->assertOk()
            ->assertSee('Lunas')
            ->assertSee(route('kuitansi', $pembayaran), false)
            ->assertDontSee(route('portal.tagihan.unggah', ['tagihan' => $tagihan->slug]), false);
    }

    public function test_calon_wali_melihat_tiga_menu_dan_kartu_pendaftaran_di_beranda(): void
    {
        $this->actingAs($this->calon);

        $this->get(route('portal.beranda'))->assertOk()
            ->assertSee('Belum ada pendaftaran')
            ->assertSee(route('ppdb.formulir.baru'), false)
            ->assertSee(route('portal.pendaftaran'), false)
            ->assertDontSee(route('portal.tagihan'), false)
            ->assertDontSee(route('portal.absensi'), false)
            ->assertDontSee('Belum ada anak yang tertaut');

        $pendaftaran = $this->terkirim(StatusPendaftaran::Ditolak);
        $this->get(route('portal.beranda'))->assertSee('Budi Santoso')->assertSee(route('portal.pendaftaran.rincian', $pendaftaran), false);

        $halaman = $this->get(route('portal.pendaftaran.rincian', $pendaftaran))->getContent();
        // Sidebar PC, menu bawah ponsel, dan remah roti (Task 14.24).
        $this->assertSame(3, substr_count((string) $halaman, 'aria-current="page"'), 'Menu Pendaftaran menyala di rincian.');
    }

    public function test_wali_tanpa_anak_aktif_tetap_melihat_tiga_menu_calon_wali(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $murid = Murid::factory()->calon()->create(['nama_lengkap' => 'Farhan Calon']);
        $wali->anak()->attach($murid->id);
        $this->actingAs($wali);

        $this->get(route('portal.pendaftaran'))->assertOk()
            ->assertSee(route('portal.pendaftaran'), false)
            ->assertDontSee(route('portal.tagihan'), false)
            ->assertDontSee(route('portal.rapor'), false)
            ->assertSee('aria-current="page"', false);
        $this->get(route('portal.beranda'))->assertOk()->assertDontSee(route('portal.absensi'), false);

        $murid->update(['status' => StatusMurid::Aktif]);
        $this->get(route('portal.beranda'))->assertOk()
            ->assertSee(route('portal.tagihan'), false)
            ->assertSee(route('portal.rapor'), false);
    }

    /**
     * Task 12.15: penanda menu bawah hanya menghitung hal yang perlu ditindak wali.
     */
    public function test_penanda_menu_bagi_calon_wali_dan_wali(): void
    {
        $penanda = app(PenandaMenu::class);
        $this->assertSame([], $penanda->untuk($this->calon));

        // Calon wali: biaya pendaftaran belum dibayar ikut dihitung di PPDB, ditambah pendaftaran Perlu perbaikan.
        $pendaftaran = $this->terkirim(StatusPendaftaran::PerluPerbaikan);
        $this->assertSame(['portal.pendaftaran' => ['jumlah' => 2, 'lewat' => false]], $penanda->untuk($this->calon));

        $pendaftaran->tagihanBiayaPendaftaran()?->update(['jatuh_tempo' => today()->subDay()]);
        $this->assertSame(['portal.pendaftaran' => ['jumlah' => 2, 'lewat' => true]], $penanda->untuk($this->calon));
        $this->actingAs($this->calon)->get(route('portal.beranda'))->assertOk()->assertSee('2 perlu ditindak, ada yang lewat jatuh tempo');

        // Bukti yang menunggu verifikasi tidak lagi perlu ditindak.
        $tagihan = $pendaftaran->tagihanBiayaPendaftaran();
        $this->assertInstanceOf(Tagihan::class, $tagihan);
        $this->bayarUji($tagihan, $tagihan->nominal, ubah: ['status' => StatusPembayaran::MenungguVerifikasi]);
        $this->assertSame(['portal.pendaftaran' => ['jumlah' => 1, 'lewat' => false]], $penanda->untuk($this->calon));
    }

    public function test_wali_melihat_enam_menu_dan_penanda_tagihan_anak(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $anak = Murid::factory()->create();
        $wali->anak()->attach($anak->id);
        $this->buatTagihanUji($anak, ubah: ['jatuh_tempo' => today()->addWeek()]);
        $this->terkirim(akun: $wali, ubah: ['nama_lengkap' => 'Adik Bima', 'nomor' => '2027-0002']);

        $this->assertSame([
            'portal.tagihan' => ['jumlah' => 1, 'lewat' => false],
            'portal.pendaftaran' => ['jumlah' => 1, 'lewat' => false],
        ], app(PenandaMenu::class)->untuk($wali));

        $halaman = (string) $this->actingAs($wali)->get(route('portal.pendaftaran'))->assertOk()->getContent();
        $this->assertStringContainsString('grid-cols-6', $halaman);
        $this->assertStringContainsString('PPDB', $halaman);
    }

    public function test_beranda_wali_menampilkan_kartu_selama_pendaftaran_belum_selesai(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach(Murid::factory()->create(['nama_lengkap' => 'Kakak Aisyah'])->id);
        $this->actingAs($wali);

        Livewire::test(BerandaWali::class)->assertDontSee('Pendaftaran PPDB');

        $adik = $this->terkirim(akun: $wali, ubah: ['nama_lengkap' => 'Adik Bima']);
        Livewire::test(BerandaWali::class)->assertSee('Pendaftaran PPDB')->assertSee('Adik Bima')->assertSee('Kakak');

        $adik->update(['status' => StatusPendaftaran::Diterima]);
        Livewire::test(BerandaWali::class)->assertDontSee('Pendaftaran PPDB')->assertDontSee('Adik Bima');

        $this->get(route('portal.beranda'))->assertSee(route('portal.tagihan'), false)->assertSee(route('portal.rapor'), false);
    }

    public function test_calon_wali_mengunggah_bukti_biaya_pendaftaran_lalu_kembali_ke_rincian(): void
    {
        $pendaftaran = $this->terkirim();
        $tagihan = $pendaftaran->tagihanBiayaPendaftaran();
        $this->assertInstanceOf(Tagihan::class, $tagihan);
        $milikLain = $this->terkirim(akun: Akun::factory()->create(), ubah: ['nama_lengkap' => 'Anak Orang Lain', 'nomor' => '2027-0002'])->tagihanBiayaPendaftaran();
        $this->assertInstanceOf(Tagihan::class, $milikLain);

        $this->assertSame([$tagihan->id], app(KeuanganWali::class)->belumLunasKeluarga($this->calon)->pluck('id')->all());

        Livewire::actingAs($this->calon)->withQueryParams(['tagihan' => $tagihan->slug])->test(UnggahBuktiWali::class)
            ->assertSet('pilihan', [$tagihan->id])
            ->assertSet('jumlah', (string) $tagihan->nominal)
            ->assertSet('akun_kas_id', (string) $this->bank->id)
            ->assertSee('Kembali ke PPDB')
            ->assertDontSee('Anak Orang Lain')
            ->set('bank_asal', 'BRI')
            ->set('bukti', UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg(400, 300)))
            ->call('kirim')
            ->assertHasNoErrors()
            ->assertRedirect(route('portal.pendaftaran.rincian', $pendaftaran));

        $pembayaran = Pembayaran::query()->sole();
        $this->assertSame(StatusPembayaran::MenungguVerifikasi, $pembayaran->status);
        $this->actingAs($this->calon)->get(route('portal.pendaftaran.rincian', $pendaftaran))->assertSee('Menunggu verifikasi');
    }

    public function test_halaman_tagihan_calon_wali_menunjuk_menu_pendaftaran(): void
    {
        $this->actingAs($this->calon)->get(route('portal.tagihan'))->assertOk()->assertSee('Belum ada anak yang tertaut');

        $this->terkirim();
        $this->get(route('portal.tagihan'))->assertOk()->assertSee('Buka PPDB')->assertSee(route('portal.pendaftaran'), false);
    }

    public function test_tautan_notifikasi_pendaftaran_ke_rincian_portal(): void
    {
        $tujuan = route('portal.pendaftaran.rincian', ['pendaftaran' => 'abcdefghij12'], absolute: false);

        $this->assertSame($tujuan, (new StatusPendaftaranBerubah('abcdefghij12', StatusPendaftaranBerubah::PERLU_PERBAIKAN, 'Budi', 'PPDB 2027/2028', 'Foto buram.'))->url());
        $this->assertSame($tujuan, (new PendaftaranDibuatSekolah('abcdefghij12', 'Budi', 'PPDB 2027/2028', 'PPDB'))->url());
    }

    public function test_redaksi_kabar_pendaftaran_tanpa_kata_ganda_dan_bertitik(): void
    {
        $this->assertStringStartsWith('Sekolah membuatkan pendaftaran untuk Budi di PPDB 2027/2028 dengan akun Anda.', (new PendaftaranDibuatSekolah('abcdefghij12', 'Budi', 'PPDB 2027/2028', 'PPDB'))->pesan());
        $this->assertStringStartsWith('Sekolah membuatkan pendaftaran Pindahan untuk Budi di PPDB 2026/2027', (new PendaftaranDibuatSekolah('abcdefghij12', 'Budi', 'PPDB 2026/2027', 'Pindahan'))->pesan());

        $batal = new StatusPendaftaranBerubah('abcdefghij12', StatusPendaftaranBerubah::DIBATALKAN, 'Eka', 'PPDB 2027/2028', 'Pindah kota', ['Potongan Rp975.000.']);
        $this->assertSame('Pendaftaran Eka di PPDB 2027/2028 dibatalkan. Alasan: Pindah kota. Potongan Rp975.000.', $batal->pesan());
        $this->assertStringContainsString('Catatan: Foto buram. Perbaiki', (new StatusPendaftaranBerubah('abcdefghij12', StatusPendaftaranBerubah::PERLU_PERBAIKAN, 'Budi', 'PPDB 2027/2028', 'Foto buram.'))->pesan());
    }

    public function test_kartu_tagihan_daftar_tunggu_menjelaskan_kapan_ditagih(): void
    {
        $pendaftaran = $this->buatPendaftaran($this->periode, StatusPendaftaran::DaftarTunggu, akun: $this->calon, ubah: ['nomor' => '2027-0003']);

        $this->actingAs($this->calon)->get(route('portal.pendaftaran.rincian', $pendaftaran))->assertOk()
            ->assertSee('Biaya pendaftaran ditagih jika pendaftaran dipilih dari daftar tunggu.')
            ->assertDontSee('ditagih setelah formulir dikirim');
    }
}
