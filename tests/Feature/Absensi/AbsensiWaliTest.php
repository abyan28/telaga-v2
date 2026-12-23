<?php

namespace Tests\Feature\Absensi;

use App\Actions\Absensi\AjukanIzin;
use App\Actions\Absensi\ProsesPengajuanIzin;
use App\Actions\Absensi\SimpanAbsensiKelas;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Absensi\AbsensiWali;
use App\Livewire\Absensi\AjukanIzinWali;
use App\Livewire\Beranda\BerandaWali;
use App\Livewire\Portal\PemilihAnak;
use App\Models\Absensi\PengajuanIzin;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Absensi\RekapAbsensi;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Absensi di portal wali: rekap bulanan anak sendiri, tanggal tidak hadir, pengajuan izin dan sakit, pembatalan, dan
 * kartu Kehadiran di Beranda (spec 6.4, alur 8). Waktu uji: Rabu 18/08/2027, di dalam semester Ganjil 2027/2028.
 */
class AbsensiWaliTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use GambarUji;
    use RefreshDatabase;

    private Kelas $kelas;

    private Akun $waliKelas;

    private Akun $wali;

    private Murid $aisyah;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-18 09:00:00');
        Storage::fake('local');
        Notification::fake();
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $this->kelas = $this->buatKelas($tahun, 'A1');
        $this->waliKelas = $this->buatGuru('Bu Wali Kelas');
        $this->buatPenugasan($this->kelas, $this->waliKelas, JenisPenugasan::WaliKelas, '2027-07-12');
        $this->aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $this->tempatkan($this->aisyah, $this->kelas, '2027-07-12');
        $this->wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->wali->anak()->attach($this->aisyah->id);
        $this->actingAs($this->wali);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Guru menyimpan absensi kelas pada satu tanggal dengan murid tertentu berstatus tertentu.
     */
    private function simpan(string $tanggal, string $status, ?string $keterangan = null): void
    {
        app(SimpanAbsensiKelas::class)->handle($this->waliKelas, $this->kelas->id, $tanggal, [['murid_id' => $this->aisyah->id, 'status' => $status, 'keterangan' => $keterangan]]);
    }

    public function test_halaman_absensi_menampilkan_rekap_bulan_ini_dan_tanggal_tidak_hadir(): void
    {
        $this->simpan('2027-08-16', 'hadir');
        $this->simpan('2027-08-17', 'sakit', 'demam');

        // Judul halaman memuat nama anak; keterangan tanggal ada di kartu keterangan kalender.
        $this->get(route('portal.absensi'))->assertOk()
            ->assertSee('Absensi Aisyah')
            ->assertSee('Kehadiran Aisyah Agustus 2027')
            ->assertSeeHtml('data-ket-anak="2027-08-17"')
            ->assertSee('17/08/2027')
            ->assertSee('demam');

        $komponen = Livewire::test(AbsensiWali::class);
        $rekap = app(RekapAbsensi::class)->perMuridBulan($this->aisyah, Carbon::parse('2027-08-01'));
        $this->assertSame(1, $rekap['hitungan']['hadir']);
        $this->assertSame(1, $rekap['hitungan']['sakit']);
        $this->assertSame(1, count($rekap['tidakHadir']));
        $komponen->assertSeeHtml('data-hitungan="sakit"');
    }

    public function test_hari_yang_belum_diisi_dihitung_belum_diisi_bukan_hadir(): void
    {
        $rekap = app(RekapAbsensi::class)->perMuridBulan($this->aisyah, Carbon::parse('2027-08-01'));

        $this->assertSame(0, $rekap['hitungan']['hadir']);
        $this->assertSame($rekap['hariEfektif'], $rekap['hitungan']['belum']);
        $this->assertGreaterThan(0, $rekap['hariEfektif']);
        $this->assertSame([], $rekap['tidakHadir']);
    }

    public function test_pengajuan_diterima_baru_tampil_di_rekap_setelah_guru_menyimpan_kelas(): void
    {
        $pengajuan = app(AjukanIzin::class)->handle($this->wali, ['murid_id' => $this->aisyah->id, 'jenis' => 'sakit', 'tanggal_mulai' => '2027-08-18', 'tanggal_selesai' => '2027-08-18', 'keterangan' => 'flu']);
        app(ProsesPengajuanIzin::class)->terima($this->waliKelas, $pengajuan);

        $sebelum = app(RekapAbsensi::class)->perMuridBulan($this->aisyah, Carbon::parse('2027-08-01'));
        $this->assertSame([], $sebelum['tidakHadir']);

        $this->simpan('2027-08-18', 'sakit', 'flu');
        $sesudah = app(RekapAbsensi::class)->perMuridBulan($this->aisyah, Carbon::parse('2027-08-01'));
        $this->assertTrue($sesudah['tidakHadir'][0]['dariPengajuan']);
    }

    public function test_pindah_bulan_dibatasi_dari_semester_pertama_sampai_bulan_ini(): void
    {
        Livewire::test(AbsensiWali::class)
            ->call('geserBulan', 1, 'bulan')->assertSet('bulan', '2027-08')
            ->call('geserBulan', -1, 'bulan')->assertSet('bulan', '2027-07')
            ->call('geserBulan', -1, 'bulan')->assertSet('bulan', '2027-07')
            ->call('geserBulan', 1, 'bulan')->assertSet('bulan', '2027-08')
            ->call('geserBulan', 0, 'bulan')->assertSet('bulan', '2027-08');
    }

    public function test_bulan_yang_tidak_sah_atau_di_masa_depan_dianggap_bulan_ini(): void
    {
        Livewire::withQueryParams(['bulan' => 'ngawur'])->test(AbsensiWali::class)->assertSeeHtml('data-kalender-bulan="2027-08"');
        Livewire::withQueryParams(['bulan' => '2030-01'])->test(AbsensiWali::class)->assertSeeHtml('data-kalender-bulan="2027-08"');
    }

    public function test_wali_hanya_melihat_anaknya_dan_dapat_memilih_anak_lain_miliknya(): void
    {
        $bima = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $this->tempatkan($bima, $this->kelas, '2027-07-12');
        $asing = $this->buatMurid(['nama_lengkap' => 'Anak Asing']);
        $this->tempatkan($asing, $this->kelas, '2027-07-12');
        $this->wali->anak()->attach($bima->id);

        Livewire::test(AbsensiWali::class)->assertSee('Aisyah')->assertDontSee('Anak Asing');

        Livewire::test(PemilihAnak::class)->call('pilih', $bima->id)->assertRedirect();
        Livewire::test(AbsensiWali::class)->assertSee('Bima');

        Livewire::test(PemilihAnak::class)->call('pilih', $asing->id)->assertForbidden();
    }

    public function test_pengajuan_dikirim_dari_formulir_dengan_lampiran(): void
    {
        // Unggahan sementara Livewire gagal terbaca bila jam uji sudah dibekukan, jadi berkas dipilih dengan jam asli.
        Carbon::setTestNow();
        $komponen = Livewire::test(AjukanIzinWali::class)->set('lampiran', UploadedFile::fake()->createWithContent('surat.jpg', $this->jpeg()));
        Carbon::setTestNow('2027-08-18 09:00:00');

        $komponen
            ->set('jenis', 'sakit')
            ->set('tanggal_mulai', '2027-08-19')
            ->set('tanggal_selesai', '2027-08-20')
            ->set('keterangan', 'demam')
            ->call('kirim')
            ->assertHasNoErrors()
            ->assertRedirect(route('portal.absensi'));

        $pengajuan = PengajuanIzin::query()->sole();
        $this->assertSame(StatusPengajuanIzin::Diajukan, $pengajuan->status);
        $this->assertSame($this->aisyah->id, $pengajuan->murid_id);
        $this->assertNotNull($pengajuan->lampiran);
    }

    public function test_formulir_menampilkan_galat_dari_aturan_pengajuan(): void
    {
        Livewire::test(AjukanIzinWali::class)
            ->set('keterangan', 'demam')
            ->call('kirim')->assertHasErrors(['jenis']);

        Livewire::test(AjukanIzinWali::class)
            ->set('jenis', 'izin')->set('tanggal_mulai', '2027-08-01')->set('tanggal_selesai', '2027-08-01')->set('keterangan', 'acara')
            ->call('kirim')->assertHasErrors(['tanggal_mulai']);

        $this->assertSame(0, PengajuanIzin::query()->count());
    }

    public function test_pengajuan_bertumpuk_ditolak_di_formulir(): void
    {
        app(AjukanIzin::class)->handle($this->wali, ['murid_id' => $this->aisyah->id, 'jenis' => 'sakit', 'tanggal_mulai' => '2027-08-19', 'tanggal_selesai' => '2027-08-20', 'keterangan' => 'demam']);

        Livewire::test(AjukanIzinWali::class)
            ->set('jenis', 'izin')->set('tanggal_mulai', '2027-08-20')->set('tanggal_selesai', '2027-08-21')->set('keterangan', 'acara')
            ->call('kirim')->assertHasErrors(['tanggal_mulai']);
    }

    public function test_tanggal_selesai_ikut_maju_saat_tanggal_mulai_melewatinya(): void
    {
        Livewire::test(AjukanIzinWali::class)->set('tanggal_mulai', '2027-08-25')->assertSet('tanggal_selesai', '2027-08-25');
    }

    public function test_anak_yang_tidak_aktif_tidak_dapat_diajukan_dan_tombol_tersembunyi(): void
    {
        $this->aisyah->update(['status' => StatusMurid::Lulus]);

        $this->get(route('portal.absensi'))->assertOk()->assertDontSee('Ajukan Izin atau Sakit');
        Livewire::test(AjukanIzinWali::class)->assertSee('Belum dapat mengajukan');
    }

    public function test_status_dan_alasan_tolak_tampil_dan_hanya_diajukan_yang_dapat_dibatalkan(): void
    {
        $ditolak = app(AjukanIzin::class)->handle($this->wali, ['murid_id' => $this->aisyah->id, 'jenis' => 'izin', 'tanggal_mulai' => '2027-08-19', 'tanggal_selesai' => '2027-08-19', 'keterangan' => 'acara']);
        app(ProsesPengajuanIzin::class)->tolak($this->waliKelas, $ditolak, 'Tanggal itu ada ujian');
        $menunggu = app(AjukanIzin::class)->handle($this->wali, ['murid_id' => $this->aisyah->id, 'jenis' => 'sakit', 'tanggal_mulai' => '2027-08-23', 'tanggal_selesai' => '2027-08-23', 'keterangan' => 'flu']);

        Livewire::test(AbsensiWali::class)
            ->assertSee('Ditolak')->assertSee('Alasan ditolak: Tanggal itu ada ujian')->assertSee('Diajukan')
            ->call('batalkan', $menunggu->id)
            ->assertDispatched('toast');

        $this->assertSame(StatusPengajuanIzin::Dibatalkan, $menunggu->fresh()->status);

        Livewire::test(AbsensiWali::class)->call('batalkan', $ditolak->id)->assertDispatched('toast', jenis: 'galat');
        $this->assertSame(StatusPengajuanIzin::Ditolak, $ditolak->fresh()->status);
    }

    public function test_wali_lain_tidak_dapat_membatalkan_pengajuan_bukan_anaknya(): void
    {
        $pengajuan = app(AjukanIzin::class)->handle($this->wali, ['murid_id' => $this->aisyah->id, 'jenis' => 'sakit', 'tanggal_mulai' => '2027-08-19', 'tanggal_selesai' => '2027-08-19', 'keterangan' => 'flu']);
        $lain = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->actingAs($lain);

        Livewire::test(AbsensiWali::class)->call('batalkan', $pengajuan->id)->assertNotFound();
        $this->assertSame(StatusPengajuanIzin::Diajukan, $pengajuan->fresh()->status);
    }

    public function test_calon_wali_dan_tamu_tidak_masuk_halaman_absensi(): void
    {
        auth()->logout();
        $this->get(route('portal.absensi'))->assertRedirect(route('login'));
        $this->get(route('portal.absensi.ajukan'))->assertRedirect(route('login'));
    }

    public function test_beranda_wali_menampilkan_kartu_kehadiran_bulan_ini(): void
    {
        $this->simpan('2027-08-17', 'alpa');

        Livewire::test(BerandaWali::class)->assertSeeHtml('data-kartu="kehadiran"')->assertSee('Kehadiran Agustus')->assertSee('1 alpa');
        $this->get(route('portal.beranda'))->assertOk()->assertSee(route('portal.absensi'), false);
    }
}
