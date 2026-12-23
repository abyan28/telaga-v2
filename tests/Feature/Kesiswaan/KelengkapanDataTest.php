<?php

namespace Tests\Feature\Kesiswaan;

use App\Enums\Kesiswaan\Agama;
use App\Enums\Kesiswaan\CitaCita;
use App\Enums\Kesiswaan\Disabilitas;
use App\Enums\Kesiswaan\Hobi;
use App\Enums\Kesiswaan\JarakKeSekolah;
use App\Enums\Kesiswaan\JenisImunisasi;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\KebutuhanKhusus;
use App\Enums\Kesiswaan\Kewarganegaraan;
use App\Enums\Kesiswaan\PekerjaanOrangTua;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Kesiswaan\PenghasilanOrangTua;
use App\Enums\Kesiswaan\RiwayatBelajar;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Kesiswaan\StatusTempatTinggal;
use App\Enums\Kesiswaan\Transportasi;
use App\Enums\Kesiswaan\WaktuTempuh;
use App\Enums\Kesiswaan\YangMembiayai;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Kesiswaan\KelengkapanData;
use App\Filament\Resources\Kesiswaan\Murid\MuridResource;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Kesiswaan\KelengkapanMurid;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataWilayahUji;
use Tests\TestCase;

/**
 * Halaman Kelengkapan Data (spec 5.5, Task 14.23): hitungan terisi per isian sama dengan hitungan manual, isian orang tua
 * dan wali hanya dihitung jika berlaku, ringkasan Menunggu Sekolah dan Menunggu Wali, tab, saringan dari Rincian per
 * Isian, tampilan wali kelas, dan halaman tidak mengubah data.
 */
class KelengkapanDataTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataWilayahUji;
    use RefreshDatabase;

    private Akun $operator;

    private Kelas $a1;

    private Kelas $b1;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-20 09:00:00');

        $this->muatWilayahUji();
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->a1 = $this->buatKelas($tahun, 'Adh Dhuha');
        $this->b1 = $this->buatKelas($tahun, 'An-Nur', 'B');
    }

    /**
     * Semua isian panel terisi, dengan ayah dan ibu masih hidup (wali tidak berlaku).
     *
     * @return array<string, mixed>
     */
    private function isianPenuh(): array
    {
        $isian = [
            'nisn' => '0012345678', 'nik' => '3215011203210001', 'tempat_lahir' => 'Karawang', 'tanggal_lahir' => '2021-09-14',
            'kewarganegaraan' => Kewarganegaraan::Wni, 'agama' => Agama::Islam, 'yang_membiayai' => YangMembiayai::OrangTua,
            'nis' => '2026001', 'anak_ke' => 1, 'jumlah_saudara' => 2, 'cita_cita' => CitaCita::cases()[0], 'hobi' => Hobi::cases()[0],
            'kebutuhan_khusus' => KebutuhanKhusus::TidakAda, 'disabilitas' => Disabilitas::TidakAda, 'riwayat_belajar' => RiwayatBelajar::Paud,
            'imunisasi' => [JenisImunisasi::Polio->value], 'no_kk' => '3215010000000001', 'nama_kepala_keluarga' => 'Kepala Uji',
            'status_tempat_tinggal' => StatusTempatTinggal::AyahKandung, 'transportasi' => Transportasi::JalanKaki,
            'jarak_ke_sekolah' => JarakKeSekolah::Kurang5Km, 'waktu_tempuh' => WaktuTempuh::Menit1Sampai10,
            'lintang' => '-6.3012345', 'bujur' => '107.3012345', 'kode_pos' => '41371', 'kode_wilayah' => self::DESA_SUKAMAJU, 'alamat_jalan' => 'Jl. Uji No. 1', 'alamat_rt' => '1', 'alamat_rw' => '2',
        ];

        foreach (['ayah', 'ibu'] as $o) {
            $isian += [
                "{$o}_status" => StatusOrangTua::Hidup, "{$o}_nama" => "Nama {$o}", "{$o}_nik" => '3215011203210009',
                "{$o}_pendidikan" => PendidikanOrangTua::Sd, "{$o}_pekerjaan" => PekerjaanOrangTua::Wiraswasta,
                "{$o}_penghasilan" => PenghasilanOrangTua::Kurang800Rb, "{$o}_no_hp" => '081234567890',
                "{$o}_tempat_lahir" => 'Karawang', "{$o}_tanggal_lahir" => '1990-01-01', "{$o}_agama" => Agama::Islam,
            ];
        }

        return $isian;
    }

    /**
     * Empat murid Aktif untuk hitungan manual: M1 wajib lengkap, M2 sebagian (ayah meninggal, koordinat setengah), M3
     * kosong, M4 yatim piatu dengan wali. Ditambah Calon dan Lulus yang tidak boleh ikut.
     *
     * @return array{m1: Murid, m2: Murid, m3: Murid, m4: Murid}
     */
    private function empatMurid(): array
    {
        $m1 = $this->buatMurid(['nama_lengkap' => 'Satu Lengkap'] + array_diff_key($this->isianPenuh(), ['kode_pos' => 0]));
        $m2 = $this->buatMurid(['nama_lengkap' => 'Dua Sebagian', 'nisn' => '0012345679', 'nik' => '3215011203210002', 'ayah_status' => StatusOrangTua::Meninggal, 'ibu_status' => StatusOrangTua::Hidup, 'lintang' => '-6.3']);
        $m3 = $this->buatMurid(['nama_lengkap' => 'Tiga Kosong']);
        $m4 = $this->buatMurid(['nama_lengkap' => 'Empat Wali', 'nisn' => '0012345680', 'tempat_lahir' => 'Bekasi', 'ayah_status' => StatusOrangTua::Meninggal, 'ibu_status' => StatusOrangTua::TidakDiketahui, 'wali_nama' => 'Paman Uji', 'lintang' => '-6.3', 'bujur' => '107.3']);

        foreach ([$m1, $m2, $m4] as $murid) {
            $this->tempatkan($murid, $this->a1, '2026-07-12');
        }

        $this->tempatkan($m3, $this->b1, '2026-07-12');
        $this->buatMurid(['nama_lengkap' => 'Calon Uji', 'status' => StatusMurid::Calon]);
        $this->buatMurid(['nama_lengkap' => 'Lulus Uji', 'status' => StatusMurid::Lulus]);

        return compact('m1', 'm2', 'm3', 'm4');
    }

    /**
     * Baris hitungan satu isian menurut kuncinya.
     *
     * @param  list<array<string, mixed>>  $hitungan
     * @return array<string, mixed>
     */
    private function baris(array $hitungan, string $kunci): array
    {
        foreach ($hitungan as $baris) {
            if ($baris['kunci'] === $kunci) {
                return $baris;
            }
        }

        $this->fail("Isian {$kunci} tidak ada di hitungan.");
    }

    public function test_hitungan_per_isian_sama_dengan_hitungan_manual(): void
    {
        $this->empatMurid();
        $hitungan = (new KelengkapanMurid)->hitungan();

        // [berlaku, terisi] dari data contoh: murid Aktif hanya M1 sampai M4.
        $harapan = [
            KelengkapanMurid::KUNCI_NISN => [4, 3],
            // Semua murid contoh masuk di tahun ajaran Aktif (murid baru), jadi NISN wajib murid lama tidak berlaku.
            'nisn' => [0, 0],
            'nik' => [4, 2],
            'tempat_lahir' => [4, 2],
            'tanggal_lahir' => [4, 4],
            'kewarganegaraan' => [4, 1],
            'agama' => [4, 1],
            'yang_membiayai' => [4, 1],
            'nis' => [4, 1],
            'imunisasi' => [4, 1],
            // Nilai bawaan database Tidak Ada membuat kebutuhan khusus dan disabilitas terisi untuk semua.
            'kebutuhan_khusus' => [4, 4],
            'disabilitas' => [4, 4],
            // Koordinat terisi hanya jika lintang dan bujur sama-sama ada: M1 dan M4, bukan M2 (lintang saja).
            'koordinat' => [4, 2],
            'status_tempat_tinggal' => [4, 1],
            // Ayah berlaku bagi M1 dan M3 saja (M2 dan M4 ayahnya meninggal), ibu bagi M1, M2, dan M3.
            'ayah_status' => [4, 3],
            'ayah_nik' => [2, 1],
            'ibu_nik' => [3, 1],
            'ayah_no_hp' => [2, 1],
            'ibu_no_hp' => [3, 1],
            // Wali berlaku hanya bagi M4 (ayah meninggal, ibu tidak diketahui).
            'wali_nama' => [1, 1],
            'wali_nik' => [1, 0],
            'wali_no_hp' => [1, 0],
        ];

        foreach ($harapan as $kunci => [$berlaku, $terisi]) {
            $baris = $this->baris($hitungan, $kunci);

            $this->assertSame($berlaku, $baris['berlaku'], "berlaku {$kunci}");
            $this->assertSame($terisi, $baris['terisi'], "terisi {$kunci}");
            $this->assertSame($berlaku - $terisi, $baris['kosong'], "kosong {$kunci}");
        }

        $this->assertSame(75, $this->baris($hitungan, KelengkapanMurid::KUNCI_NISN)['persen']);
        $this->assertTrue($this->baris($hitungan, 'nik')['wajib']);
        $this->assertTrue($this->baris($hitungan, 'nis')['wajib'], 'NIS wajib bagi murid Aktif (Task 14.15).');
        $this->assertFalse($this->baris($hitungan, KelengkapanMurid::KUNCI_NISN)['wajib'], 'NISN murid baru menunggu EMIS, bukan kekurangan wajib.');
        $this->assertTrue($this->baris($hitungan, 'nisn')['wajib'], 'NISN murid lama wajib.');
    }

    public function test_nisn_kosong_murid_lama_wajib_dan_murid_baru_menunggu_emis(): void
    {
        // Tahun ajaran Aktif 2026/2027 mulai 12 Juli 2026. Lama masuk tahun sebelumnya, Baru masuk di tahun Aktif.
        $lama = $this->buatMurid(['nama_lengkap' => 'Lama Tanpa Nisn', 'nisn' => null, 'nik' => '3215011203210021', 'nis' => '2025001', 'tanggal_aktif' => '2025-07-14'] + $this->isianPenuh());
        $baru = $this->buatMurid(['nama_lengkap' => 'Baru Tanpa Nisn', 'nisn' => null, 'nik' => '3215011203210022', 'nis' => '2026001', 'tanggal_aktif' => '2026-07-12'] + $this->isianPenuh());
        $panel = new KelengkapanMurid;

        $this->assertSame(['nisn'], $panel->kunciWajibKosong($lama), 'NISN murid lama dihitung isian wajib kosong.');
        $this->assertSame([], $panel->kunciWajibKosong($baru), 'NISN murid baru tidak ikut angka merah.');

        $hitungan = $panel->hitungan();
        $this->assertSame([1, 0], [$this->baris($hitungan, 'nisn')['berlaku'], $this->baris($hitungan, 'nisn')['terisi']]);
        $this->assertSame([1, 0], [$this->baris($hitungan, KelengkapanMurid::KUNCI_NISN)['berlaku'], $this->baris($hitungan, KelengkapanMurid::KUNCI_NISN)['terisi']]);
        $this->assertSame(1, $panel->ringkasan()['wajibLengkap'], 'Hanya murid baru yang isian wajibnya lengkap.');

        $this->actingAs($this->operator);
        $this->get("/staf/murid/{$lama->id}")->assertOk()->assertSee('telaga-belum-diisi', false)->assertDontSee('Menunggu EMIS');
        $this->get("/staf/murid/{$baru->id}")->assertOk()->assertSee('Menunggu EMIS');

        // Tanpa tahun ajaran Aktif belum ada patokan, jadi semua NISN kosong menunggu EMIS.
        DB::table('tahun_ajaran')->update(['status' => StatusTahunAjaran::Selesai->value]);
        $this->assertSame([], $panel->kunciWajibKosong($lama));
    }

    public function test_ringkasan_menghitung_murid_aktif_saja(): void
    {
        $this->empatMurid();

        // M1 lengkap; M2, M3, dan M4 kurang isian sekolah dan isian wali sekaligus.
        $this->assertSame(
            ['murid' => 4, 'wajibLengkap' => 1, 'semuaLengkap' => 0, 'lengkap' => 1, 'menungguSekolah' => 3, 'menungguWali' => 3, 'keduanya' => 3],
            (new KelengkapanMurid)->ringkasan(),
        );
    }

    public function test_saringan_kelas_membatasi_hitungan_dan_ringkasan(): void
    {
        $this->empatMurid();
        $panel = new KelengkapanMurid;
        $hitungan = $panel->hitungan($this->a1->id);

        $this->assertSame(3, $panel->ringkasan($this->a1->id)['murid']);
        $this->assertSame([3, 3], [$this->baris($hitungan, KelengkapanMurid::KUNCI_NISN)['berlaku'], $this->baris($hitungan, KelengkapanMurid::KUNCI_NISN)['terisi']]);
        $this->assertSame(2, $this->baris($hitungan, 'nik')['terisi']);
        $this->assertSame(1, $panel->ringkasan($this->b1->id)['murid']);
        $this->assertSame(0, $this->baris($panel->hitungan($this->b1->id), KelengkapanMurid::KUNCI_NISN)['terisi']);
        $this->assertSame(4, $panel->ringkasan([$this->a1->id, $this->b1->id])['murid'], 'Beberapa kelas sekaligus (wali kelas lebih dari satu kelas).');
    }

    public function test_isian_dibagi_menurut_yang_melengkapi(): void
    {
        $oleh = array_column(KelengkapanMurid::isian(), 'oleh', 'kunci');

        foreach (['transportasi', 'koordinat', 'cita_cita', 'hobi', 'yang_membiayai', 'nama_kepala_keluarga', 'ayah_domisili', 'ibu_kewarganegaraan', 'wali_nik'] as $kunci) {
            $this->assertSame(KelengkapanMurid::OLEH_WALI, $oleh[$kunci], $kunci);
        }

        foreach (['nisn', KelengkapanMurid::KUNCI_NISN, 'nik', 'nis', 'no_kk', 'tempat_lahir', 'anak_ke', 'ayah_nik', 'alamat_rt'] as $kunci) {
            $this->assertSame(KelengkapanMurid::OLEH_SEKOLAH, $oleh[$kunci], $kunci);
        }

        // NISN ditunggu sekolah walau opsional; isian opsional lain tidak.
        $ditunggu = array_column(KelengkapanMurid::isianDitunggu(), 'kunci');
        $this->assertContains(KelengkapanMurid::KUNCI_NISN, $ditunggu);
        $this->assertNotContains('kode_pos', $ditunggu);
        $this->assertNotContains('imunisasi', $ditunggu);
    }

    /**
     * Tiga murid lengkap kecuali satu kelompok: hanya isian sekolah (NIK), hanya isian wali (koordinat), dan hanya NISN.
     *
     * @return array{sekolah: Murid, wali: Murid, nisn: Murid}
     */
    private function tigaMuridSatuKekurangan(): array
    {
        $sekolah = $this->buatMurid(['nama_lengkap' => 'Kurang Sekolah', 'nik' => null] + $this->isianPenuh());
        $wali = $this->buatMurid(['nama_lengkap' => 'Kurang Wali', 'lintang' => null, 'nik' => '3215011203210011', 'nis' => '2026002', 'nisn' => '0012345611'] + $this->isianPenuh());
        $nisn = $this->buatMurid(['nama_lengkap' => 'Kurang Nisn', 'nisn' => null, 'nik' => '3215011203210012', 'nis' => '2026003'] + $this->isianPenuh());

        foreach ([$sekolah, $wali, $nisn] as $murid) {
            $this->tempatkan($murid, $this->a1, '2026-07-12');
        }

        return compact('sekolah', 'wali', 'nisn');
    }

    public function test_tab_menyaring_menurut_yang_ditunggu_dan_nisn_dihitung_menunggu_sekolah(): void
    {
        $murid = $this->tigaMuridSatuKekurangan();
        $this->actingAs($this->operator);

        $this->assertSame(
            ['murid' => 3, 'wajibLengkap' => 1, 'semuaLengkap' => 0, 'lengkap' => 0, 'menungguSekolah' => 2, 'menungguWali' => 1, 'keduanya' => 0],
            (new KelengkapanMurid)->ringkasan(),
        );

        Livewire::test(KelengkapanData::class)
            ->assertCanSeeTableRecords(array_values($murid))
            ->set('activeTab', 'sekolah')
            ->assertCanSeeTableRecords([$murid['sekolah'], $murid['nisn']])
            ->assertCanNotSeeTableRecords([$murid['wali']])
            ->set('activeTab', 'wali')
            ->assertCanSeeTableRecords([$murid['wali']])
            ->assertCanNotSeeTableRecords([$murid['sekolah'], $murid['nisn']]);
    }

    public function test_murid_yang_hanya_kurang_nisn_diurutkan_paling_bawah_dan_ditandai_menunggu_emis(): void
    {
        $murid = $this->tigaMuridSatuKekurangan();
        $this->actingAs($this->operator);

        Livewire::test(KelengkapanData::class)
            ->assertCanSeeTableRecords([$murid['sekolah'], $murid['wali'], $murid['nisn']], inOrder: true)
            ->assertSee('NISN · menunggu EMIS')
            ->assertSee('Diisi Sekolah')
            ->assertSee('Diisi Wali');

        $baris = (new KelengkapanMurid)->kueriMurid()->whereKey($murid['nisn']->id)->firstOrFail();
        $this->assertSame([KelengkapanMurid::OLEH_SEKOLAH => [['nama' => 'NISN · menunggu EMIS', 'nisn' => true]], KelengkapanMurid::OLEH_WALI => []], KelengkapanData::belumTerisi($baris));
        $this->assertSame(0, (int) $baris->getAttribute('kosong_wajib'));
        $this->assertSame(1, (int) $baris->getAttribute('kosong_utama'));
    }

    public function test_murid_yang_semua_isiannya_terisi_dihitung_lengkap_dan_tidak_tampil_di_daftar(): void
    {
        $penuh = $this->buatMurid(['nama_lengkap' => 'Penuh Lengkap'] + $this->isianPenuh());
        $kosong = $this->buatMurid(['nama_lengkap' => 'Masih Kosong']);

        $ringkasan = (new KelengkapanMurid)->ringkasan();
        $this->assertSame([2, 1, 1, 1], [$ringkasan['murid'], $ringkasan['wajibLengkap'], $ringkasan['semuaLengkap'], $ringkasan['lengkap']]);

        $this->actingAs($this->operator);

        Livewire::test(KelengkapanData::class)
            ->assertCanSeeTableRecords([$kosong])
            ->assertCanNotSeeTableRecords([$penuh]);
    }

    public function test_daftar_isian_kosong_tiap_murid_sama_dengan_jumlah_dari_sql(): void
    {
        $murid = $this->empatMurid();
        $hasil = (new KelengkapanMurid)->kueriMurid()->get()->keyBy('id');

        $this->assertCount(4, $hasil);

        foreach ($hasil as $baris) {
            $nama = KelengkapanMurid::namaKosong($baris->getAttribute('kosong_daftar'));
            $belum = KelengkapanData::belumTerisi($baris);

            $this->assertSame((int) $baris->getAttribute('kosong_wajib') + (int) $baris->getAttribute('kosong_opsional'), count($nama), $baris->nama_lengkap);
            $this->assertSame((int) $baris->getAttribute('kosong_wajib'), count(array_filter($nama, fn (array $n): bool => $n['wajib'])), $baris->nama_lengkap);
            $this->assertSame((int) $baris->getAttribute('kosong_sekolah'), count($belum['sekolah']), $baris->nama_lengkap);
            $this->assertSame((int) $baris->getAttribute('kosong_wali'), count($belum['wali']), $baris->nama_lengkap);
            $this->assertSame((int) $baris->getAttribute('kosong_utama'), count($belum['sekolah']) + count($belum['wali']), $baris->nama_lengkap);
        }

        // M2: ayah meninggal (tidak berlaku), jadi NIK ayah tidak disebut kosong, tetapi NIK ibu disebut; koordinat setengah terisi disebut kosong.
        $dua = array_column(KelengkapanMurid::namaKosong($hasil[$murid['m2']->id]->getAttribute('kosong_daftar')), 'nama');
        $this->assertContains('Koordinat rumah', $dua);
        $this->assertContains('NIK ibu', $dua);
        $this->assertNotContains('NIK ayah', $dua);
        $this->assertNotContains('Nama wali', $dua);
        $this->assertNotContains('NISN', $dua);
        $this->assertSame(0, (int) $hasil[$murid['m1']->id]->getAttribute('kosong_wajib'));
        $this->assertContains('Koordinat rumah', array_column(KelengkapanData::belumTerisi($hasil[$murid['m2']->id])['wali'], 'nama'));
        $this->assertContains('NIK ibu', array_column(KelengkapanData::belumTerisi($hasil[$murid['m2']->id])['sekolah'], 'nama'));
    }

    public function test_halaman_menampilkan_kemajuan_dan_daftar_murid_yang_belum_lengkap(): void
    {
        $murid = $this->empatMurid();
        $this->actingAs($this->operator);

        Livewire::test(KelengkapanData::class)
            ->assertSuccessful()
            ->assertSeeHtml('data-kelengkapan="lengkap">1<')
            ->assertSeeHtml('data-kelengkapan="murid">4<')
            ->assertSee('Menunggu Sekolah')
            ->assertSee('Menunggu Wali')
            ->assertSee('3 murid perlu dilengkapi sekolah dan wali')
            ->assertSee('Rincian per Isian')
            ->assertCanSeeTableRecords([$murid['m2'], $murid['m3'], $murid['m4']])
            ->assertCanNotSeeTableRecords([$murid['m1']])
            ->assertCountTableRecords(3);
    }

    public function test_saringan_kelas_di_tabel_dan_ringkasan(): void
    {
        $murid = $this->empatMurid();
        $this->actingAs($this->operator);

        Livewire::test(KelengkapanData::class)
            ->filterTable('kelas', $this->b1->id)
            ->assertCanSeeTableRecords([$murid['m3']])
            ->assertCanNotSeeTableRecords([$murid['m2'], $murid['m4']])
            ->assertSeeHtml('data-kelengkapan="murid">1<');
    }

    public function test_rincian_per_isian_menyaring_tabel_ke_murid_yang_isian_itu_kosong(): void
    {
        $murid = $this->tigaMuridSatuKekurangan();
        $this->actingAs($this->operator);

        $halaman = Livewire::test(KelengkapanData::class);
        $komponen = $halaman->instance();
        $this->assertInstanceOf(KelengkapanData::class, $komponen);
        $rincian = array_column($komponen->rincianIsian(), 'kosong', 'kunci');

        $this->assertEquals(['nik' => 1, 'koordinat' => 1, KelengkapanMurid::KUNCI_NISN => 1], $rincian);

        $halaman->call('saringIsian', 'koordinat')
            ->assertSet('isian', 'koordinat')
            ->assertSee('Hanya murid yang isian ini kosong')
            ->assertCanSeeTableRecords([$murid['wali']])
            ->assertCanNotSeeTableRecords([$murid['sekolah'], $murid['nisn']])
            ->call('saringIsian', 'koordinat')
            ->assertSet('isian', null)
            ->assertCanSeeTableRecords(array_values($murid))
            // Kunci yang tidak dikenal tidak menyaring apa pun (tidak menyisipkan SQL).
            ->call('saringIsian', 'nik) OR (1=1')
            ->assertSet('isian', null);
    }

    public function test_tabel_dapat_diurutkan_menurut_jumlah_isian_kosong(): void
    {
        $murid = $this->empatMurid();
        $this->actingAs($this->operator);

        // Isian ditunggu kosong: M3 paling banyak (semua kosong), lalu M2 atau M4.
        $halaman = Livewire::test(KelengkapanData::class)->sortTable('kosong_utama', 'desc');
        $komponen = $halaman->instance();
        $this->assertInstanceOf(KelengkapanData::class, $komponen);
        $this->assertSame($murid['m3']->id, $komponen->getTableRecords()->pluck('id')->first());

        $halaman->sortTable('kosong_utama', 'asc');
        $komponen = $halaman->instance();
        $this->assertInstanceOf(KelengkapanData::class, $komponen);
        $this->assertSame($murid['m3']->id, $komponen->getTableRecords()->pluck('id')->last());
    }

    public function test_tombol_lengkapi_mengarah_ke_halaman_ubah_murid(): void
    {
        $murid = $this->empatMurid();
        $this->actingAs($this->operator);

        Livewire::test(KelengkapanData::class)
            ->assertTableActionHasUrl('lengkapi', MuridResource::getUrl('edit', ['record' => $murid['m3']]), record: $murid['m3']);
    }

    public function test_panel_tidak_mengubah_data_murid(): void
    {
        $murid = $this->empatMurid();
        $sebelum = DB::table('murid')->orderBy('id')->get()->toJson();
        $this->actingAs($this->operator);

        Livewire::test(KelengkapanData::class)
            ->filterTable('kelas', $this->a1->id)
            ->sortTable('nama_lengkap')
            ->searchTable('Dua')
            ->call('saringIsian', 'koordinat')
            ->assertCanSeeTableRecords([$murid['m2']]);

        $this->assertSame($sebelum, DB::table('murid')->orderBy('id')->get()->toJson());
    }

    public function test_hanya_operator_admin_dan_wali_kelas_yang_dapat_membuka_halaman(): void
    {
        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru, PeranBawaan::Wali] as $peran) {
            $this->actingAs(Akun::factory()->berperan($peran)->create())->get('/staf/kelengkapan-data')->assertForbidden();
        }

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())->get('/staf/kelengkapan-data')->assertOk();
        $this->actingAs($this->operator)->get('/staf/kelengkapan-data')->assertOk();

        // Guru pendamping tidak; wali kelas boleh; wali kelas yang penugasannya sudah selesai tidak.
        $pendamping = $this->buatGuru('Guru Pendamping');
        $this->buatPenugasan($this->a1, $pendamping, JenisPenugasan::GuruPendamping, '2026-07-12');
        $this->actingAs($pendamping)->get('/staf/kelengkapan-data')->assertForbidden();

        $lama = $this->buatGuru('Wali Lama');
        $this->buatPenugasan($this->b1, $lama, JenisPenugasan::WaliKelas, '2026-07-12', '2027-01-31');
        $this->actingAs($lama)->get('/staf/kelengkapan-data')->assertForbidden();

        $wali = $this->buatGuru('Wali Kelas');
        $this->buatPenugasan($this->a1, $wali, JenisPenugasan::WaliKelas, '2026-07-12');
        $this->actingAs($wali)->get('/staf/kelengkapan-data')->assertOk()->assertSee('Kelengkapan Data Kelas Adh Dhuha');
    }

    public function test_wali_kelas_hanya_melihat_murid_kelasnya_tanpa_kolom_dan_saringan_kelas(): void
    {
        $murid = $this->empatMurid();
        $wali = $this->buatGuru('Wali Kelas');
        $this->buatPenugasan($this->b1, $wali, JenisPenugasan::WaliKelas, '2026-07-12');
        $this->actingAs($wali);

        Livewire::test(KelengkapanData::class)
            ->assertSuccessful()
            ->assertSeeHtml('data-kelengkapan="murid">1<')
            ->assertSee('Dapat Anda lengkapi sendiri')
            ->assertSee('Ingatkan orang tua membuka portal')
            ->assertCanSeeTableRecords([$murid['m3']])
            ->assertCanNotSeeTableRecords([$murid['m2'], $murid['m4']])
            ->assertTableColumnHidden('kelas')
            ->assertTableFilterHidden('kelas')
            // Saringan kelas yang dikirim paksa tidak membuka kelas lain.
            ->set('tableFilters.kelas.value', $this->a1->id)
            ->assertCanNotSeeTableRecords([$murid['m2'], $murid['m4']]);
    }
}
