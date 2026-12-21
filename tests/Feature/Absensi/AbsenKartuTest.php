<?php

namespace Tests\Feature\Absensi;

use App\Actions\Absensi\CatatAbsenKartu;
use App\Actions\Absensi\CatatAbsenPegawai;
use App\Actions\Absensi\MintaPendaftaranKartu;
use App\Actions\Absensi\SimpanPerangkatAbsen;
use App\Actions\Sistem\AturPeranAkun;
use App\Actions\Sistem\AturWajibAbsen;
use App\Actions\Sistem\DaftarkanKartuPegawai;
use App\Actions\Sistem\HubungkanAkunPegawai;
use App\Actions\Sistem\SimpanPeran;
use App\Enums\Absensi\AlasanTolakKartu;
use App\Enums\Absensi\MetodeAbsen;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\HariLibur;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Absensi\PerangkatAbsen;
use App\Models\Absensi\TitikAbsen;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Pegawai;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Models\Sistem\Peran;
use App\Support\Absensi\HasilAbsenKartu;
use App\Support\Absensi\NomorKartu;
use App\Support\Absensi\PendaftaranKartu;
use App\Support\Pengaturan;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Tests\Support\DataPegawaiUji;
use Tests\TestCase;

/**
 * Absensi kartu NFC (Task 13.2, alur 10): nomor kartu, perangkat absensi, tap Masuk dan Pulang, dan pendaftaran kartu
 * lewat HP absensi. Waktu uji: Rabu 18/08/2027 pukul 06.55.40, jam kerja bawaan 07.00 sampai 12.00.
 */
class AbsenKartuTest extends TestCase
{
    use DataPegawaiUji;
    use RefreshDatabase;

    private const KARTU_GURU = '04:A2:B3:C4:D5:E6:F7';

    private Akun $admin;

    private Akun $guru;

    private Pegawai $pegawaiGuru;

    private TitikAbsen $titik;

    private PerangkatAbsen $perangkat;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-18 06:55:40');
        RateLimiter::clear('absen-kartu:1');
        $this->admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->titik = TitikAbsen::query()->create(['nama' => 'Gerbang', 'lintang' => -6.3629569, 'bujur' => 107.378227, 'radius' => 20]);
        $this->guru = $this->buatPegawai('Ani Lestari');
        $this->pegawaiGuru = Pegawai::query()->create(['akun_id' => $this->guru->id, 'jenis_kelamin' => 'P', 'jabatan' => 'Guru Kelas']);
        $this->pegawaiGuru->forceFill(['kartu_nfc' => NomorKartu::normalkan(self::KARTU_GURU)])->save();
        $this->perangkat = $this->buatPerangkat('HP Pintu Depan');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Membuat akun perangkat (peran buatan yang hanya memegang izin layar kartu) beserta perangkatnya.
     */
    private function buatPerangkat(string $nama): PerangkatAbsen
    {
        $peran = Peran::query()->where('nama', 'Layar Kartu')->first()
            ?? app(SimpanPeran::class)->handle($this->admin, null, 'Layar Kartu', ['absensi_pegawai.layar_kartu']);
        $akun = Akun::factory()->create(['nama' => $nama, 'wajib_absen' => false]);
        $akun->peran()->attach($peran->id);

        return app(SimpanPerangkatAbsen::class)->handle($this->admin, ['nama' => $nama, 'akun_id' => $akun->id, 'titik_absen_id' => $this->titik->id, 'aktif' => true]);
    }

    private function tap(?string $nomor = self::KARTU_GURU, ?PerangkatAbsen $perangkat = null): HasilAbsenKartu
    {
        return app(CatatAbsenKartu::class)->handle(($perangkat ?? $this->perangkat)->akun->fresh(), (string) $nomor);
    }

    private function atur(KunciPengaturan $kunci, mixed $nilai): void
    {
        BarisPengaturan::query()->updateOrCreate(['kunci' => $kunci->value], ['nilai' => $nilai]);
        app(Pengaturan::class)->lupakan();
    }

