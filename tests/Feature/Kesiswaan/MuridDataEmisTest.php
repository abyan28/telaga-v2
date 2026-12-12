<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\SimpanMurid;
use App\Actions\Ppdb\PeriksaNikAnak;
use App\Enums\Kesiswaan\CitaCita;
use App\Enums\Kesiswaan\Disabilitas;
use App\Enums\Kesiswaan\Hobi;
use App\Enums\Kesiswaan\JenisImunisasi;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\KebutuhanKhusus;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Impor\KolomImporMurid;
use App\Support\Kesiswaan\KelengkapanDataTambahan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Kolom murid untuk EMIS: kebutuhan khusus, disabilitas, data tambahan, wali, kewarganegaraan orang tua, dan
 * pemeriksaan NIK anak (spec 4A.2).
 */
class MuridDataEmisTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private function operator(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    /**
     * Enam isian wajib data tambahan yang sah.
     *
     * @return array<string, mixed>
     */
    private function dataTambahanLengkap(): array
    {
        return [
            'yang_membiayai' => 'orang_tua',
            'status_tempat_tinggal' => 'ayah_kandung',
            'transportasi' => 'jalan_kaki',
            'jarak_ke_sekolah' => 'kurang_5km',
            'waktu_tempuh' => '1_10_menit',
            'lintang' => '-6.2345678',
            'bujur' => '107.1234567',
            'nama_kepala_keluarga' => 'Santoso',
            'cita_cita' => CitaCita::cases()[0]->value,
            'hobi' => Hobi::cases()[0]->value,
        ];
    }

    public function test_kebutuhan_khusus_dan_disabilitas_bawaannya_tidak_ada(): void
    {
        $murid = app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid())->fresh();

        $this->assertSame(KebutuhanKhusus::TidakAda, $murid->kebutuhan_khusus);
        $this->assertSame(Disabilitas::TidakAda, $murid->disabilitas);

        $murid = app(SimpanMurid::class)->handle($this->operator(), ['kebutuhan_khusus' => '', 'disabilitas' => 'tuna_rungu'], $murid)->fresh();

        $this->assertSame(KebutuhanKhusus::TidakAda, $murid->kebutuhan_khusus, 'Isian kosong kembali ke Tidak Ada.');
        $this->assertSame(Disabilitas::TunaRungu, $murid->disabilitas);
    }

    public function test_pilihan_di_luar_daftar_ditolak(): void
    {
        foreach (['kebutuhan_khusus', 'disabilitas', 'yang_membiayai', 'status_tempat_tinggal', 'transportasi', 'jarak_ke_sekolah', 'waktu_tempuh', 'cita_cita', 'hobi', 'ayah_domisili', 'ibu_kewarganegaraan'] as $kolom) {
            try {
                app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid([$kolom => 'bukan-pilihan']));
                $this->fail("{$kolom} di luar pilihan seharusnya ditolak.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($kolom, $e->errors());
            }
        }
    }

    public function test_data_tambahan_tersimpan_dan_kelengkapan_ditandai_lalu_dicabut(): void
    {
        $murid = app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid($this->dataTambahanLengkap() + [
            'nama_kepala_keluarga' => 'Santoso',
            'nomor_kip' => '123456',
            'cita_cita' => 'dokter',
            'hobi' => 'olahraga',
            'imunisasi' => ['hepatitis_b', 'polio', 'polio', ''],
            'ayah_kewarganegaraan' => 'wni',
            'ayah_domisili' => 'luar_negeri',
        ]))->fresh();

        $this->assertSame('-6.2345678', $murid->lintang);
        $this->assertSame('107.1234567', $murid->bujur);
        $this->assertSame('Santoso', $murid->nama_kepala_keluarga);
        $this->assertSame([JenisImunisasi::HepatitisB->value, JenisImunisasi::Polio->value], $murid->imunisasi);
        $this->assertSame('luar_negeri', $murid->ayah_domisili->value);
        $this->assertNotNull($murid->data_tambahan_lengkap_pada);

        try {
            app(SimpanMurid::class)->handle($this->operator(), ['jarak_ke_sekolah' => ''], $murid);
            $this->fail('Isian wajib yang sudah terisi tidak boleh dikosongkan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('jarak_ke_sekolah', $e->errors());
        }
    }

    public function test_murid_tanpa_data_tambahan_belum_lengkap_dan_koordinat_dihitung_berpasangan(): void
    {
        $murid = app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid())->fresh();

        $this->assertNull($murid->data_tambahan_lengkap_pada);
        $this->assertCount(9, KelengkapanDataTambahan::yangKosong($murid));
        $this->assertContains('koordinat rumah', KelengkapanDataTambahan::yangKosong($murid));
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function koordinatTidakSah(): array
    {
        return [
            'lintang tanpa bujur' => [['lintang' => '-6.2'], 'bujur'],
            'bujur tanpa lintang' => [['bujur' => '107.1'], 'lintang'],
            'lintang di luar Indonesia' => [['lintang' => '45', 'bujur' => '107'], 'lintang'],
            'bujur di luar Indonesia' => [['lintang' => '-6', 'bujur' => '10'], 'bujur'],
            'lintang bukan angka' => [['lintang' => 'abc', 'bujur' => '107'], 'lintang'],
        ];
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    #[DataProvider('koordinatTidakSah')]
    public function test_koordinat_harus_berpasangan_dan_di_wilayah_indonesia(array $ubah, string $kolomGalat): void
    {
        try {
            app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid($ubah));
            $this->fail('Koordinat tidak sah seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kolomGalat, $e->errors());
        }
    }

    public function test_koordinat_tidak_masuk_log_aktivitas(): void
    {
        $murid = app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid($this->dataTambahanLengkap()));
        app(SimpanMurid::class)->handle($this->operator(), ['lintang' => '-6.9999999', 'bujur' => '106.9999999'], $murid);

        $semua = LogAktivitas::query()->get()->map(fn (LogAktivitas $log): string => json_encode([$log->nilai_lama, $log->nilai_baru, $log->data_tambahan]))->implode(' ');

        foreach (['-6.2345678', '107.1234567', '-6.9999999', '106.9999999'] as $nilai) {
            $this->assertStringNotContainsString($nilai, $semua);
        }

        $this->assertStringContainsString('[tersimpan]', $semua);
    }

    public function test_wali_hanya_tersimpan_jika_ayah_dan_ibu_sama_sama_meninggal_atau_tidak_diketahui(): void
    {
        $wali = ['wali_nama' => 'Paman Budi', 'wali_nik' => '3215010101700001', 'wali_pekerjaan' => 'wiraswasta', 'wali_no_hp' => '081234567890'];

        $hidup = app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid($wali + ['ayah_status' => 'hidup', 'ibu_status' => 'meninggal']))->fresh();
        $this->assertNull($hidup->wali_nama, 'Salah satu orang tua masih hidup: data wali dibuang.');
        $this->assertNull($hidup->wali_nik);

        $kosong = app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid($wali))->fresh();
        $this->assertNull($kosong->wali_nama, 'Keadaan orang tua belum diisi: wali tidak dipakai.');

        $yatim = app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid($wali + ['ayah_status' => 'meninggal', 'ibu_status' => 'tidak_diketahui']))->fresh();
        $this->assertSame('Paman Budi', $yatim->wali_nama);
        $this->assertSame('3215010101700001', $yatim->wali_nik);
        $this->assertSame('081234567890', $yatim->wali_no_hp);

        $pulih = app(SimpanMurid::class)->handle($this->operator(), ['ibu_status' => 'hidup'], $yatim)->fresh();
        $this->assertNull($pulih->wali_nama, 'Wali dikosongkan lagi saat salah satu orang tua kembali hidup.');
    }

    public function test_isian_wali_diperiksa_formatnya(): void
    {
        foreach (['wali_nik' => '123', 'wali_no_hp' => '08', 'wali_pendidikan' => 'bukan-pilihan'] as $kolom => $nilai) {
            try {
                app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid([$kolom => $nilai, 'ayah_status' => 'meninggal', 'ibu_status' => 'meninggal']));
                $this->fail("{$kolom} tidak sah seharusnya ditolak.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($kolom, $e->errors());
            }
        }
    }

    public function test_koordinat_hanya_terlihat_pemegang_murid_lihat_bukan_wali_kelas(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $kelas = $this->buatKelas($tahun, 'A1');
        $murid = $this->buatMurid($this->dataTambahanLengkap() + ['nama_lengkap' => 'Murid Peta']);
        $this->tempatkan($murid, $kelas, '2026-07-12');

        $this->actingAs($this->operator())->get("/staf/murid/{$murid->id}")->assertOk()
            ->assertSee('Data Tambahan')
            ->assertSee('-6.2345678, 107.1234567');

        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $this->buatPenugasan($kelas, $guru, JenisPenugasan::WaliKelas, '2026-07-12');

        $this->actingAs($guru)->get("/staf/murid/{$murid->id}")->assertOk()
            ->assertSee('Data Tambahan')
            ->assertDontSee('-6.2345678');
    }

    public function test_template_impor_hanya_menambah_kebutuhan_khusus_dan_disabilitas(): void
    {
        $kunci = array_column(KolomImporMurid::semua(), 'kunci');

        $this->assertContains('kebutuhan_khusus', $kunci);
        $this->assertContains('disabilitas', $kunci);
        $this->assertNotContains('lintang', $kunci);
        $this->assertNotContains('yang_membiayai', $kunci);
    }

    public function test_periksa_nik_staf_melihat_nama_anak_yang_bentrok(): void
    {
        $this->buatMurid(['nama_lengkap' => 'Ani Lestari', 'nik' => '3215010101200001']);
        $periksa = app(PeriksaNikAnak::class);

        $pesan = $periksa->handle($this->operator(), '3215010101200001');

        $this->assertNotNull($pesan);
        $this->assertStringContainsString('Ani Lestari', $pesan);
        $this->assertNull($periksa->handle($this->operator(), '3215010101200009'), 'NIK yang belum dipakai tidak diberi peringatan.');
        $this->assertNull($periksa->handle($this->operator(), '12345'), 'NIK yang belum 16 angka belum diperiksa.');
    }

    public function test_periksa_nik_mengecualikan_murid_yang_sedang_diubah(): void
    {
        $murid = $this->buatMurid(['nik' => '3215010101200001']);

        $this->assertNull(app(PeriksaNikAnak::class)->handle($this->operator(), '3215010101200001', $murid->id));
    }

    public function test_periksa_nik_wali_hanya_disebut_namanya_untuk_anaknya_sendiri(): void
    {
        $wali = Akun::factory()->create();
        $anakSaya = $this->buatMurid(['nama_lengkap' => 'Anak Saya', 'nik' => '3215010101200001']);
        $this->buatMurid(['nama_lengkap' => 'Anak Orang Lain', 'nik' => '3215010101200002']);
        $wali->anak()->attach($anakSaya->id);
        $periksa = app(PeriksaNikAnak::class);

        $pesan = $periksa->handle($wali, '3215010101200001');

        $this->assertNotNull($pesan);
        $this->assertStringContainsString('Anak Saya', $pesan);
        $lain = $periksa->handle($wali, '3215010101200002');
        $this->assertSame(PeriksaNikAnak::PESAN_UMUM, $lain, 'NIK anak orang lain hanya mendapat pesan umum.');
        $this->assertStringNotContainsString('Anak Orang Lain', (string) $lain);
    }
}
