<?php

namespace Tests\Feature\Absensi;

use App\Enums\Absensi\StatusAbsensi;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Absensi\AbsenSaya;
use App\Filament\Pages\Absensi\AbsensiBelumDiisi;
use App\Filament\Pages\Absensi\RekapPegawaiBulanan;
use App\Filament\Resources\Absensi\HariLibur\Pages\ManageHariLibur;
use App\Models\Absensi\AbsensiKelas;
use App\Models\Absensi\AbsensiMurid;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\HariLibur;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Sistem\Akun;
use App\Support\Absensi\RekapAbsensi;
use App\Support\Kalender\BulanKalender;
use App\Support\Kalender\KalenderAnak;
use App\Support\Kalender\KalenderBelumDiisi;
use App\Support\Kalender\KalenderLibur;
use App\Support\Kalender\KalenderPegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPegawaiUji;
use Tests\TestCase;

/**
 * Kalender bulanan (Task 14.19): bulan, penyusun data tiap pemakaian, jumlah kueri, halaman, dan batas izin.
 * Waktu uji: Jumat 20/08/2027, semester Ganjil 2027/2028. Hari kerja 16 sampai 20 Agustus Senin sampai Jumat.
 */
class KalenderBulanTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataPegawaiUji;
    use RefreshDatabase;

    private Akun $guru;

    private Akun $operator;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-20 15:00:00');
        $this->guru = $this->buatPegawai('Bu Guru', sejak: '2027-08-16');
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create(['nama' => 'Operator']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function libur(string $mulai, string $selesai, string $nama, bool $pegawaiMasuk = false): HariLibur
    {
        return HariLibur::query()->create(['tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai, 'keterangan' => $nama, 'pegawai_tetap_masuk' => $pegawaiMasuk, 'dibuat_oleh_id' => $this->operator->id]);
    }

    private function catat(string $tanggal, ?string $masuk, ?string $pulang = null, ?JenisKetidakhadiran $jenis = null): AbsensiPegawai
    {
        return AbsensiPegawai::query()->create([
            'akun_id' => $this->guru->id, 'tanggal' => $tanggal, 'jam_masuk' => $masuk, 'jam_pulang' => $pulang,
            'jam_masuk_resmi' => '07:00:00', 'jam_pulang_resmi' => '12:00:00', 'jenis_ketidakhadiran_id' => $jenis?->id,
        ]);
    }

    /**
     * Jumlah kueri yang dijalankan blok `$kerja`.
     */
    private function hitungKueri(callable $kerja): int
    {
        // Pemanasan: bacaan pengaturan pertama menambah satu kueri yang bukan milik kalender.
        $kerja();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $kerja();
        $jumlah = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $jumlah;
    }

    public function test_bulan_dibersihkan_dan_digeser_dalam_batas(): void
    {
        $this->assertSame('2027-08-01', BulanKalender::awal('2027-08')->toDateString());
        $this->assertSame('2027-08-01', BulanKalender::awal('ngawur')->toDateString(), 'Teks bukan bulan menjadi bulan ini.');
        $this->assertSame('2027-08-01', BulanKalender::awal('2027-13')->toDateString());
        $this->assertSame('2027-08-01', BulanKalender::awal('1850-01')->toDateString(), 'Tahun di luar batas menjadi bulan ini.');
        $this->assertSame('2027-09', BulanKalender::geser('2027-08', 1));
        $this->assertSame('2027-07', BulanKalender::geser('2027-08', -1));
        $this->assertSame('2027-08', BulanKalender::geser('2026-01', 0), 'Arah 0 berarti bulan ini.');
        $this->assertSame('2027-08', BulanKalender::geser('2027-08', 1, maks: '2027-08'), 'Dipotong ke bulan paling akhir.');
        $this->assertSame('2027-08', BulanKalender::geser('2027-08', -1, min: '2027-08'));
        $this->assertSame('2028-01', BulanKalender::geser('2027-12', 5), 'Arah dibatasi satu bulan.');
    }

    public function test_kalender_libur_membuat_pita_dan_membatasi_klik(): void
    {
        $this->libur('2027-08-24', '2027-08-26', 'Libur Mauludan');
        $this->libur('2027-08-30', '2027-09-02', 'Libur Murid', pegawaiMasuk: true);

        $boleh = app(KalenderLibur::class)->susun(Carbon::parse('2027-08-01'), bisaTambah: true);
        $lihat = app(KalenderLibur::class)->susun(Carbon::parse('2027-08-01'), bisaTambah: false);

        $this->assertCount(31, $boleh['sel']);
        $this->assertTrue($boleh['sel']['2027-08-10']->klik, 'Tanggal kosong dapat diklik bagi yang boleh menambah.');
        $this->assertFalse($lihat['sel']['2027-08-10']->klik);
        $this->assertTrue($lihat['sel']['2027-08-25']->klik, 'Pita libur selalu dapat dilihat.');
        $pita = $boleh['sel']['2027-08-24']->pita;
        $this->assertTrue($pita['mulai']);
        $this->assertFalse($pita['selesai']);
        $this->assertTrue($pita['tampil']);
        $this->assertTrue($boleh['sel']['2027-08-26']->pita['selesai']);
        $this->assertFalse($boleh['sel']['2027-08-25']->pita['tampil'], 'Nama hanya di hari pertama dan awal pekan.');
        $this->assertTrue($boleh['sel']['2027-08-30']->pita['pegawai']);
        $this->assertSame('Libur Mauludan', $boleh['ket']['2027-08-25']['libur']->keterangan);
        $this->assertNull($boleh['ket']['2027-08-10']['libur']);
        // Libur yang melewati akhir bulan tetap tampil di bulan berikutnya.
        $this->assertSame('Libur Murid', app(KalenderLibur::class)->susun(Carbon::parse('2027-09-01'), true)['sel']['2027-09-01']->pita['nama']);
    }

    public function test_kalender_libur_satu_kueri_berapa_pun_jumlah_liburnya(): void
    {
        $sedikit = $this->hitungKueri(fn () => app(KalenderLibur::class)->susun(Carbon::parse('2027-08-01'), true));

        foreach (range(2, 20) as $hari) {
            $this->libur('2027-08-'.str_pad((string) $hari, 2, '0', STR_PAD_LEFT), '2027-08-'.str_pad((string) $hari, 2, '0', STR_PAD_LEFT), 'Libur '.$hari);
        }

        $banyak = $this->hitungKueri(fn () => app(KalenderLibur::class)->susun(Carbon::parse('2027-08-01'), true));

        $this->assertSame(1, $sedikit);
        $this->assertSame($sedikit, $banyak);
    }

    public function test_halaman_hari_libur_menampilkan_kalender_dan_tab_daftar(): void
    {
        $libur = $this->libur('2027-08-24', '2027-08-25', 'Libur Mauludan');
        $this->actingAs($this->operator);

        Livewire::test(ManageHariLibur::class)
            ->assertOk()
            ->assertSet('tampilan', 'kalender')
            ->assertSee('Agustus 2027')
            ->assertSee('Libur Mauludan')
            ->assertSee('Tambah libur di tanggal ini')
            ->set('tampilan', 'daftar')
            ->assertCanSeeTableRecords([$libur])
            ->assertDontSee('Tambah libur di tanggal ini')
            ->set('tampilan', 'ngawur')
            ->assertSee('Agustus 2027', 'Nilai tampilan yang aneh menjadi kalender.');
    }

    public function test_klik_tanggal_membuka_tambah_dengan_tanggal_terisi(): void
    {
        $this->actingAs($this->operator);

        Livewire::test(ManageHariLibur::class)
            ->mountAction('create', ['tanggal' => '2027-08-24'])
            ->assertSchemaStateSet(['tanggal_mulai' => '2027-08-24', 'tanggal_selesai' => '2027-08-24'])
            ->unmountAction()
            ->mountAction('create', ['tanggal' => 'ngawur'])
            ->assertSchemaStateSet(['tanggal_mulai' => null, 'tanggal_selesai' => null])
            ->unmountAction()
            ->mountAction('create', ['tanggal' => '2027-02-30'])
            ->assertSchemaStateSet(['tanggal_mulai' => null]);
    }

    public function test_geser_bulan_hanya_untuk_properti_yang_diizinkan(): void
    {
        $this->actingAs($this->operator);

        Livewire::test(ManageHariLibur::class)
            ->call('geserBulan', 1)
            ->assertSet('bulanKalender', '2027-09')
            ->assertSee('September 2027')
            ->call('geserBulan', -1)
            ->call('geserBulan', -1)
            ->assertSet('bulanKalender', '2027-07')
            ->call('geserBulan', 0)
            ->assertSet('bulanKalender', '2027-08')
            ->call('geserBulan', 1, 'tampilan')
            ->assertSet('tampilan', 'kalender')
            ->set('bulanKalender', 'ngawur')
            ->assertSee('Agustus 2027');
    }

    public function test_kepala_ra_hanya_melihat_libur_tanpa_tombol_tambah(): void
    {
        $this->libur('2027-08-24', '2027-08-24', 'Libur Mauludan');
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());

        Livewire::test(ManageHariLibur::class)
            ->assertOk()
            ->assertSee('Libur Mauludan')
            ->assertDontSee('Tambah libur di tanggal ini')
            ->assertDontSee('Tambah Hari Libur')
            ->assertDontSee('lucide-pencil');
    }

    public function test_belum_diisi_satu_bulan_hanya_kelas_yang_boleh_dilihat(): void
    {
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $kelasA = $this->buatKelas($tahun, 'A1');
        $kelasB = $this->buatKelas($tahun, 'B1');
        $wali = $this->buatGuru('Bu Wali');
        $this->buatPenugasan($kelasA, $wali, JenisPenugasan::WaliKelas, '2027-07-12');
        $this->tempatkan($this->buatMurid(['nama_lengkap' => 'Aisyah']), $kelasA, '2027-07-12');
        $this->tempatkan($this->buatMurid(['nama_lengkap' => 'Citra']), $kelasB, '2027-07-12');
        // Hari 16 sampai 18 Agustus: kelas A sudah diisi pada 16, selebihnya belum.
        AbsensiKelas::query()->create(['kelas_id' => $kelasA->id, 'tanggal' => '2027-08-16', 'disimpan_oleh_id' => $wali->id]);

        $semua = app(KalenderBelumDiisi::class)->susun(Carbon::parse('2027-08-01'), [$kelasA->id, $kelasB->id]);
        $sendiri = app(KalenderBelumDiisi::class)->susun(Carbon::parse('2027-08-01'), [$kelasA->id]);

        $this->assertSame('2', $semua['sel']['2027-08-17']->huruf);
        $this->assertSame('1', $semua['sel']['2027-08-16']->huruf, 'Hanya kelas B yang belum diisi pada 16 Agustus.');
        $this->assertFalse($semua['sel']['2027-08-21']->klik, 'Sabtu bukan hari efektif.');
        $this->assertFalse($semua['sel']['2027-08-23']->klik, 'Hari ke depan belum dihitung.');
        $this->assertSame(['B1'], array_map(fn ($k) => $k->nama, $semua['ket']['2027-08-16']['kelas']));
        $this->assertSame('1', $sendiri['sel']['2027-08-17']->huruf);
        $this->assertArrayNotHasKey('2027-08-16', $sendiri['ket']);
        $this->assertSame(['A1'], array_map(fn ($k) => $k->nama, $sendiri['ket']['2027-08-17']['kelas']));

        // Bulan lain dibatasi: Juli 2027 baru berisi hari efektif sejak semester dimulai, dan bulan depan kosong.
        $this->assertSame(0, app(KalenderBelumDiisi::class)->susun(Carbon::parse('2027-09-01'), [$kelasA->id])['jumlah']);

        $this->actingAs($wali);
        Livewire::test(AbsensiBelumDiisi::class)->assertSee('A1')->assertDontSee('B1')
            ->call('geserBulan', 1)->assertSet('bulanKalender', '2027-08', 'Tidak dapat melewati bulan ini.');
    }

    public function test_belum_diisi_jumlah_kueri_tetap(): void
    {
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $kelasA = $this->buatKelas($tahun, 'A1');
        $this->tempatkan($this->buatMurid(), $kelasA, '2027-07-12');
        $satu = $this->hitungKueri(fn () => app(KalenderBelumDiisi::class)->susun(Carbon::parse('2027-08-01'), [$kelasA->id]));

        foreach (range(2, 8) as $i) {
            $kelas = $this->buatKelas($tahun, 'K'.$i);
            $this->tempatkan($this->buatMurid(), $kelas, '2027-07-12');
        }

        $semuaKelas = DB::table('kelas')->pluck('id')->all();
        $banyak = $this->hitungKueri(fn () => app(KalenderBelumDiisi::class)->susun(Carbon::parse('2027-08-01'), $semuaKelas));

        $this->assertSame($satu, $banyak, 'Jumlah kueri tidak bertambah menurut banyak kelas.');
    }

    public function test_kalender_pegawai_status_huruf_tanda_dan_libur(): void
    {
        $sakit = JenisKetidakhadiran::query()->where('nama', 'Sakit')->firstOrFail();
        $cuti = JenisKetidakhadiran::query()->where('nama', 'Cuti melahirkan')->firstOrFail();
        $this->catat('2027-08-16', '07:40:00', '12:00:00');
        $this->catat('2027-08-17', null, null, $sakit);
        $this->catat('2027-08-18', null, null, $cuti);
        $this->catat('2027-08-20', '06:50:00');
        $this->libur('2027-08-19', '2027-08-19', 'HUT RI');
        $this->libur('2027-08-23', '2027-08-23', 'Libur Murid', pegawaiMasuk: true);

        $k = app(KalenderPegawai::class)->susun($this->guru, Carbon::parse('2027-08-01'));

        $this->assertSame(['H', 'hadir'], [$k['sel']['2027-08-16']->huruf, $k['sel']['2027-08-16']->warna]);
        $this->assertTrue($k['sel']['2027-08-16']->tanda, 'Terlambat 40 menit.');
        $this->assertSame(['S', 'info'], [$k['sel']['2027-08-17']->huruf, $k['sel']['2027-08-17']->warna]);
        $this->assertSame('C', $k['sel']['2027-08-18']->huruf);
        $this->assertSame(['L', 'libur'], [$k['sel']['2027-08-19']->huruf, $k['sel']['2027-08-19']->warna]);
        $this->assertSame('HUT RI', $k['ket']['2027-08-19']['libur']);
        $this->assertSame('H', $k['sel']['2027-08-20']->huruf, 'Hari ini yang sudah masuk tanpa pulang masih Hadir.');
        $this->assertFalse($k['sel']['2027-08-21']->klik, 'Sabtu kosong.');
        $this->assertFalse($k['sel']['2027-08-23']->klik, 'Libur murid dengan pegawai tetap masuk bukan libur pegawai.');
        $this->assertSame('Terlambat 40 menit', $k['ket']['2027-08-16']['tanda'][0]);
        $this->assertSame('07.40', $k['ket']['2027-08-16']['masuk']);
        $this->assertSame(['C' => 'Cuti melahirkan', 'S' => 'Sakit'], $k['jenis']);

        $legenda = KalenderPegawai::legenda($k['jenis']);
        $this->assertSame('Hadir', $legenda[0]['teks']);
        $this->assertContains('Sakit', array_column($legenda, 'teks'));
    }

    public function test_kalender_pegawai_jumlah_kueri_tetap(): void
    {
        $this->catat('2027-08-16', '06:55:00', '12:00:00');
        $sedikit = $this->hitungKueri(fn () => app(KalenderPegawai::class)->susun($this->guru, Carbon::parse('2027-08-01')));

        $this->catat('2027-08-17', '06:55:00', '12:00:00');
        $this->catat('2027-08-18', '06:55:00', '12:00:00');
        $this->catat('2027-08-19', '06:55:00', '12:00:00');
        $this->libur('2027-08-02', '2027-08-06', 'Libur');
        $banyak = $this->hitungKueri(fn () => app(KalenderPegawai::class)->susun($this->guru, Carbon::parse('2027-08-01')));

        $this->assertSame($sedikit, $banyak);
    }

    public function test_absen_saya_hanya_menampilkan_catatan_sendiri(): void
    {
        $lain = $this->buatPegawai('Bu Lain', sejak: '2027-08-16');
        AbsensiPegawai::query()->create(['akun_id' => $lain->id, 'tanggal' => '2027-08-16', 'jam_masuk' => '06:30:00', 'jam_pulang' => '12:00:00', 'jam_masuk_resmi' => '07:00:00', 'jam_pulang_resmi' => '12:00:00']);
        $this->catat('2027-08-17', '07:30:00', '12:00:00');
        $this->actingAs($this->guru);

        Livewire::test(AbsenSaya::class)
            ->assertOk()
            ->assertSee('Absensi Saya per Bulan')
            ->assertSee('Terlambat 30 menit')
            ->assertDontSee('06.30')
            ->call('geserBulan', 1)
            ->assertSet('bulanKalender', '2027-08', 'Tidak dapat melewati bulan ini.')
            ->call('geserBulan', -1)
            ->assertSee('Juli 2027');
    }

    public function test_rekap_membuka_kalender_per_pegawai_dengan_izin(): void
    {
        $this->catat('2027-08-16', '07:40:00', '12:00:00');
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());

        $halaman = Livewire::test(RekapPegawaiBulanan::class)->assertSee('Kalender')->mountAction('kalenderPegawai', ['pegawai' => $this->guru->id]);
        // Isi jendela dibaca langsung, karena jendela aksi dikirim Livewire sebagai bagian terpisah.
        $halamanInstance = $halaman->instance();
        $data = (new \ReflectionMethod($halamanInstance, 'dataRincian'))->invoke($halamanInstance, ['pegawai' => $this->guru->id]);
        $jendela = view('filament.absensi.kalender-pegawai', $data)->render();
        $halaman->assertActionMounted('kalenderPegawai');

        $this->assertStringContainsString('Terlambat 40 menit', $jendela);
        $this->assertStringContainsString('Agustus 2027', $jendela);

        $halaman->assertSet('bulanRincian', '2027-08')
            ->call('geserBulan', -1, 'bulanRincian')
            ->assertSet('bulanRincian', '2027-07')
            ->call('geserBulan', 1, 'bulanKalender')
            ->assertSet('bulanRincian', '2027-07', 'Properti di luar daftar diabaikan.');
    }

    public function test_kalender_per_pegawai_menolak_akun_bukan_pegawai_dan_tanpa_izin(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());
        $biasa = Akun::factory()->berperan(PeranBawaan::Guru)->create(['wajib_absen' => false]);

        Livewire::test(RekapPegawaiBulanan::class)->mountAction('kalenderPegawai', ['pegawai' => $biasa->id])->assertNotFound();
    }

    public function test_guru_tanpa_izin_tidak_membuka_rekap_pegawai(): void
    {
        $this->actingAs($this->guru);

        $this->get(RekapPegawaiBulanan::getUrl())->assertForbidden();
    }

    public function test_kalender_anak_status_per_hari_dan_libur(): void
    {
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $kelas = $this->buatKelas($tahun, 'A1');
        $guru = $this->buatGuru('Bu Wali');
        $anak = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $this->tempatkan($anak, $kelas, '2027-07-12');
        $this->libur('2027-08-19', '2027-08-19', 'HUT RI');

        foreach (['2027-08-16' => 'hadir', '2027-08-17' => 'sakit', '2027-08-18' => 'alpa'] as $tanggal => $status) {
            AbsensiKelas::query()->create(['kelas_id' => $kelas->id, 'tanggal' => $tanggal, 'disimpan_oleh_id' => $guru->id]);
            AbsensiMurid::query()->create(['murid_id' => $anak->id, 'kelas_id' => $kelas->id, 'tanggal' => $tanggal, 'status' => $status, 'keterangan' => $status === 'sakit' ? 'Demam' : null, 'diubah_oleh_id' => $guru->id]);
        }

        $k = app(KalenderAnak::class)->susun($anak, Carbon::parse('2027-08-01'));

        $this->assertSame('H', $k['sel']['2027-08-16']->huruf);
        $this->assertSame(['S', 'info'], [$k['sel']['2027-08-17']->huruf, $k['sel']['2027-08-17']->warna]);
        $this->assertSame('A', $k['sel']['2027-08-18']->huruf);
        $this->assertSame('L', $k['sel']['2027-08-19']->huruf);
        $this->assertSame('-', $k['sel']['2027-08-20']->huruf, 'Hari ini yang belum diisi guru.');
        $this->assertFalse($k['sel']['2027-08-23']->klik, 'Hari ke depan kosong.');
        $this->assertSame('Demam', $k['ket']['2027-08-17']['keterangan']);
        $this->assertSame(['hadir' => 1, 'sakit' => 1, 'izin' => 0, 'alpa' => 1, 'belum' => 11], $k['hitungan']);
        $hari = collect(app(RekapAbsensi::class)->hariMurid($anak, Carbon::parse('2027-08-01')))->keyBy(fn (array $h): string => $h['tanggal']->toDateString());
        $this->assertSame(StatusAbsensi::Sakit, $hari['2027-08-17']['status']);
        $this->assertNull($hari['2027-08-20']['status']);
        $this->assertArrayNotHasKey('2027-08-19', $hari->all());
    }

    public function test_kalender_anak_jumlah_kueri_tetap(): void
    {
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $kelas = $this->buatKelas($tahun, 'A1');
        $anak = $this->buatMurid();
        $this->tempatkan($anak, $kelas, '2027-07-12');
        $sedikit = $this->hitungKueri(fn () => app(KalenderAnak::class)->susun($anak, Carbon::parse('2027-08-01')));

        $guru = $this->buatGuru('Bu Wali');

        foreach (['2027-08-02', '2027-08-03', '2027-08-04', '2027-08-05', '2027-08-06'] as $tanggal) {
            AbsensiKelas::query()->create(['kelas_id' => $kelas->id, 'tanggal' => $tanggal, 'disimpan_oleh_id' => $guru->id]);
            AbsensiMurid::query()->create(['murid_id' => $anak->id, 'kelas_id' => $kelas->id, 'tanggal' => $tanggal, 'status' => 'hadir', 'diubah_oleh_id' => $guru->id]);
        }

        $this->assertSame($sedikit, $this->hitungKueri(fn () => app(KalenderAnak::class)->susun($anak, Carbon::parse('2027-08-01'))));
    }
}