    public function test_nomor_kartu_dinormalkan_dan_diperiksa(): void
    {
        $this->assertSame('04A2B3C4', NomorKartu::normalkan(' 04:a2-b3 c4 '));
        $this->assertTrue(NomorKartu::sah('04A2B3C4'));
        $this->assertFalse(NomorKartu::sah('04A2B3C'));
        $this->assertFalse(NomorKartu::sah('ZZZZZZZZ'));
        $this->assertFalse(NomorKartu::sah(str_repeat('A', 33)));
        $this->assertSame('E6F7', NomorKartu::akhiran('04A2B3C4D5E6F7'));
        $this->assertSame('Terdaftar (…E6F7)', $this->pegawaiGuru->fresh()->kartuRingkas());
        $this->assertSame('Belum ada', (new Pegawai)->kartuRingkas());
    }

    public function test_tap_pertama_mencatat_masuk_tepat_waktu_lewat_kartu(): void
    {
        $hasil = $this->tap();

        $this->assertSame(HasilAbsenKartu::MASUK, $hasil->hasil);
        $this->assertSame(['Tepat waktu'], $hasil->lencana);
        $this->assertStringContainsString('Selamat pagi, Bu Ani', $hasil->suara);

        $catatan = AbsensiPegawai::query()->where('akun_id', $this->guru->id)->firstOrFail();
        $this->assertSame('06:55:00', $catatan->jam_masuk);
        $this->assertSame(MetodeAbsen::Kartu, $catatan->metode_masuk);
        $this->assertSame($this->titik->id, $catatan->titik_masuk_id);
        $this->assertNull($catatan->jarak_masuk);
        $this->assertSame('07:00:00', $catatan->jam_masuk_resmi);

        $log = LogAktivitas::query()->where('aksi', 'absensi_pegawai.masuk')->firstOrFail();
        $this->assertSame($this->perangkat->akun_id, $log->akun_id);
        $this->assertStringContainsString('lewat kartu di HP Pintu Depan', $log->keterangan);
    }

    public function test_masuk_terlambat_menyebut_menit_keterlambatan(): void
    {
        // Lewat toleransi 15 menit; menitnya dihitung dari jam resmi 07.00 (keputusan 102).
        Carbon::setTestNow('2027-08-18 07:20:00');

        $hasil = $this->tap();

        $this->assertSame(['Terlambat 20 menit'], $hasil->lencana);
    }

    public function test_tap_kedua_dalam_jeda_ditolak_dan_sesudahnya_menjadi_pulang(): void
    {
        $this->tap();

        Carbon::setTestNow('2027-08-18 06:58:00');
        $ditolak = $this->tap();
        $this->assertSame(HasilAbsenKartu::DITOLAK, $ditolak->hasil);
        $this->assertSame(AlasanTolakKartu::SudahMasuk, $ditolak->alasan);
        $this->assertStringContainsString('Sudah absen Masuk pukul 06.55', $ditolak->pesan);
        $this->assertStringContainsString('Pulang dapat dicatat mulai 07.25', (string) $ditolak->keteranganTambahan);

        Carbon::setTestNow('2027-08-18 12:05:00');
        $pulang = $this->tap();
        $this->assertSame(HasilAbsenKartu::PULANG, $pulang->hasil);
        $this->assertContains('Lama bekerja 5 jam 10 menit', $pulang->lencana);

        $catatan = AbsensiPegawai::query()->firstOrFail();
        $this->assertSame('12:05:00', $catatan->jam_pulang);
        $this->assertSame(MetodeAbsen::Kartu, $catatan->metode_pulang);

        $lagi = $this->tap();
        $this->assertSame(AlasanTolakKartu::SudahPulang, $lagi->alasan);
        $this->assertSame(1, AbsensiPegawai::query()->count());
    }

    public function test_pulang_cepat_dan_jeda_dapat_diatur(): void
    {
        $this->atur(KunciPengaturan::JedaTapKartu, 2);
        $this->tap();

        Carbon::setTestNow('2027-08-18 07:00:00');
        $hasil = $this->tap();

        $this->assertSame(HasilAbsenKartu::PULANG, $hasil->hasil);
        $this->assertContains('Pulang cepat 300 menit', $hasil->lencana);
    }

