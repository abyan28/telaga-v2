<?php

namespace Tests\Feature\Kesiswaan;

use App\Enums\Kesiswaan\Agama;
use App\Enums\Kesiswaan\CitaCita;
use App\Enums\Kesiswaan\Disabilitas;
use App\Enums\Kesiswaan\Hobi;
use App\Enums\Kesiswaan\JarakKeSekolah;
use App\Enums\Kesiswaan\JenisImunisasi;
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
 * Panel Kelengkapan Data (spec 5.5): hitungan terisi per isian sama dengan hitungan manual, isian orang tua dan wali hanya
 * dihitung jika berlaku, daftar murid yang kosong memuat isian yang kosong, dan panel tidak mengubah data.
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
            'nisn' => [4, 3],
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

        $this->assertSame(75, $this->baris($hitungan, 'nisn')['persen']);
        $this->assertTrue($this->baris($hitungan, 'nik')['wajib']);
        $this->assertTrue($this->baris($hitungan, 'nis')['wajib'], 'NIS wajib bagi murid Aktif (Task 14.15).');
        $this->assertFalse($this->baris($hitungan, 'nisn')['wajib'], 'NISN menunggu EMIS, bukan kekurangan wajib.');
    }

    public function test_ringkasan_menghitung_murid_aktif_saja(): void
    {
        $this->empatMurid();

        $this->assertSame(['murid' => 4, 'wajibLengkap' => 1, 'semuaLengkap' => 0], (new KelengkapanMurid)->ringkasan());
    }

    public function test_saringan_kelas_membatasi_hitungan_dan_ringkasan(): void
    {
        $this->empatMurid();
        $panel = new KelengkapanMurid;
        $hitungan = $panel->hitungan($this->a1->id);

        $this->assertSame(3, $panel->ringkasan($this->a1->id)['murid']);
        $this->assertSame([3, 3], [$this->baris($hitungan, 'nisn')['berlaku'], $this->baris($hitungan, 'nisn')['terisi']]);
        $this->assertSame(2, $this->baris($hitungan, 'nik')['terisi']);
        $this->assertSame(1, $panel->ringkasan($this->b1->id)['murid']);
        $this->assertSame(0, $this->baris($panel->hitungan($this->b1->id), 'nisn')['terisi']);
    }

    public function test_murid_yang_semua_isiannya_terisi_dihitung_lengkap_dan_tidak_tampil_di_daftar(): void
    {
        $penuh = $this->buatMurid(['nama_lengkap' => 'Penuh Lengkap'] + $this->isianPenuh());
        $kosong = $this->buatMurid(['nama_lengkap' => 'Masih Kosong']);

        $this->assertSame(['murid' => 2, 'wajibLengkap' => 1, 'semuaLengkap' => 1], (new KelengkapanMurid)->ringkasan());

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

            $this->assertSame((int) $baris->getAttribute('kosong_wajib') + (int) $baris->getAttribute('kosong_opsional'), count($nama), $baris->nama_lengkap);
            $this->assertSame((int) $baris->getAttribute('kosong_wajib'), count(array_filter($nama, fn (array $n): bool => $n['wajib'])), $baris->nama_lengkap);
        }

        // M2: ayah meninggal (tidak berlaku), jadi NIK ayah tidak disebut kosong, tetapi NIK ibu disebut; koordinat setengah terisi disebut kosong.
        $dua = array_column(KelengkapanMurid::namaKosong($hasil[$murid['m2']->id]->getAttribute('kosong_daftar')), 'nama');
        $this->assertContains('Koordinat rumah', $dua);
        $this->assertContains('NIK ibu', $dua);
        $this->assertNotContains('NIK ayah', $dua);
        $this->assertNotContains('Nama wali', $dua);
        $this->assertNotContains('NISN', $dua);
        $this->assertSame(0, (int) $hasil[$murid['m1']->id]->getAttribute('kosong_wajib'));
    }

    public function test_halaman_menampilkan_ringkasan_hitungan_dan_daftar_murid_aktif_saja(): void
    {
        $murid = $this->empatMurid();
        $this->actingAs($this->operator);

        Livewire::test(KelengkapanData::class)
            ->assertSuccessful()
            ->assertSeeHtml('data-kelengkapan="murid">4<')
            ->assertSeeHtml('data-kelengkapan="wajib-lengkap">1<')
            ->assertSee('Wajib')
            ->assertSee('Opsional')
            ->assertCanSeeTableRecords([$murid['m1'], $murid['m2'], $murid['m3'], $murid['m4']])
            ->assertCountTableRecords(4);
    }

    public function test_saringan_kelas_dan_wajib_kosong_di_tabel_dan_ringkasan(): void
    {
        $murid = $this->empatMurid();
        $this->actingAs($this->operator);

        Livewire::test(KelengkapanData::class)
            ->filterTable('kelas', $this->b1->id)
            ->assertCanSeeTableRecords([$murid['m3']])
            ->assertCanNotSeeTableRecords([$murid['m1'], $murid['m2'], $murid['m4']])
            ->assertSeeHtml('data-kelengkapan="murid">1<')
            ->removeTableFilters();

        Livewire::test(KelengkapanData::class)
            ->filterTable('wajib_kosong')
            ->assertCanSeeTableRecords([$murid['m2'], $murid['m3'], $murid['m4']])
            ->assertCanNotSeeTableRecords([$murid['m1']]);
    }

    public function test_saringan_belum_punya_nisn_dan_nisn_kosong_dihitung_menunggu_emis(): void
    {
        $murid = $this->empatMurid();
        $this->actingAs($this->operator);

        $tanpaNisn = Murid::query()->where(fn ($q) => $q->whereNull('nisn')->orWhere('nisn', ''))->pluck('id')->all();
        $this->assertNotEmpty($tanpaNisn);

        $hasil = Livewire::test(KelengkapanData::class)->filterTable('belum_nisn');

        foreach ($murid as $satu) {
            if (in_array($satu->id, $tanpaNisn, true)) {
                $hasil->assertCanSeeTableRecords([$satu]);
            } else {
                $hasil->assertCanNotSeeTableRecords([$satu]);
            }
        }

        // NISN yang kosong tidak ikut hitungan wajib kosong, hanya opsional.
        $this->assertNotContains('nisn', array_column(KelengkapanMurid::namaKosong('nisn'), 'wajib'));
        $this->assertSame([['nama' => 'NISN', 'wajib' => false]], KelengkapanMurid::namaKosong('nisn'));
    }

    public function test_tabel_dapat_diurutkan_menurut_jumlah_kosong_wajib(): void
    {
        $murid = $this->empatMurid();
        $this->actingAs($this->operator);

        // Wajib kosong: M3 paling banyak, lalu M2 atau M4, M1 tidak ada.
        Livewire::test(KelengkapanData::class)
            ->sortTable('kosong_wajib', 'desc')
            ->assertCanSeeTableRecords([$murid['m3'], $murid['m2'], $murid['m4'], $murid['m1']], inOrder: true)
            ->sortTable('kosong_wajib', 'asc')
            ->assertCanSeeTableRecords([$murid['m1'], $murid['m4'], $murid['m2'], $murid['m3']], inOrder: true);
    }

    public function test_tombol_buka_mengarah_ke_halaman_ubah_murid(): void
    {
        $murid = $this->empatMurid();
        $this->actingAs($this->operator);

        Livewire::test(KelengkapanData::class)
            ->assertTableActionHasUrl('buka', MuridResource::getUrl('edit', ['record' => $murid['m3']]), record: $murid['m3']);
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
            ->assertCanSeeTableRecords([$murid['m2']]);

        $this->assertSame($sebelum, DB::table('murid')->orderBy('id')->get()->toJson());
    }

    public function test_hanya_operator_dan_admin_yang_dapat_membuka_halaman(): void
    {
        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru, PeranBawaan::Wali] as $peran) {
            $this->actingAs(Akun::factory()->berperan($peran)->create())->get('/staf/kelengkapan-data')->assertForbidden();
        }

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())->get('/staf/kelengkapan-data')->assertOk();
        $this->actingAs($this->operator)->get('/staf/kelengkapan-data')->assertOk();
    }
}
