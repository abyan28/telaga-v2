<?php

namespace Tests\Feature\Wali;

use App\Actions\Absensi\SimpanAbsensiKelas;
use App\Actions\Pengumuman\SimpanPengumuman;
use App\Actions\Pengumuman\TerbitkanPengumuman;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Absensi\AbsensiWali;
use App\Livewire\Beranda\BerandaWali;
use App\Livewire\Keuangan\TagihanWali;
use App\Livewire\Portal\PemilihAnak;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Kalender\KalenderAnak;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Susunan Beranda, Tagihan, dan Absensi portal wali (Task 14.25, kelompok 14): judul bernama anak, tab Tagihan, kartu
 * Beranda, dan kalender Absensi. Waktu uji: Rabu 18/08/2027, di dalam semester Ganjil 2027/2028.
 */
class PortalSusunanHalamanTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private Kelas $kelas;

    private Akun $waliKelas;

    private Akun $wali;

    private Murid $aisyah;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-08-18 09:00:00');
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $this->kelas = $this->buatKelas($tahun, 'A1');
        $this->waliKelas = $this->buatGuru('Bu Wali Kelas');
        $this->buatPenugasan($this->kelas, $this->waliKelas, JenisPenugasan::WaliKelas, '2027-07-12');
        $this->aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah Putri']);
        $this->tempatkan($this->aisyah, $this->kelas, '2027-07-12');
        $this->wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Siti Rahma']);
        $this->wali->anak()->attach($this->aisyah->id);
        $this->actingAs($this->wali);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Tagihan biaya kegiatan untuk Aisyah. */
    private function tagihan(string $nama, int $nominal, string $jatuhTempo, ?Murid $murid = null): Tagihan
    {
        return $this->buatTagihanUji($murid ?? $this->aisyah, KodeJenisTagihan::BiayaKegiatan, ['nama' => $nama, 'nominal' => $nominal, 'jatuh_tempo' => $jatuhTempo]);
    }

    /** Absensi kelas satu hari dengan status Aisyah tertentu. */
    private function simpan(string $tanggal, string $status, ?string $keterangan = null): void
    {
        app(SimpanAbsensiKelas::class)->handle($this->waliKelas, $this->kelas->id, $tanggal, [['murid_id' => $this->aisyah->id, 'status' => $status, 'keterangan' => $keterangan]]);
    }

    public function test_beranda_menyebut_anak_di_kartu_tagihan_dan_tunggakan_berupa_lencana(): void
    {
        $this->tagihan('SPP Juli', 800_000, '2027-07-31');
        $this->tagihan('Outbound', 75_000, '2027-08-31');

        Livewire::test(BerandaWali::class)
            ->assertSeeInOrder(['Tagihan Aisyah Belum Dibayar', 'Rp875.000', '2 tagihan', 'Rp800.000 lewat jatuh tempo'])
            ->assertSeeHtml('data-tunggakan');

        // Tanpa tunggakan, lencana tidak tampil.
        Tagihan::query()->where('nama', 'SPP Juli')->update(['jatuh_tempo' => '2027-08-31']);
        Livewire::test(BerandaWali::class)->assertDontSeeHtml('data-tunggakan');
    }

    public function test_kartu_kehadiran_menyebut_hari_yang_belum_diisi(): void
    {
        $this->simpan('2027-08-16', 'hadir');
        $this->simpan('2027-08-17', 'sakit', 'demam');
        $efektif = array_sum(app(KalenderAnak::class)->susun($this->aisyah, \Illuminate\Support\Carbon::parse('2027-08-01'))['hitungan']);

        $halaman = Livewire::test(BerandaWali::class);
        $halaman->assertSeeHtml('data-kartu="kehadiran"')->assertSee('1 dari '.$efektif.' hari')->assertSee('1 sakit, '.($efektif - 2).' belum diisi');
        $halaman->assertDontSee('0 alpa');
    }

    public function test_grid_ringkasan_memuat_empat_kartu_dan_pengumuman_terbaru_tampil_walau_kosong(): void
    {
        $halaman = $this->get(route('portal.beranda'))->assertOk();
        $halaman->assertSeeHtml('data-kartu="kehadiran"')->assertSeeHtml('data-kartu="tabungan"')
            ->assertSeeHtml('data-kartu="rapor"')->assertSeeHtml('data-kartu="pengumuman-ringkas"')
            ->assertSee('Pengumuman Terbaru')->assertSee('Belum ada pengumuman dari sekolah.')
            ->assertSee('Belum terbit')->assertSee('semua sudah dibaca');
    }

    public function test_pengumuman_terbit_tampil_di_bagian_terbaru_dengan_jumlah_belum_dibaca(): void
    {
        $this->terbitkanPengumuman('Libur Maulid');

        Livewire::test(BerandaWali::class)
            ->assertSee('Libur Maulid')->assertSee('belum dibaca')->assertDontSee('Belum ada pengumuman dari sekolah.');
    }

    public function test_urutan_kartu_beranda_mengikuti_keputusan(): void
    {
        $this->tagihan('SPP Juli', 800_000, '2027-07-31');
        $this->terbitkanPengumuman('Libur Maulid');

        // Urutan ponsel dibuat lewat kelas order (PC memakai dua kolom): tagihan, grid, pengumuman, lalu pengumuman terbaru di kolom kiri.
        $this->get(route('portal.beranda'))->assertOk()
            ->assertSeeHtml('data-kartu="tagihan"')->assertSeeHtml('class="order-2 grid grid-cols-2 gap-3 lg:order-none"')
            ->assertSeeHtml('class="order-3 lg:order-none"')->assertSee('Pengumuman Terbaru');
    }

    public function test_data_anak_orang_lain_tidak_tampil_di_beranda(): void
    {
        $asing = $this->buatMurid(['nama_lengkap' => 'Zahra Asing']);
        $this->tagihan('Tagihan Zahra', 99_000, '2027-08-31', $asing);

        Livewire::test(BerandaWali::class)->assertDontSee('Zahra')->assertDontSee('Rp99.000');
    }

    public function test_tab_tagihan_menghitung_dan_menyaring(): void
    {
        $this->tagihan('SPP Juli', 800_000, '2027-07-31');
        $menunggu = $this->tagihan('Outbound', 75_000, '2027-08-31');
        $lunas = $this->tagihan('Buku Paket', 50_000, '2027-08-20');
        $this->bayarUji($lunas, 50_000);
        $this->bayarUji($menunggu, 75_000, null, ['status' => StatusPembayaran::MenungguVerifikasi]);

        $halaman = Livewire::test(TagihanWali::class);
        $halaman->assertSet('tab', 'semua')->assertSee('SPP Juli')->assertSee('Outbound')->assertSee('Buku Paket');
        $this->assertSame(['semua' => 3, 'belum' => 1, 'menunggu' => 1, 'lunas' => 1], $halaman->viewData('jumlahTab'));

        // Isi tab dibaca dari daftar yang dikirim ke tampilan, karena grafik tagihan juga menyebut nama tagihan.
        $isi = fn (string $tab): array => $halaman->call('bukaTab', $tab)->viewData('tagihanTab')->pluck('nama')->all();
        $this->assertSame(['SPP Juli'], $isi('belum'));
        $this->assertSame(['Outbound'], $isi('menunggu'));
        $this->assertSame(['Buku Paket'], $isi('lunas'));
        $halaman->assertSeeHtml('aria-selected="true"')->assertSee('Buku Paket');
    }

    public function test_tab_yang_tidak_sah_menjadi_semua(): void
    {
        $this->tagihan('SPP Juli', 800_000, '2027-07-31');

        Livewire::test(TagihanWali::class)->call('bukaTab', 'ngawur')->assertSet('tab', 'semua');
        Livewire::withQueryParams(['tab' => 'ngawur'])->test(TagihanWali::class)->assertSee('SPP Juli');
        Livewire::withQueryParams(['tab' => 'lunas'])->test(TagihanWali::class)->assertDontSee('SPP Juli')->assertSee('Tidak ada tagihan di tab ini.');
    }

    public function test_jatuh_tempo_yang_lewat_ditulis_lewat_n_hari_dan_judul_menyebut_anak(): void
    {
        $this->tagihan('SPP Juli', 800_000, '2027-08-08');
        $this->tagihan('Outbound', 75_000, '2027-08-18');

        $this->get(route('portal.tagihan'))->assertOk()->assertSee('Tagihan Aisyah')
            ->assertSee('lewat 10 hari')->assertDontSee('lewat 0 hari')->assertDontSee('Bayar Tagihan Ini');
    }

    public function test_tagihan_anak_lain_milik_wali_tampil_setelah_berganti_anak(): void
    {
        $bima = $this->buatMurid(['nama_lengkap' => 'Bima Sakti']);
        $this->wali->anak()->attach($bima->id);
        $this->tagihan('Tagihan Bima', 99_000, '2027-08-31', $bima);
        $this->tagihan('Tagihan Aisyah', 11_000, '2027-08-31');

        $this->get(route('portal.tagihan'))->assertSee('Tagihan Aisyah')->assertDontSee('Tagihan Bima');

        Livewire::test(PemilihAnak::class)->call('pilih', $bima->id);
        $this->get(route('portal.tagihan'))->assertSee('Tagihan Bima')->assertDontSee('Rp11.000');
    }

    public function test_kalender_absensi_menampilkan_status_dan_rekap_lima_kotak(): void
    {
        $this->simpan('2027-08-16', 'hadir');
        $this->simpan('2027-08-17', 'sakit', 'demam');

        $halaman = $this->get(route('portal.absensi'))->assertOk();
        $halaman->assertSee('Absensi Aisyah')->assertSeeHtml('data-kalender-bulan="2027-08"')
            ->assertSeeHtml('data-ket-anak="2027-08-17"')->assertSee('demam')->assertSee('Belum diisi guru');

        Livewire::test(AbsensiWali::class)
            ->assertSeeHtml('data-hitungan="hadir"')->assertSeeHtml('data-hitungan="sakit"')
            ->assertSeeHtml('data-hitungan="izin"')->assertSeeHtml('data-hitungan="alpa"')->assertSeeHtml('data-hitungan="belum"');
    }

    public function test_pindah_bulan_membaca_absensi_satu_kali(): void
    {
        $this->simpan('2027-08-16', 'hadir');
        $halaman = Livewire::test(AbsensiWali::class);
        DB::enableQueryLog();
        DB::flushQueryLog();

        $halaman->call('geserBulan', -1, 'bulan');

        $kueri = collect(DB::getQueryLog())->filter(fn (array $q): bool => str_contains($q['query'], 'absensi_murid'));
        DB::disableQueryLog();
        // Kalender membaca satu bulan sekaligus, bukan satu kueri per tanggal. Grafik tahunan membaca absensinya sendiri.
        $this->assertLessThanOrEqual(3, $kueri->count(), $kueri->pluck('query')->implode("\n"));
    }

    public function test_bulan_tidak_dapat_digeser_melewati_bulan_ini_atau_sebelum_semester(): void
    {
        Livewire::test(AbsensiWali::class)
            ->call('geserBulan', 1, 'bulan')->assertSet('bulan', '2027-08')
            ->call('geserBulan', -1, 'bulan')->assertSet('bulan', '2027-07')
            ->call('geserBulan', -1, 'bulan')->assertSet('bulan', '2027-07')
            ->call('geserBulan', 1, 'properti-lain')->assertSet('bulan', '2027-07');
    }

    public function test_hanya_properti_bulan_yang_dapat_digeser(): void
    {
        Livewire::test(AbsensiWali::class)->call('geserBulan', -1, 'tahunGrafik')->assertSet('tahunGrafik', '');
    }

    /** Menerbitkan pengumuman untuk semua wali. */
    private function terbitkanPengumuman(string $judul): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $draf = app(SimpanPengumuman::class)->handle($operator, ['judul' => $judul, 'isi' => 'Sekolah libur.', 'sasaran' => 'semua', 'sasaran_rincian' => [], 'kirim_email' => false]);
        app(TerbitkanPengumuman::class)->handle($operator, $draf);
    }
}