    public function test_kartu_tidak_dikenal_ditolak_tanpa_nama_dan_tanpa_catatan(): void
    {
        $hasil = $this->tap('04:00:00:00:00:00:99');

        $this->assertSame(AlasanTolakKartu::KartuTidakDikenal, $hasil->alasan);
        $this->assertSame('Absen ditolak', $hasil->judul());
        $this->assertNull($hasil->nama);
        $this->assertSame(0, AbsensiPegawai::query()->count());
        $this->assertSame(0, LogAktivitas::query()->where('aksi', 'like', 'absensi_pegawai.%')->count());

        $this->assertSame(AlasanTolakKartu::KartuTidakDikenal, $this->tap('xyz')->alasan);
    }

    public function test_kartu_asing_berulang_kena_batas_laju(): void
    {
        for ($i = 0; $i < CatatAbsenKartu::BATAS_ASING_PER_MENIT; $i++) {
            $this->assertSame(AlasanTolakKartu::KartuTidakDikenal, $this->tap('04AAAAAAAA'.$i)->alasan);
        }

        $hasil = $this->tap();

        $this->assertSame(AlasanTolakKartu::TerlaluBanyakTap, $hasil->alasan);
        $this->assertStringContainsString('Terlalu banyak tap', $hasil->pesan);
        $this->assertSame(0, AbsensiPegawai::query()->count());
    }

    public function test_pegawai_yang_tidak_wajib_absen_atau_akun_nonaktif_ditolak(): void
    {
        $this->guru->forceFill(['wajib_absen' => false])->save();
        $hasil = $this->tap();
        $this->assertSame(AlasanTolakKartu::TidakWajibAbsen, $hasil->alasan);

        $this->guru->forceFill(['wajib_absen' => true, 'status' => Akun::STATUS_NONAKTIF])->save();
        $hasil = $this->tap();
        $this->assertSame(AlasanTolakKartu::TidakWajibAbsen, $hasil->alasan);
        $this->assertSame(0, AbsensiPegawai::query()->count());
    }

    public function test_akhir_pekan_dan_hari_libur_pegawai_ditolak_tetapi_hari_libur_murid_tidak(): void
    {
        Carbon::setTestNow('2027-08-21 07:00:00');
        $hasil = $this->tap();
        $this->assertSame(AlasanTolakKartu::BukanHariKerja, $hasil->alasan);

        Carbon::setTestNow('2027-08-18 07:00:00');
        HariLibur::query()->create(['tanggal_mulai' => '2027-08-18', 'tanggal_selesai' => '2027-08-18', 'keterangan' => 'Libur Nasional', 'pegawai_tetap_masuk' => false, 'dibuat_oleh_id' => $this->admin->id]);
        $hasil = $this->tap();
        $this->assertSame(AlasanTolakKartu::BukanHariKerja, $hasil->alasan);
        $this->assertSame(0, AbsensiPegawai::query()->count());

        HariLibur::query()->update(['pegawai_tetap_masuk' => true]);
        $this->assertSame(HasilAbsenKartu::MASUK, $this->tap()->hasil);
    }

    public function test_pegawai_yang_hari_ini_tercatat_izin_tidak_dapat_tap(): void
    {
        $jenis = JenisKetidakhadiran::query()->firstOrCreate(['nama' => 'Sakit'], ['urutan' => 1]);
        AbsensiPegawai::query()->create(['akun_id' => $this->guru->id, 'tanggal' => '2027-08-18', 'jenis_ketidakhadiran_id' => $jenis->id]);

        $hasil = $this->tap();

        $this->assertSame(AlasanTolakKartu::TidakHadirKeterangan, $hasil->alasan);
        $this->assertStringContainsString('sakit', $hasil->pesan);
        $this->assertNull(AbsensiPegawai::query()->firstOrFail()->jam_masuk);
    }

