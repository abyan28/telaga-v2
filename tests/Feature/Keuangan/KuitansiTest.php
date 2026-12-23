<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\BatalkanPembayaran;
use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Keuangan\SahkanPembayaran;
use App\Actions\Keuangan\UnggahBuktiPembayaran;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Keuangan\Pembayaran\Pages\ManagePembayaran;
use App\Http\Controllers\Keuangan\UnduhKuitansi;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Support\Pengaturan;
use App\Support\Terbilang;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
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
 * Kuitansi PDF (spec 3.4): terbilang, nomor tidak ganda, isi, izin dan batas data wali, serta aksi di Daftar Pembayaran.
 */
class KuitansiTest extends TestCase
{
    use DataMuridUji;
    use DataTagihanUji;
    use GambarUji;
    use RefreshDatabase;

    private AkunKas $tunai;

    private AkunKas $bank;

    private Akun $bendahara;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-03-10 09:00:00');
        Storage::fake('local');
        Notification::fake();

        $this->tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai']);
        $this->bank = AkunKas::factory()->bank()->create(['nama' => 'BSI Sekolah']);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), [
            'akun_kas_tunai_bawaan_id' => $this->tunai->id,
            'nama_sekolah' => 'RA Contoh',
            'kota' => 'Kota Contoh',
        ]);
        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create(['nama' => 'Bu Bendahara']);
    }

    /**
     * Mencatat pembayaran tunai Sah lewat action untuk tagihan-tagihan itu.
     *
     * @param  list<Tagihan>  $tagihan
     */
    private function catat(array $tagihan, int $jumlah): Pembayaran
    {
        return app(CatatPembayaran::class)->handle($this->bendahara, [
            'tagihan' => array_map(fn (Tagihan $t): int => $t->id, $tagihan),
            'jumlah' => $jumlah,
            'metode' => 'tunai',
            'tanggal_bayar' => '2027-03-09',
        ]);
    }

    /**
     * Wali yang tertaut ke murid ini.
     */
    private function wali(Murid $murid): Akun
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach($murid->id);

        return $wali;
    }

    public function test_terbilang_menulis_angka_dengan_huruf(): void
    {
        $this->assertSame('nol', Terbilang::angka(0));
        $this->assertSame('tujuh', Terbilang::angka(7));
        $this->assertSame('sebelas', Terbilang::angka(11));
        $this->assertSame('sembilan belas', Terbilang::angka(19));
        $this->assertSame('dua puluh lima', Terbilang::angka(25));
        $this->assertSame('seratus sepuluh', Terbilang::angka(110));
        $this->assertSame('seribu dua ratus', Terbilang::angka(1_200));
        $this->assertSame('seratus enam puluh ribu', Terbilang::angka(160_000));
        $this->assertSame('satu juta tiga ratus ribu', Terbilang::angka(1_300_000));
        $this->assertSame('dua miliar lima juta seribu', Terbilang::angka(2_005_001_000));
        $this->assertSame('Delapan ratus lima puluh ribu rupiah', Terbilang::rupiah(850_000));
    }

    public function test_nomor_kuitansi_berurutan_dan_tidak_ganda_dari_jalur_berbeda(): void
    {
        $murid = $this->buatMurid();
        $wali = $this->wali($murid);
        $pertama = $this->catat([$this->buatTagihanUji($murid)], 50_000);
        $bukti = app(UnggahBuktiPembayaran::class)->handle($wali, [
            'tagihan' => [$this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Rekreasi'])->id],
            'jumlah' => 50_000,
            'tanggal_bayar' => '2027-03-09',
            'bank_asal' => 'BRI',
            'akun_kas_id' => $this->bank->id,
        ], UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg(400, 300)));
        $kedua = app(SahkanPembayaran::class)->handle($this->bendahara, $bukti);
        $ketiga = $this->catat([$this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Pentas'])], 50_000);

        $this->assertSame(['KW-2027-00001', 'KW-2027-00002', 'KW-2027-00003'], [$pertama->nomor_kuitansi, $kedua->nomor_kuitansi, $ketiga->nomor_kuitansi]);
        $this->assertSame(3, Pembayaran::query()->distinct()->count('nomor_kuitansi'));
    }

    public function test_bendahara_membuka_pdf_kuitansi_dan_dapat_mengunduhnya(): void
    {
        $pembayaran = $this->catat([$this->buatTagihanUji($this->buatMurid())], 50_000);
        $this->actingAs($this->bendahara);

        $this->get('/kuitansi/'.$pembayaran->id)->assertNotFound();
        $tampil = $this->get(route('kuitansi', $pembayaran));
        $tampil->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $tampil->getContent());
        $this->assertStringContainsString('inline; filename=kuitansi-KW-2027-00001.pdf', (string) $tampil->headers->get('content-disposition'));

        $unduh = $this->get(route('kuitansi', $pembayaran).'?unduh=1');
        $unduh->assertOk();
        $this->assertStringContainsString('attachment; filename=kuitansi-KW-2027-00001.pdf', (string) $unduh->headers->get('content-disposition'));
    }

    /**
     * Kuitansi enam baris tagihan tetap satu halaman, tanda tangan tidak terpisah sendirian (T15 uji akhir).
     */
    public function test_kuitansi_enam_baris_muat_satu_halaman(): void
    {
        $murid = $this->buatMurid();
        $tagihan = [];
        foreach (['Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $bulan) {
            $tagihan[] = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => "SPP {$bulan} 2026", 'nominal' => 160_000]);
        }
        $pembayaran = $this->catat($tagihan, 960_000);
        $this->actingAs($this->bendahara);

        $isi = (string) $this->get(route('kuitansi', $pembayaran))->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page(?![a-z])/', $isi));
    }

    public function test_isi_kuitansi_memuat_nomor_murid_rincian_terbilang_dan_pengesah(): void
    {
        $aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah Putri']);
        $bima = $this->buatMurid(['nama_lengkap' => 'Bima Sakti']);
        $wali = $this->wali($aisyah);
        $wali->anak()->attach($bima->id);
        $pembayaran = $this->catat([
            $this->buatTagihanUji($aisyah, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Outbound', 'nominal' => 100_000]),
            $this->buatTagihanUji($bima, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Pentas Seni', 'nominal' => 60_000]),
        ], 160_000);

        $html = view('cetak.kuitansi', UnduhKuitansi::data($pembayaran))->render();

        foreach (['KW-2027-00001', 'RA Contoh', 'Aisyah Putri', 'Bima Sakti', 'Outbound', 'Pentas Seni', 'Rp100.000', 'Rp60.000', 'Rp160.000', 'Seratus enam puluh ribu rupiah', '09/03/2027', 'PENGESAHAN', 'Bu Bendahara', 'Bendahara RA Contoh', 'Disahkan 10/03/2027 pukul 09.00', 'Tunai'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
        $this->assertStringNotContainsString('DIBATALKAN', $html);
        // Kuitansi elektronik: tidak ada ruang tanda tangan atau kalimat sah tanpa tanda tangan.
        $this->assertStringNotContainsString('tanda tangan', $html);
        $this->assertStringNotContainsString('Kota Contoh, 10/03/2027', $html);
    }

    public function test_kuitansi_memakai_logo_dari_pengaturan_dan_memuat_tanggal_bayar_serta_waktu_sah(): void
    {
        Storage::fake('public');
        $logo = 'logo/sekolah-uji.png';
        Storage::disk('public')->put($logo, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
        BarisPengaturan::query()->updateOrCreate(['kunci' => KunciPengaturan::Logo->value], ['nilai' => $logo]);
        app(Pengaturan::class)->lupakan();

        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah Putri']);
        $pembayaran = $this->catat([$this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Outbound', 'nominal' => 100_000])], 100_000);
        $pembayaran->update(['tanggal_bayar' => '2027-03-08', 'sah_pada' => '2027-03-10 14:05:00']);

        $html = view('cetak.kuitansi', UnduhKuitansi::data($pembayaran->refresh()))->render();

        $this->assertStringContainsString('data:image/png;base64,iVBORw0KGgo', $html);
        $this->assertStringContainsString('08/03/2027', $html);
        $this->assertStringContainsString('Disahkan 10/03/2027 pukul 14.05', $html);
    }

    public function test_kuitansi_dibatalkan_bercap_untuk_staf_dan_tertutup_bagi_wali(): void
    {
        $murid = $this->buatMurid();
        $wali = $this->wali($murid);
        $pembayaran = app(BatalkanPembayaran::class)->handle($this->bendahara, $this->catat([$this->buatTagihanUji($murid)], 50_000), 'Salah catat');

        $this->assertStringContainsString('DIBATALKAN', view('cetak.kuitansi', UnduhKuitansi::data($pembayaran))->render());

        $this->actingAs($this->bendahara)->get(route('kuitansi', $pembayaran))->assertOk();
        $this->actingAs($wali)->get(route('kuitansi', $pembayaran))->assertForbidden();
    }

    public function test_izin_kuitansi_per_peran_dan_batas_data_wali(): void
    {
        $murid = $this->buatMurid();
        $walinya = $this->wali($murid);
        $waliLain = $this->wali($this->buatMurid());
        $pembayaran = $this->catat([$this->buatTagihanUji($murid)], 50_000);
        $url = route('kuitansi', $pembayaran);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create())->get($url)->assertOk();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())->get($url)->assertOk();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create())->get($url)->assertForbidden();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create())->get($url)->assertForbidden();
        $this->actingAs($walinya)->get($url)->assertOk();
        $this->actingAs($waliLain)->get($url)->assertForbidden();
    }

    public function test_pembayaran_tanpa_nomor_kuitansi_ditolak(): void
    {
        $murid = $this->buatMurid();
        $menunggu = $this->bayarUji($this->buatTagihanUji($murid), 50_000, null, ['status' => 'menunggu_verifikasi', 'nomor_kuitansi' => null]);

        $this->actingAs($this->bendahara)->get(route('kuitansi', $menunggu))->assertForbidden();
    }

    public function test_aksi_kuitansi_hanya_untuk_pembayaran_bernomor(): void
    {
        $murid = $this->buatMurid();
        $sah = $this->catat([$this->buatTagihanUji($murid)], 50_000);
        $menunggu = $this->bayarUji($this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Rekreasi']), 50_000, null, ['status' => 'menunggu_verifikasi']);
        $this->actingAs($this->bendahara);

        Livewire::test(ManagePembayaran::class)
            ->assertActionVisible(TestAction::make('kuitansi')->table($sah))
            ->assertActionHidden(TestAction::make('kuitansi')->table($menunggu));
    }
}
