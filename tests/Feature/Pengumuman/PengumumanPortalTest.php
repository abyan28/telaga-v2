<?php

namespace Tests\Feature\Pengumuman;

use App\Actions\Pengumuman\SimpanPengumuman;
use App\Actions\Pengumuman\TarikPengumuman;
use App\Actions\Pengumuman\TerbitkanPengumuman;
use App\Actions\Sistem\KelolaNotifikasiAkun;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Pengumuman\Pengumuman\Pages\ManagePengumuman;
use App\Filament\Resources\Pengumuman\Pengumuman\PengumumanResource;
use App\Livewire\Pengumuman\DaftarPengumumanWali;
use App\Models\Kesiswaan\Kelas;
use App\Models\Pengumuman\LampiranPengumuman;
use App\Models\Pengumuman\Pengumuman;
use App\Models\Sistem\Akun;
use App\Notifications\Pengumuman\PengumumanBaru;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Pengumuman di portal wali dan notifikasinya (Task 14.27, alur 8 dan 12): notifikasi di lonceng saat terbit, terbaca dua
 * arah, halaman master-detail dengan tab, dan anak penerima di daftar pembaca staf.
 */
class PengumumanPortalTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private Akun $operator;

    private Akun $waliAisyah;

    private Akun $waliCitra;

    private Kelas $kelasA;

    private Kelas $kelasKb;

    /**
     * Menyiapkan dua kelas, operator, dan dua wali: Aisyah (A1, ibu Rina Marlina) dan Citra (B1).
     */
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-18 09:00:00');
        Storage::fake('local');
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $this->kelasA = $this->buatKelas($tahun, 'A1');
        $this->kelasKb = $this->buatKelas($tahun, 'B1', 'B');
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->waliAisyah = $this->waliDari('Aisyah', $this->kelasA, 'Rina Marlina');
        $this->waliCitra = $this->waliDari('Citra', $this->kelasKb, 'Dewi Lestari');
    }

    /**
     * Mengembalikan waktu uji seperti semula.
     */
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Membuat murid aktif di kelas beserta satu akun wali yang tertaut.
     */
    private function waliDari(string $nama, Kelas $kelas, string $namaWali): Akun
    {
        $murid = $this->buatMurid(['nama_lengkap' => $nama, 'nama_panggilan' => $nama]);
        $this->tempatkan($murid, $kelas, '2027-07-12');
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => $namaWali]);
        $wali->anak()->attach($murid->id);

        return $wali;
    }

    /**
     * Menerbitkan pengumuman milik operator.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function terbit(array $ubah = []): Pengumuman
    {
        $draf = app(SimpanPengumuman::class)->handle($this->operator, array_merge(
            ['judul' => 'Libur Maulid', 'isi' => "Sekolah libur.\nSampai jumpa.", 'sasaran' => 'semua', 'sasaran_rincian' => [], 'kirim_email' => false],
            $ubah,
        ));

        return app(TerbitkanPengumuman::class)->handle($this->operator, $draf);
    }

    public function test_terbit_membuat_notifikasi_lonceng_untuk_setiap_penerima(): void
    {
        $luar = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $pengumuman = $this->terbit(['judul' => 'Rapat Wali']);

        foreach ([$this->waliAisyah, $this->waliCitra] as $wali) {
            $notifikasi = $wali->notifications()->sole();
            $this->assertSame(PengumumanBaru::class, $notifikasi->type);
            $this->assertSame('Pengumuman baru: Rapat Wali', $notifikasi->data['title']);
            $this->assertSame($pengumuman->id, $notifikasi->data['pengumuman_id']);
            $this->assertSame('/portal/pengumuman?baca='.$pengumuman->slug, $notifikasi->data['url']);
            $this->assertNull($notifikasi->read_at);
        }
        $this->assertSame(0, $luar->notifications()->count());
    }

    public function test_notifikasi_masuk_antrean_massal_tanpa_email_kecuali_dipilih(): void
    {
        Queue::fake();
        $this->terbit();

        Queue::assertPushedOn('massal', SendQueuedNotifications::class);
        Queue::assertPushed(SendQueuedNotifications::class, 2);

        $saluran = [];
        Queue::assertPushed(SendQueuedNotifications::class, function (SendQueuedNotifications $pekerjaan) use (&$saluran): bool {
            $saluran = array_merge($saluran, $pekerjaan->channels ?? []);

            return true;
        });
        $this->assertSame(['database'], array_values(array_unique($saluran)));
    }

    public function test_mengubah_pengumuman_terbit_tidak_membuat_notifikasi_baru(): void
    {
        $pengumuman = $this->terbit();
        app(SimpanPengumuman::class)->handle($this->operator, ['judul' => 'Revisi', 'isi' => 'Isi baru', 'sasaran' => 'semua', 'sasaran_rincian' => [], 'kirim_email' => false], [], $pengumuman);

        $this->assertSame(1, $this->waliAisyah->notifications()->count());
    }

    public function test_membuka_pengumuman_menandai_pengumuman_dan_notifikasinya_terbaca(): void
    {
        $pertama = $this->terbit(['judul' => 'Pertama']);
        $kedua = $this->terbit(['judul' => 'Kedua']);
        $this->actingAs($this->waliAisyah);

        $this->get(route('portal.pengumuman', ['baca' => $pertama->slug]))->assertOk();
        // Id angka tidak dikenal, hanya slug acak.
        $this->get('/portal/pengumuman?baca='.$kedua->id)->assertNotFound();

        $this->assertNotNull(DB::table('penerima_pengumuman')->where('pengumuman_id', $pertama->id)->where('akun_id', $this->waliAisyah->id)->value('dibaca_pada'));
        $this->assertNull(DB::table('penerima_pengumuman')->where('pengumuman_id', $kedua->id)->where('akun_id', $this->waliAisyah->id)->value('dibaca_pada'));
        $terbaca = [];
        foreach ($this->waliAisyah->notifications()->get() as $notifikasi) {
            $terbaca[$notifikasi->data['pengumuman_id']] = $notifikasi;
        }
        $this->assertNotNull($terbaca[$pertama->id]->read_at);
        $this->assertNull($terbaca[$kedua->id]->read_at);
        $this->assertSame(0, $this->waliCitra->notifications()->whereNotNull('read_at')->count());
    }

    public function test_membuka_notifikasi_menuju_pengumuman_dan_menandai_keduanya(): void
    {
        $pengumuman = $this->terbit();
        $notifikasi = $this->waliAisyah->notifications()->sole();
        $this->actingAs($this->waliAisyah);

        $url = app(KelolaNotifikasiAkun::class)->buka($this->waliAisyah, $notifikasi->id);
        $this->assertSame('/portal/pengumuman?baca='.$pengumuman->slug, $url);
        $this->assertNotNull($notifikasi->fresh()->read_at);

        $this->get($url)->assertOk()->assertSee('Sekolah libur.');
        $this->assertNotNull(DB::table('penerima_pengumuman')->where('pengumuman_id', $pengumuman->id)->where('akun_id', $this->waliAisyah->id)->value('dibaca_pada'));
    }

    public function test_alamat_lama_dialihkan_ke_halaman_baru(): void
    {
        $pengumuman = $this->terbit();

        $this->actingAs($this->waliAisyah)->get('/portal/pengumuman/'.$pengumuman->slug)->assertRedirect(route('portal.pengumuman', ['baca' => $pengumuman->slug]));
    }

    public function test_tab_dan_jumlahnya_mengikuti_status_baca(): void
    {
        $dibaca = $this->terbit(['judul' => 'Sudah Dibuka']);
        $this->terbit(['judul' => 'Belum Dibuka']);
        $this->actingAs($this->waliAisyah);

        Livewire::test(DaftarPengumumanWali::class)->call('pilih', $dibaca->slug)
            ->assertSeeHtml('data-jumlah="semua">2<')->assertSeeHtml('data-jumlah="belum">1<')->assertSeeHtml('data-jumlah="sudah">1<')
            ->assertSee('Sudah Dibuka')->assertSee('Belum Dibuka')
            ->call('bukaTab', 'belum')->assertSeeHtml('data-pengumuman-id')->assertSee('Belum Dibuka')->assertDontSeeHtml('data-pengumuman-id="'.$dibaca->slug.'"')
            ->call('bukaTab', 'sudah')->assertSeeHtml('data-pengumuman-id="'.$dibaca->slug.'"')->assertDontSee('Belum Dibuka')
            ->call('bukaTab', 'ngawur')->assertSet('tab', 'semua');
    }

    public function test_tab_kosong_menampilkan_keterangan(): void
    {
        $this->terbit();
        $this->actingAs($this->waliAisyah);

        Livewire::test(DaftarPengumumanWali::class)->call('bukaTab', 'sudah')->assertSeeHtml('data-kosong')->assertSee('Belum ada pengumuman yang sudah dibaca.');
    }

    public function test_isi_penuh_hanya_tampil_setelah_dipilih_dan_daftar_memuat_cuplikan(): void
    {
        $this->terbit(['isi' => str_repeat('a', 200).'AKHIRISI']);
        $pengumuman = Pengumuman::query()->firstOrFail();
        $this->actingAs($this->waliAisyah);

        $komponen = Livewire::test(DaftarPengumumanWali::class)
            ->assertSee(str_repeat('a', 160))->assertDontSee('AKHIRISI')->assertSeeHtml('data-isi-kosong');
        $komponen->call('pilih', $pengumuman->slug)->assertSee('AKHIRISI')->assertSeeHtml('data-pengumuman="isi"')->assertDontSeeHtml('data-isi-kosong');
        $komponen->call('tutup')->assertSet('baca', null)->assertDontSee('AKHIRISI');
    }

    public function test_tanda_diperbarui_dan_lampiran_tampil_di_isi(): void
    {
        $pengumuman = $this->terbit();
        app(SimpanPengumuman::class)->handle($this->operator, ['judul' => 'Libur Maulid', 'isi' => 'Isi baru', 'sasaran' => 'semua', 'sasaran_rincian' => [], 'kirim_email' => false], [], $pengumuman);
        $lampiran = LampiranPengumuman::query()->create(['pengumuman_id' => $pengumuman->id, 'berkas' => 'lampiran/jadwal.pdf', 'nama_berkas_asli' => 'jadwal-libur.pdf', 'jenis_berkas' => 'application/pdf', 'ukuran' => 1000, 'urutan' => 1]);
        $this->actingAs($this->waliAisyah);

        Livewire::test(DaftarPengumumanWali::class)->assertSee('Diperbarui')
            ->call('pilih', $pengumuman->slug)->assertSee('jadwal-libur.pdf')->assertSeeHtml('/berkas/lampiran-pengumuman/'.$lampiran->slug);
    }

    public function test_bukan_penerima_dan_pengumuman_ditarik_menghasilkan_404(): void
    {
        $khusus = $this->terbit(['judul' => 'Khusus A1', 'sasaran' => 'kelas', 'sasaran_rincian' => [$this->kelasA->id]]);
        $ditarik = $this->terbit(['judul' => 'Akan Ditarik']);
        app(TarikPengumuman::class)->handle($this->operator, $ditarik);

        $this->actingAs($this->waliCitra)->get(route('portal.pengumuman', ['baca' => $khusus->slug]))->assertNotFound();
        $this->actingAs($this->waliAisyah)->get(route('portal.pengumuman', ['baca' => $ditarik->slug]))->assertNotFound();
        $this->get(route('portal.pengumuman', ['baca' => 'zzzzzzzzzzzz']))->assertNotFound();
        Livewire::test(DaftarPengumumanWali::class)->assertSee('Khusus A1')->assertDontSee('Akan Ditarik');
        $this->assertNull(DB::table('penerima_pengumuman')->where('pengumuman_id', $khusus->id)->where('akun_id', $this->waliCitra->id)->value('dibaca_pada'));
    }

    public function test_halaman_tanpa_pengumuman_menampilkan_keadaan_kosong_dan_menu_tetap_ada(): void
    {
        $this->actingAs($this->waliAisyah)->get(route('portal.pengumuman'))->assertOk()->assertSee('Belum ada pengumuman')->assertSee(route('portal.pengumuman'), false);
    }

    /**
     * Isi daftar pembaca sebagai teks, memakai tampilan dan data yang sama dengan dialog Pembaca di panel staf.
     */
    private function teksPembaca(Pengumuman $pengumuman): string
    {
        return preg_replace('/\s+/', ' ', strip_tags(view('filament.pengumuman.pembaca', PengumumanResource::dataPembaca($pengumuman))->render()));
    }

    public function test_daftar_pembaca_menyebut_anak_penerima_dengan_satu_kueri_tambahan(): void
    {
        $pengumuman = $this->terbit(['judul' => 'Khusus A1', 'sasaran' => 'kelas', 'sasaran_rincian' => [$this->kelasA->id]]);
        // Rina Marlina punya anak kedua di kelas lain: tidak termasuk sasaran, jadi tidak boleh disebut.
        $adik = $this->buatMurid(['nama_lengkap' => 'Adik Rina', 'nama_panggilan' => 'Adik']);
        $this->tempatkan($adik, $this->kelasKb, '2027-07-12');
        $this->waliAisyah->anak()->attach($adik->id);

        DB::enableQueryLog();
        $data = PengumumanResource::dataPembaca($pengumuman);
        $kueri = count(DB::getQueryLog());
        DB::disableQueryLog();
        $teks = $this->teksPembaca($pengumuman);

        $this->assertStringContainsString('Rina Marlina · wali Aisyah (A1)', $teks);
        $this->assertStringNotContainsString('Adik', $teks);
        $this->assertStringNotContainsString('Dewi Lestari', $teks);
        $this->assertSame([$this->waliAisyah->id => ['Aisyah (A1)']], $data['anak']);
        // Penerima (1) + anak per akun (1): tidak bertambah menurut jumlah penerima.
        $this->assertLessThanOrEqual(2, $kueri);
    }

    public function test_daftar_pembaca_semua_wali_menyebut_semua_anak_aktif_atau_calon(): void
    {
        $adik = $this->buatMurid(['nama_lengkap' => 'Adik Rina', 'nama_panggilan' => 'Adik']);
        $this->tempatkan($adik, $this->kelasKb, '2027-07-12');
        $this->waliAisyah->anak()->attach($adik->id);
        $lulus = $this->buatMurid(['nama_lengkap' => 'Kakak Rina', 'nama_panggilan' => 'Kakak', 'status' => StatusMurid::Lulus, 'tanggal_keluar' => '2027-06-30']);
        $this->waliAisyah->anak()->attach($lulus->id);
        $teks = $this->teksPembaca($this->terbit());

        $this->assertStringContainsString('Rina Marlina · wali Adik (B1), Aisyah (A1)', $teks);
        $this->assertStringContainsString('Dewi Lestari · wali Citra (B1)', $teks);
        $this->assertStringNotContainsString('Kakak', $teks);
    }

    public function test_dialog_pembaca_di_panel_staf_terbuka_dengan_data_anak(): void
    {
        $pengumuman = $this->terbit();
        $this->actingAs($this->operator);

        Livewire::test(ManagePengumuman::class)
            ->mountAction(TestAction::make('pembaca')->table($pengumuman))
            ->assertSeeInOrder(['Pembaca Libur Maulid', 'Belum membaca (2)', 'Rina Marlina', 'wali Aisyah (A1)']);
    }
}