    public function test_hanya_akun_perangkat_aktif_yang_boleh_memakai_jalur_kartu(): void
    {
        foreach ([$this->admin, $this->guru] as $akun) {
            try {
                app(CatatAbsenKartu::class)->handle($akun, self::KARTU_GURU);
                $this->fail('Seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->perangkat->update(['aktif' => false]);
        $this->expectException(AuthorizationException::class);
        $this->tap();
    }

    public function test_titik_nonaktif_menghentikan_perangkat(): void
    {
        $this->titik->update(['aktif' => false]);

        $this->expectException(AuthorizationException::class);
        $this->tap();
    }

    public function test_dua_jalur_memakai_satu_baris_dan_metode_per_arah(): void
    {
        $this->atur(KunciPengaturan::AbsenPonselAktif, true);
        app(CatatAbsenPegawai::class)->handle($this->guru, 'masuk', $this->titik->lintang, $this->titik->bujur, 5);

        Carbon::setTestNow('2027-08-18 12:05:00');
        $this->tap();

        $catatan = AbsensiPegawai::query()->sole();
        $this->assertSame(MetodeAbsen::Ponsel, $catatan->metode_masuk);
        $this->assertSame(MetodeAbsen::Kartu, $catatan->metode_pulang);
    }

    public function test_saklar_ponsel_mati_menolak_absen_ponsel_di_server(): void
    {
        $this->assertFalse((bool) app(Pengaturan::class)->ambil(KunciPengaturan::AbsenPonselAktif));

        try {
            app(CatatAbsenPegawai::class)->handle($this->guru, 'masuk', $this->titik->lintang, $this->titik->bujur, 5);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Tempelkan kartu di HP absensi', $e->getMessage());
        }

        $this->assertSame(0, AbsensiPegawai::query()->count());
        $this->assertSame(HasilAbsenKartu::MASUK, $this->tap()->hasil);
    }

    public function test_daftarkan_kartu_izin_nomor_ganda_menimpa_dan_hapus(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create();
        $bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $rekan = $this->buatPegawai('Budi Santoso');
        $pegawaiRekan = Pegawai::query()->create(['akun_id' => $rekan->id]);
        $daftarkan = app(DaftarkanKartuPegawai::class);

        foreach ([$operator, $kepala, $this->admin] as $pelaku) {
            $daftarkan->handle($pelaku, $pegawaiRekan, '04 11 22 33 44 55 66');
            $this->assertSame('04112233445566', $pegawaiRekan->fresh()->kartu_nfc);
        }

        foreach ([$bendahara, $this->guru] as $pelaku) {
            try {
                $daftarkan->handle($pelaku, $pegawaiRekan, '04AA11BB22CC');
                $this->fail('Seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->assertNotSame('04AA11BB22CC', $pegawaiRekan->fresh()->kartu_nfc);
            }
        }

        try {
            $daftarkan->handle($operator, $pegawaiRekan, self::KARTU_GURU);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Ani Lestari', $e->getMessage());
        }

        $daftarkan->handle($operator, $pegawaiRekan, '04AA11BB22CC');
        $this->assertSame('04AA11BB22CC', $pegawaiRekan->fresh()->kartu_nfc);

        $log = LogAktivitas::query()->where('aksi', 'pegawai.kartu')->latest('id')->firstOrFail();
        $this->assertStringNotContainsString('04AA11BB22CC', json_encode([$log->keterangan, $log->nilai_lama, $log->nilai_baru]));
        $this->assertStringContainsString('22CC', json_encode([$log->nilai_baru]));

        $daftarkan->handle($operator, $pegawaiRekan, null);
        $this->assertNull($pegawaiRekan->fresh()->kartu_nfc);
        $this->assertSame(AlasanTolakKartu::KartuTidakDikenal, $this->tap('04AA11BB22CC')->alasan);
    }

    public function test_pegawai_tanpa_akun_tidak_dapat_didaftarkan_kartu(): void
    {
        $tanpaAkun = Pegawai::query()->create(['nama' => 'Tanpa Akun']);

        $this->expectException(ValidationException::class);
        app(DaftarkanKartuPegawai::class)->handle($this->admin, $tanpaAkun, '04112233445566');
    }

    public function test_pendaftaran_lewat_perangkat_mendaftarkan_kartu_pertama_tanpa_absen(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $rekan = $this->buatPegawai('Budi Santoso');
        $pegawaiRekan = Pegawai::query()->create(['akun_id' => $rekan->id, 'jenis_kelamin' => 'L']);
        $pendaftaran = app(PendaftaranKartu::class);

        try {
            app(MintaPendaftaranKartu::class)->handle($operator, $pegawaiRekan, $this->perangkat);
            $this->fail('Layar belum terbuka, seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('layarnya sedang tidak terbuka', $e->getMessage());
        }

        $pendaftaran->denyut($this->perangkat);
        $token = app(MintaPendaftaranKartu::class)->handle($operator, $pegawaiRekan, $this->perangkat);
        $this->assertSame('menunggu', $pendaftaran->status($token)['status']);

        // Selama mode pendaftaran, kartu pegawai lain pun hanya didaftarkan, tidak mencatat absen.
        $hasil = $this->tap('04:77:88:99:AA:BB:CC');

        $this->assertSame(HasilAbsenKartu::TERDAFTAR, $hasil->hasil);
        $this->assertSame('04778899AABBCC', $pegawaiRekan->fresh()->kartu_nfc);
        $this->assertSame(0, AbsensiPegawai::query()->count());
        $this->assertSame('berhasil', $pendaftaran->status($token)['status']);
        $this->assertNull($pendaftaran->aktifUntuk($this->perangkat));
        $this->assertSame(HasilAbsenKartu::MASUK, $this->tap()->hasil);
    }

    public function test_pendaftaran_gagal_bila_kartu_dipakai_atau_izin_pemohon_dicabut(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $rekan = $this->buatPegawai('Budi Santoso');
        $pegawaiRekan = Pegawai::query()->create(['akun_id' => $rekan->id]);
        $pendaftaran = app(PendaftaranKartu::class);
        $pendaftaran->denyut($this->perangkat);

        $token = app(MintaPendaftaranKartu::class)->handle($operator, $pegawaiRekan, $this->perangkat);
        $hasil = $this->tap(self::KARTU_GURU);
        $this->assertSame(AlasanTolakKartu::NomorGanda, $hasil->alasan);
        // Penolakan saat mendaftarkan kartu tidak disebut "Absen ditolak" (catatan 159).
        $this->assertSame('Pendaftaran gagal', $hasil->judul());
        $status = $pendaftaran->status($token);
        $this->assertSame('gagal', $status['status']);
        $this->assertStringContainsString('Ani Lestari', $status['pesan']);
        $this->assertNull($pegawaiRekan->fresh()->kartu_nfc);

        $token = app(MintaPendaftaranKartu::class)->handle($operator, $pegawaiRekan, $this->perangkat);
        $operator->peran()->detach();
        $hasil = $this->tap('04:77:88:99:AA:BB:CC');
        $this->assertSame(AlasanTolakKartu::PendaftaranGagal, $hasil->alasan);
        $this->assertSame('Pendaftaran gagal', $hasil->toArray()['judul']);
        $this->assertSame('gagal', $pendaftaran->status($token)['status']);
        $this->assertNull($pegawaiRekan->fresh()->kartu_nfc);
    }

    public function test_permintaan_pendaftaran_habis_setelah_sembilan_puluh_detik_dan_dapat_dibatalkan(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $rekan = $this->buatPegawai('Budi Santoso');
        $pegawaiRekan = Pegawai::query()->create(['akun_id' => $rekan->id]);
        $pendaftaran = app(PendaftaranKartu::class);
        $pendaftaran->denyut($this->perangkat);

        $token = app(MintaPendaftaranKartu::class)->handle($operator, $pegawaiRekan, $this->perangkat);
        Carbon::setTestNow(now()->addSeconds(PendaftaranKartu::LAMA_PERMINTAAN + 1));
        $this->assertSame('habis', $pendaftaran->status($token)['status']);
        $this->assertSame(HasilAbsenKartu::MASUK, $this->tap()->hasil);

        Carbon::setTestNow('2027-08-18 06:55:40');
        $pendaftaran->denyut($this->perangkat);
        $token = app(MintaPendaftaranKartu::class)->handle($operator, $pegawaiRekan, $this->perangkat);
        app(MintaPendaftaranKartu::class)->batalkan($operator, $token);
        $this->assertNull($pendaftaran->aktifUntuk($this->perangkat));
    }

    public function test_perangkat_hanya_boleh_akun_khusus_yang_tidak_berizin_lebih(): void
    {
        $simpan = app(SimpanPerangkatAbsen::class);
        $data = fn (Akun $akun, string $nama): array => ['nama' => $nama, 'akun_id' => $akun->id, 'titik_absen_id' => $this->titik->id, 'aktif' => true];

        // Akun pegawai, akun wajib absen, dan akun berperan Operator ditolak.
        foreach ([$this->guru, Akun::factory()->berperan(PeranBawaan::Operator)->create(), Akun::factory()->berperan(PeranBawaan::Admin)->create()] as $nomor => $akun) {
            try {
                $simpan->handle($this->admin, $data($akun, "Percobaan {$nomor}"));
                $this->fail('Seharusnya ditolak.');
            } catch (ValidationException) {
                $this->assertSame(1, PerangkatAbsen::query()->count());
            }
        }

        // Nama dan akun harus unik, dan hanya pemegang absensi_pegawai.atur yang boleh.
        $this->expectException(AuthorizationException::class);
        $simpan->handle(Akun::factory()->berperan(PeranBawaan::Operator)->create(), $data(Akun::factory()->create(), 'Lain'));
    }

    public function test_penjaga_sebaliknya_akun_perangkat_tidak_dapat_diubah_menjadi_pegawai(): void
    {
        $akunPerangkat = $this->perangkat->akun;
        $pegawai = Pegawai::query()->create(['nama' => 'Calon Pegawai']);

        try {
            app(HubungkanAkunPegawai::class)->handle($this->admin, $pegawai, $akunPerangkat);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertNull($pegawai->fresh()->akun_id);
        }

        try {
            app(AturWajibAbsen::class)->handle($akunPerangkat, true, $this->admin);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertFalse((bool) $akunPerangkat->fresh()->wajib_absen);
        }

        $this->expectException(ValidationException::class);
        app(AturPeranAkun::class)->handle($this->admin, $akunPerangkat, [Peran::bawaan(PeranBawaan::Operator)->id]);
    }

    /**
     * Regresi: memeriksa beberapa peran sekaligus untuk akun perangkat tidak boleh memicu lazy loading izin peran
     * (Laravel hanya menandai lazy loading bila model dimuat bersama model lain dalam satu koleksi).
     */
    public function test_peran_akun_perangkat_diperiksa_tanpa_lazy_loading(): void
    {
        $akunPerangkat = $this->perangkat->akun;
        $idPeran = [Peran::bawaan(PeranBawaan::Operator)->id, Peran::bawaan(PeranBawaan::Guru)->id];

        try {
            app(AturPeranAkun::class)->handle($this->admin, $akunPerangkat, $idPeran);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('peran', $e->errors());
        }

        // Jalur SimpanPerangkatAbsen: akun dengan dua peran berizin lebih ditolak dengan pesan validasi, bukan error.
        $akunLain = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $akunLain->peran()->attach(Peran::bawaan(PeranBawaan::Guru)->id);

        $this->expectException(ValidationException::class);
        app(SimpanPerangkatAbsen::class)->handle($this->admin, ['nama' => 'Lain', 'akun_id' => $akunLain->id, 'titik_absen_id' => $this->titik->id, 'aktif' => true]);
    }

    public function test_akun_perangkat_diingat_selama_setahun_dan_akun_biasa_tidak(): void
    {
        $this->assertSame(365 * 24 * 60, $this->perangkat->akun->lamaIngatSaya());
        $this->assertNotSame(365 * 24 * 60, $this->guru->lamaIngatSaya());
    }

    public function test_kepala_ra_memegang_izin_pegawai_kelola_dan_operator_tetap(): void
    {
        $this->assertTrue(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create()->punyaIzin(Izin::PegawaiKelola));
        $this->assertTrue(Akun::factory()->berperan(PeranBawaan::Operator)->create()->punyaIzin(Izin::PegawaiKelola));
        $this->assertFalse($this->guru->punyaIzin(Izin::PegawaiKelola));
        $this->assertContains(Izin::PegawaiKelola, Peran::bawaan(PeranBawaan::KepalaRa)->daftarIzin());
    }

    public function test_nomor_kartu_tidak_ikut_ekspor(): void
    {
        $this->assertNotContains('kartu_nfc', Pegawai::KOLOM_ISIAN);
        $this->assertStringNotContainsString('kartu_nfc', json_encode($this->pegawaiGuru->fresh()->ringkasan()));
        $this->assertSame('Belum ada', Cache::get('tidak-ada', 'Belum ada'));
    }
}
