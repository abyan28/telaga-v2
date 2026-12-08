<?php

namespace Tests\Feature\Rapor;

use App\Actions\Rapor\SimpanPengukuran;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Rapor\IndeksAntropometri;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Rapor\PengukuranKelas;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\Semester;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Rapor\Pengukuran;
use App\Models\Rapor\StandarAntropometri;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Rapor\Antropometri;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Pengukuran tumbuh kembang dan standar antropometri (spec 7.6). Waktu uji: 18/08/2027, semester Ganjil 2027/2028.
 * Bima (laki-laki) lahir 18/08/2022 sehingga tepat 60 bulan pada hari uji; Citra (perempuan) lahir 01/03/2023.
 */
class PengukuranTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private TahunAjaran $tahun;

    private Kelas $kelas;

    private Akun $wali;

    private Akun $pendamping;

    private Murid $bima;

    private Murid $citra;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-18 09:00:00');
        $this->tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $this->kelas = $this->buatKelas($this->tahun, 'B1', 'B');
        $this->wali = $this->buatGuru('Bu Wali');
        $this->pendamping = $this->buatGuru('Bu Pendamping');
        $this->buatPenugasan($this->kelas, $this->wali, JenisPenugasan::WaliKelas, '2027-07-12');
        $this->buatPenugasan($this->kelas, $this->pendamping, JenisPenugasan::GuruPendamping, '2027-07-12');
        $this->bima = $this->buatMurid(['nama_lengkap' => 'Bima', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'tanggal_lahir' => '2022-08-18']);
        $this->citra = $this->buatMurid(['nama_lengkap' => 'Citra', 'jenis_kelamin' => JenisKelamin::Perempuan, 'tanggal_lahir' => '2023-03-01']);
        $this->tempatkan($this->bima, $this->kelas, '2027-07-12');
        $this->tempatkan($this->citra, $this->kelas, '2027-07-12');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Menyimpan pengukuran Bima, secara bawaan oleh wali kelas dengan ukuran normal.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function simpan(array $ubah = [], ?Akun $pelaku = null, ?Murid $murid = null, ?Kelas $kelas = null): Pengukuran
    {
        return app(SimpanPengukuran::class)->handle($pelaku ?? $this->wali, $murid ?? $this->bima, $kelas ?? $this->kelas, [
            'tanggal_ukur' => '2027-08-18',
            'tinggi_badan' => 110,
            'berat_badan' => 18.3,
            'lingkar_kepala' => 50.7,
            ...$ubah,
        ]);
    }

    /**
     * Satu baris tabel standar.
     */
    private function baris(string $indeks, string $jk, int $umur): StandarAntropometri
    {
        return StandarAntropometri::query()->where('indeks', $indeks)->where('jenis_kelamin', $jk)->where('umur_bulan', $umur)->firstOrFail();
    }

    // ---- Isi tabel standar ----

    public function test_jumlah_baris_standar_per_indeks_dan_jangkauan_umur(): void
    {
        foreach (['L', 'P'] as $jk) {
            $this->assertSame(229, StandarAntropometri::query()->where('indeks', 'tb_u')->where('jenis_kelamin', $jk)->count());
            $this->assertSame(121, StandarAntropometri::query()->where('indeks', 'bb_u')->where('jenis_kelamin', $jk)->count());
            $this->assertSame(61, StandarAntropometri::query()->where('indeks', 'lk_u')->where('jenis_kelamin', $jk)->count());
            $this->assertSame(228, (int) StandarAntropometri::query()->where('indeks', 'tb_u')->where('jenis_kelamin', $jk)->max('umur_bulan'));
            $this->assertSame(120, (int) StandarAntropometri::query()->where('indeks', 'bb_u')->where('jenis_kelamin', $jk)->max('umur_bulan'));
            $this->assertSame(60, (int) StandarAntropometri::query()->where('indeks', 'lk_u')->where('jenis_kelamin', $jk)->max('umur_bulan'));
        }

        $this->assertSame(822, StandarAntropometri::query()->count());
    }

    /**
     * Contoh baris dari tabel Permenkes 2/2020, WHO 2006, dan WHO 2007: −3 SD sampai +3 SD dan sumbernya.
     *
     * @return array<string, array{string, string, int, list<string>, string}>
     */
    public static function contohStandar(): array
    {
        return [
            'TB/U laki-laki 60 bulan (PMK Tabel TB/U 24–60)' => ['tb_u', 'L', 60, ['96.10', '100.70', '105.30', '110.00', '114.60', '119.20', '123.90'], 'PMK 2/2020'],
            'PB/U laki-laki 0 bulan' => ['tb_u', 'L', 0, ['44.20', '46.10', '48.00', '49.90', '51.80', '53.70', '55.60'], 'PMK 2/2020'],
            'TB/U perempuan 24 bulan memakai tabel tinggi' => ['tb_u', 'P', 24, ['76.00', '79.30', '82.50', '85.70', '88.90', '92.20', '95.40'], 'PMK 2/2020'],
            'BB/U perempuan 0 bulan' => ['bb_u', 'P', 0, ['2.00', '2.40', '2.80', '3.20', '3.70', '4.20', '4.80'], 'PMK 2/2020'],
            'BB/U laki-laki 60 bulan' => ['bb_u', 'L', 60, ['12.40', '14.10', '16.00', '18.30', '21.00', '24.20', '27.90'], 'PMK 2/2020'],
            'LK/U laki-laki 60 bulan' => ['lk_u', 'L', 60, ['46.30', '47.70', '49.20', '50.70', '52.20', '53.70', '55.20'], 'WHO 2006'],
            'TB/U laki-laki 61 bulan (WHO 2007)' => ['tb_u', 'L', 61, ['96.49', '101.08', '105.67', '110.27', '114.86', '119.45', '124.04'], 'WHO 2007'],
            'BB/U perempuan 120 bulan (WHO 2007)' => ['bb_u', 'P', 120, ['20.29', '23.27', '27.03', '31.86', '38.22', '46.89', '59.18'], 'WHO 2007'],
        ];
    }

    /**
     * @param  list<string>  $nilai
     */
    #[DataProvider('contohStandar')]
    public function test_nilai_standar_sama_dengan_tabel_sumber(string $indeks, string $jk, int $umur, array $nilai, string $sumber): void
    {
        $baris = $this->baris($indeks, $jk, $umur);

        $this->assertSame($nilai, [$baris->min_3sd, $baris->min_2sd, $baris->min_1sd, $baris->median, $baris->plus_1sd, $baris->plus_2sd, $baris->plus_3sd]);
        $this->assertSame($sumber, $baris->sumber);
    }

    // ---- Umur dan kategori ----

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function contohUmur(): array
    {
        return [
            '2 bulan 29 hari dihitung 2 bulan' => ['2022-06-01', '2022-08-30', 2],
            'tepat tanggal lahir' => ['2022-08-18', '2027-08-18', 60],
            'sehari sebelum genap' => ['2022-08-18', '2027-08-17', 59],
            'lahir tanggal 31, akhir Februari dihitung genap' => ['2022-01-31', '2022-02-28', 1],
            'lahir tanggal 31, sehari sebelum akhir Februari' => ['2022-01-31', '2022-02-27', 0],
            'baru lahir' => ['2022-01-31', '2022-01-31', 0],
        ];
    }

    #[DataProvider('contohUmur')]
    public function test_umur_dihitung_dalam_bulan_penuh(string $lahir, string $ukur, int $harapan): void
    {
        $this->assertSame($harapan, Antropometri::umurBulan(Carbon::parse($lahir), Carbon::parse($ukur)));
    }

    /**
     * Batas kategori tepat pada nilai SD dan sedikit di luarnya, laki-laki 60 bulan.
     *
     * @return array<string, array{IndeksAntropometri, float, string}>
     */
    public static function contohKategori(): array
    {
        return [
            'TB di bawah −3 SD' => [IndeksAntropometri::TinggiBadan, 96.0, 'Sangat pendek'],
            'TB tepat −3 SD' => [IndeksAntropometri::TinggiBadan, 96.1, 'Pendek'],
            'TB di bawah −2 SD' => [IndeksAntropometri::TinggiBadan, 100.6, 'Pendek'],
            'TB tepat −2 SD' => [IndeksAntropometri::TinggiBadan, 100.7, 'Normal'],
            'TB tepat +3 SD' => [IndeksAntropometri::TinggiBadan, 123.9, 'Normal'],
            'TB di atas +3 SD' => [IndeksAntropometri::TinggiBadan, 124.0, 'Tinggi'],
            'BB di bawah −3 SD' => [IndeksAntropometri::BeratBadan, 12.3, 'Sangat kurang'],
            'BB tepat −3 SD' => [IndeksAntropometri::BeratBadan, 12.4, 'Kurang'],
            'BB tepat −2 SD' => [IndeksAntropometri::BeratBadan, 14.1, 'Normal'],
            'BB tepat +1 SD' => [IndeksAntropometri::BeratBadan, 21.0, 'Normal'],
            'BB di atas +1 SD' => [IndeksAntropometri::BeratBadan, 21.1, 'Risiko lebih'],
            'LK di bawah −2 SD' => [IndeksAntropometri::LingkarKepala, 47.6, 'Mikrosefali'],
            'LK tepat −2 SD' => [IndeksAntropometri::LingkarKepala, 47.7, 'Normal'],
            'LK tepat +2 SD' => [IndeksAntropometri::LingkarKepala, 53.7, 'Normal'],
            'LK di atas +2 SD' => [IndeksAntropometri::LingkarKepala, 53.8, 'Makrosefali'],
        ];
    }

    #[DataProvider('contohKategori')]
    public function test_kategori_mengikuti_batas_sd(IndeksAntropometri $indeks, float $ukuran, string $harapan): void
    {
        $this->assertSame($harapan, Antropometri::keterangan($indeks, JenisKelamin::LakiLaki, 60, $ukuran));
    }

    public function test_umur_di_atas_60_bulan_memakai_who_2007_dan_lk_tidak_dihitung(): void
    {
        // 101,0 cm: Normal pada 60 bulan (−2 SD 100,7), Pendek pada 61 bulan (−2 SD 101,08).
        $this->assertSame('Normal', Antropometri::keterangan(IndeksAntropometri::TinggiBadan, JenisKelamin::LakiLaki, 60, 101.0));
        $this->assertSame('Pendek', Antropometri::keterangan(IndeksAntropometri::TinggiBadan, JenisKelamin::LakiLaki, 61, 101.0));
        $this->assertSame('Normal', Antropometri::keterangan(IndeksAntropometri::BeratBadan, JenisKelamin::Perempuan, 120, 31.0));
        $this->assertNull(Antropometri::keterangan(IndeksAntropometri::LingkarKepala, JenisKelamin::LakiLaki, 61, 50.0));
        $this->assertNull(Antropometri::keterangan(IndeksAntropometri::BeratBadan, JenisKelamin::LakiLaki, 121, 30.0));
        $this->assertNull(Antropometri::keterangan(IndeksAntropometri::TinggiBadan, JenisKelamin::LakiLaki, 229, 170.0));
    }

    // ---- SimpanPengukuran ----

    public function test_wali_kelas_mencatat_dan_keterangan_dihitung_sistem(): void
    {
        $catatan = $this->simpan(['tinggi_badan' => 100.6]);

        $this->assertSame(60, $catatan->umur_bulan);
        $this->assertSame('2027-08-01', $catatan->bulan->toDateString());
        $this->assertSame('Pendek', $catatan->keterangan_tb);
        $this->assertSame('Pendek', $catatan->keterangan_tb_sistem);
        $this->assertSame('Normal', $catatan->keterangan_bb);
        $this->assertSame('Normal', $catatan->keterangan_lk);
        $this->assertSame($this->wali->id, $catatan->dicatat_oleh_id);

        $log = LogAktivitas::query()->where('aksi', AksiLog::PengukuranSimpan->value)->sole();
        $this->assertStringContainsString('mencatat pengukuran Bima', $log->keterangan);
    }

    public function test_guru_pendamping_boleh_mencatat(): void
    {
        $this->assertSame('Normal', $this->simpan(pelaku: $this->pendamping)->keterangan_tb);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pelakuDitolak(): array
    {
        return ['guru kelas lain' => ['guru_lain'], 'Operator' => ['operator'], 'Kepala RA' => ['kepala'], 'guru yang penugasannya selesai' => ['guru_selesai']];
    }

    #[DataProvider('pelakuDitolak')]
    public function test_selain_guru_yang_mengampu_ditolak(string $siapa): void
    {
        $pelaku = match ($siapa) {
            'guru_lain' => tap($this->buatGuru('Guru Lain'), fn (Akun $g) => $this->buatPenugasan($this->buatKelas($this->tahun, 'B2', 'B'), $g, JenisPenugasan::WaliKelas, '2027-07-12')),
            'operator' => Akun::factory()->berperan(PeranBawaan::Operator)->create(),
            'kepala' => Akun::factory()->berperan(PeranBawaan::KepalaRa)->create(),
            default => tap($this->buatGuru('Guru Lama'), fn (Akun $g) => $this->buatPenugasan($this->kelas, $g, JenisPenugasan::GuruPendamping, '2027-07-12', '2027-08-01')),
        };

        $this->expectException(AuthorizationException::class);
        $this->simpan(pelaku: $pelaku);
    }

    public function test_tahun_ajaran_selesai_ditolak(): void
    {
        $this->tahun->update(['status' => StatusTahunAjaran::Selesai]);

        $this->expectException(ValidationException::class);
        $this->simpan();
    }

    public function test_satu_catatan_per_bulan_dan_simpan_ulang_mengubah(): void
    {
        $pertama = $this->simpan(['tanggal_ukur' => '2027-08-02']);
        $kedua = $this->simpan(['tanggal_ukur' => '2027-08-16', 'tinggi_badan' => 111.5]);

        $this->assertSame($pertama->id, $kedua->id);
        $this->assertSame(1, Pengukuran::query()->count());
        $kedua->refresh();
        $this->assertSame('111.5', $kedua->tinggi_badan);
        $this->assertSame('2027-08-16', $kedua->tanggal_ukur->toDateString());

        $this->simpan(['tanggal_ukur' => '2027-07-20']);
        $this->assertSame(2, Pengukuran::query()->count());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function isianDitolak(): array
    {
        return [
            'tanggal di masa depan' => [['tanggal_ukur' => '2027-08-19'], 'tanggal_ukur'],
            'sebelum tahun ajaran' => [['tanggal_ukur' => '2027-07-11'], 'tanggal_ukur'],
            'di luar bulan terpilih' => [['tanggal_ukur' => '2027-07-30', 'bulan' => '2027-08'], 'tanggal_ukur'],
            'tinggi tidak wajar' => [['tinggi_badan' => 1100], 'tinggi_badan'],
            'berat dua desimal' => [['berat_badan' => 18.25], 'berat_badan'],
            'lingkar kepala kosong' => [['lingkar_kepala' => null], 'lingkar_kepala'],
            'keterangan di luar daftar' => [['keterangan_tb' => 'Gemuk'], 'keterangan_tb'],
        ];
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    #[DataProvider('isianDitolak')]
    public function test_isian_tidak_sah_ditolak(array $ubah, string $kunci): void
    {
        try {
            $this->simpan($ubah);
            $this->fail('Isian seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kunci, $e->errors());
        }

        $this->assertSame(0, Pengukuran::query()->count());
    }

    public function test_murid_di_luar_kelas_pada_tanggal_ukur_ditolak(): void
    {
        $pindahan = $this->buatMurid(['nama_lengkap' => 'Dodi', 'tanggal_lahir' => '2022-05-05']);
        $this->tempatkan($pindahan, $this->kelas, '2027-08-10');

        $this->expectException(ValidationException::class);
        $this->simpan(['tanggal_ukur' => '2027-08-05'], murid: $pindahan);
    }

    public function test_murid_tanpa_tanggal_lahir_ditolak_dengan_pesan(): void
    {
        $this->bima->update(['tanggal_lahir' => null]);

        try {
            $this->simpan();
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Tanggal lahir Bima belum diisi', $e->errors()['tanggal_ukur'][0]);
        }
    }

    public function test_catatan_bulan_yang_sama_di_kelas_lain_tidak_dapat_diubah_kelas_ini(): void
    {
        $kelasLama = $this->buatKelas($this->tahun, 'B2', 'B');
        $guruLama = $this->buatGuru('Guru B2');
        $this->buatPenugasan($kelasLama, $guruLama, JenisPenugasan::WaliKelas, '2027-07-12');
        $dodi = $this->buatMurid(['nama_lengkap' => 'Dodi', 'tanggal_lahir' => '2023-05-05']);
        $this->tempatkan($dodi, $kelasLama, '2027-07-12', '2027-08-09');
        $this->tempatkan($dodi, $this->kelas, '2027-08-10');
        $this->simpan(['tanggal_ukur' => '2027-08-05'], $guruLama, $dodi, $kelasLama);

        try {
            $this->simpan(['tanggal_ukur' => '2027-08-15'], murid: $dodi);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('sudah dicatat di kelas B2', $e->errors()['tanggal_ukur'][0]);
        }
    }

    public function test_keterangan_guru_bertahan_dan_keterangan_sistem_ikut_berubah(): void
    {
        $catatan = $this->simpan(['keterangan_tb' => 'Tinggi']);
        $this->assertSame('Tinggi', $catatan->keterangan_tb);
        $this->assertSame('Normal', $catatan->keterangan_tb_sistem);
        $this->assertTrue($catatan->berbedaDariSistem(IndeksAntropometri::TinggiBadan));

        // Kunci keterangan tidak dikirim: pilihan guru bertahan, keterangan yang mengikuti sistem ikut berubah.
        $ubah = app(SimpanPengukuran::class)->handle($this->wali, $this->bima, $this->kelas, [
            'tanggal_ukur' => '2027-08-18', 'tinggi_badan' => 96.0, 'berat_badan' => 12.3, 'lingkar_kepala' => 50.7,
        ]);
        $this->assertSame('Tinggi', $ubah->keterangan_tb);
        $this->assertSame('Sangat pendek', $ubah->keterangan_tb_sistem);
        $this->assertSame('Sangat kurang', $ubah->keterangan_bb);

        // Null berarti kembali mengikuti sistem.
        $this->assertSame('Sangat pendek', $this->simpan(['tinggi_badan' => 96.0, 'keterangan_tb' => null])->keterangan_tb);
    }

    public function test_keterangan_wajib_dipilih_guru_jika_umur_di_luar_tabel(): void
    {
        $besar = $this->buatMurid(['nama_lengkap' => 'Eko', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'tanggal_lahir' => '2021-06-01']);
        $this->tempatkan($besar, $this->kelas, '2027-07-12');

        try {
            $this->simpan(murid: $besar);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('keterangan_lk', $e->errors());
        }

        $catatan = $this->simpan(['keterangan_lk' => 'Normal'], murid: $besar);
        $this->assertSame(74, $catatan->umur_bulan);
        $this->assertNull($catatan->keterangan_lk_sistem);
        $this->assertSame('Normal', $catatan->keterangan_lk);
        $this->assertSame('Normal', $catatan->keterangan_tb_sistem);

        // Saat diubah tanpa kunci keterangan, keterangan guru untuk LK tetap dipakai.
        $ubah = app(SimpanPengukuran::class)->handle($this->wali, $besar, $this->kelas, ['tanggal_ukur' => '2027-08-18', 'tinggi_badan' => 112, 'berat_badan' => 19, 'lingkar_kepala' => 51]);
        $this->assertSame('Normal', $ubah->keterangan_lk);
    }

    // ---- Pembaca untuk rapor ----

    public function test_rapor_memakai_catatan_terakhir_sampai_tanggal_akhir_hitung(): void
    {
        Carbon::setTestNow('2027-12-20 09:00:00');
        $ganjil = Semester::query()->where('tahun_ajaran_id', $this->tahun->id)->where('jenis', 'ganjil')->firstOrFail();
        $ganjil->update(['tanggal_akhir_hitung' => '2027-11-30']);

        $this->assertFalse(Pengukuran::query()->where('murid_id', $this->bima->id)->exists());

        // Bima sudah lebih dari 60 bulan, jadi keterangan lingkar kepala dipilih guru.
        $this->simpan(['tanggal_ukur' => '2027-10-10', 'tinggi_badan' => 110.4, 'keterangan_lk' => 'Normal']);
        $this->simpan(['tanggal_ukur' => '2027-11-12', 'tinggi_badan' => 111, 'berat_badan' => 17.5, 'keterangan_lk' => 'Normal']);
        $this->simpan(['tanggal_ukur' => '2027-12-03', 'tinggi_badan' => 112, 'keterangan_lk' => 'Normal']);

        $catatan = Pengukuran::untukRapor($this->bima, $ganjil);
        $this->assertNotNull($catatan);
        $this->assertSame('2027-11-12', $catatan->tanggal_ukur->toDateString());
        $this->assertSame(['tb' => '111 cm/Normal', 'bb' => '17,5 kg/Normal', 'lk' => '50,7 cm/Normal'], $catatan->teksRapor());
    }

    // ---- Halaman ----

    public function test_wali_kelas_mencatat_lewat_halaman_dengan_modal(): void
    {
        $this->actingAs($this->wali);

        Livewire::test(PengukuranKelas::class, [])
            ->assertSet('data.kelas_id', $this->kelas->id)
            ->assertSet('data.bulan', '2027-08')
            ->assertCanSeeTableRecords([$this->bima, $this->citra])
            ->assertTableActionVisible('catat', $this->bima)
            ->callTableAction('catat', $this->bima, ['tanggal_ukur' => '2027-08-17', 'tinggi_badan' => 109.5, 'berat_badan' => 18, 'lingkar_kepala' => 50, 'keterangan_tb' => 'Tinggi'])
            ->assertHasNoTableActionErrors()
            ->assertSee('109,5 cm · Tinggi');

        $catatan = Pengukuran::query()->sole();
        $this->assertSame('Tinggi', $catatan->keterangan_tb);
        $this->assertSame('Normal', $catatan->keterangan_tb_sistem);
        $this->assertSame(59, $catatan->umur_bulan);
    }

    public function test_operator_dan_kepala_ra_hanya_melihat(): void
    {
        $this->simpan();

        foreach ([PeranBawaan::Operator, PeranBawaan::KepalaRa] as $peran) {
            $this->actingAs(Akun::factory()->berperan($peran)->create());

            $this->get(PengukuranKelas::getUrl(['kelas' => $this->kelas->id]))->assertOk();
            Livewire::withQueryParams(['kelas' => $this->kelas->id])->test(PengukuranKelas::class)
                ->assertSet('data.kelas_id', $this->kelas->id)
                ->assertCanSeeTableRecords([$this->bima, $this->citra])
                ->assertSee('110 cm · Normal')
                ->assertTableActionHidden('catat', $this->bima)
                ->assertTableActionVisible('riwayat', $this->bima);
        }
    }

    public function test_guru_tidak_dapat_memilih_kelas_lain(): void
    {
        $lain = $this->buatKelas($this->tahun, 'B2', 'B');
        $this->actingAs($this->wali);

        Livewire::withQueryParams(['kelas' => $lain->id])->test(PengukuranKelas::class)
            ->assertSet('data.kelas_id', $this->kelas->id)
            ->set('data.kelas_id', $lain->id)
            ->assertCountTableRecords(0);
    }

    public function test_riwayat_menampilkan_semua_catatan_anak(): void
    {
        $this->simpan(['tanggal_ukur' => '2027-07-20', 'tinggi_badan' => 108]);
        $this->simpan(['tanggal_ukur' => '2027-08-18', 'tinggi_badan' => 109]);
        $this->actingAs($this->wali);

        Livewire::test(PengukuranKelas::class)
            ->mountAction(TestAction::make('riwayat')->table($this->bima))
            ->assertSeeInOrder(['Riwayat Pengukuran Bima', '60 bulan', '109 cm', '59 bulan', '108 cm']);
    }

    public function test_guru_tanpa_penugasan_tidak_dapat_membuka_halaman_kelas(): void
    {
        $this->actingAs($this->buatGuru('Guru Baru'));

        Livewire::withQueryParams(['kelas' => $this->kelas->id])->test(PengukuranKelas::class)
            ->assertSet('data.kelas_id', null)
            ->assertCountTableRecords(0);
    }
}
