<?php

namespace Tests\Feature\Wali;

use App\Actions\Wali\SimpanDataTambahanMurid;
use App\Enums\Kesiswaan\CitaCita;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Beranda\BerandaWali;
use App\Livewire\Wali\DataTambahanMurid;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Halaman Data Tambahan di portal wali dan banner pengingatnya (spec 4A.3).
 */
class DataTambahanMuridTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private Akun $wali;

    private Murid $anak;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->anak = $this->buatMurid(['nama_lengkap' => 'Anak Saya', 'status' => StatusMurid::Calon]);
        $this->wali->anak()->attach($this->anak->id);
    }

    /**
     * Enam isian wajib yang sah.
     *
     * @return array<string, string>
     */
    private function isianLengkap(): array
    {
        return [
            'yang_membiayai' => 'orang_tua',
            'status_tempat_tinggal' => 'ayah_kandung',
            'transportasi' => 'jalan_kaki',
            'jarak_ke_sekolah' => 'kurang_5km',
            'waktu_tempuh' => '1_10_menit',
            'lintang' => '-6.2345678',
            'bujur' => '107.1234567',
            'nama_kepala_keluarga' => 'Kepala Uji',
            'cita_cita' => CitaCita::cases()[0]->value,
            'hobi' => 'olahraga',
        ];
    }

    /**
     * Menandai anak sebagai hasil pendaftaran PPDB yang Diterima.
     */
    private function diterimaLewatPpdb(Murid $murid): void
    {
        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $periode = $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);
        $this->buatPendaftaran($periode, StatusPendaftaran::Diterima, akun: $this->wali, ubah: ['murid_id' => $murid->id]);
    }

    public function test_wali_anak_itu_dapat_membuka_halaman_dan_memuat_peta(): void
    {
        $this->actingAs($this->wali)->get(route('portal.data-tambahan', $this->anak->slug))->assertOk()
            ->assertSee('Anak Saya')
            ->assertSee('Gunakan Lokasi Saya')
            ->assertSee('Lokasi Rumah')
            ->assertSee('petaLokasi', false)
            ->assertSee('Yang Membiayai Sekolah');
    }

    public function test_peta_berpusat_di_titik_sekolah_dari_pengaturan(): void
    {
        $this->actingAs($this->wali)->get(route('portal.data-tambahan', $this->anak->slug))->assertOk()
            ->assertSee('[-6.3629569,107.378227]', false);
    }

    public function test_tamu_dialihkan_ke_masuk_dan_anak_orang_lain_atau_calon_wali_mendapat_404(): void
    {
        $this->get(route('portal.data-tambahan', $this->anak->slug))->assertRedirect(route('login'));

        $lain = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->actingAs($lain)->get(route('portal.data-tambahan', $this->anak->slug))->assertNotFound();

        $calonWali = Akun::factory()->create();
        $this->actingAs($calonWali)->get(route('portal.data-tambahan', $this->anak->slug))->assertNotFound();
        $this->actingAs($this->wali)->get('/portal/data-tambahan/zzzzzzzzzzzz')->assertNotFound();
        // Alamat lama dengan id angka tidak lagi dikenal.
        $this->actingAs($this->wali)->get('/portal/data-tambahan/'.$this->anak->id)->assertNotFound();
    }

    /**
     * @return array<string, array{StatusMurid}>
     */
    public static function statusTertutup(): array
    {
        return ['Lulus' => [StatusMurid::Lulus], 'Pindah' => [StatusMurid::Pindah], 'Keluar' => [StatusMurid::Keluar]];
    }

    #[DataProvider('statusTertutup')]
    public function test_murid_yang_sudah_tidak_bersekolah_tidak_dapat_dibuka(StatusMurid $status): void
    {
        $this->anak->forceFill(['status' => $status])->save();

        $this->actingAs($this->wali)->get(route('portal.data-tambahan', $this->anak->slug))->assertNotFound();
    }

    public function test_simpan_sebagian_menyisakan_banner_dan_simpan_lengkap_menghilangkannya(): void
    {
        $this->diterimaLewatPpdb($this->anak);
        $this->actingAs($this->wali);

        Livewire::test(BerandaWali::class)->assertSee('Lengkapi data tambahan Anak Saya')->assertSee('Lengkapi Data');

        Livewire::test(DataTambahanMurid::class, ['murid' => $this->anak->slug])
            ->set('isian.yang_membiayai', 'orang_tua')
            ->set('isian.hobi', 'olahraga')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertDispatched('toast', fn (string $nama, array $parameter): bool => str_contains($parameter['pesan'], 'Masih perlu diisi') && str_contains($parameter['pesan'], 'koordinat rumah'));

        $murid = $this->anak->fresh();
        $this->assertSame('orang_tua', $murid->yang_membiayai->value);
        $this->assertNull($murid->data_tambahan_lengkap_pada);
        Livewire::test(BerandaWali::class)->assertSee('Lengkapi data tambahan Anak Saya');

        $komponen = Livewire::test(DataTambahanMurid::class, ['murid' => $this->anak->slug]);

        foreach ($this->isianLengkap() as $kolom => $nilai) {
            $komponen->set("isian.{$kolom}", $nilai);
        }

        $komponen->call('simpan')->assertHasNoErrors()->assertSee('Data tambahan lengkap');

        $this->assertNotNull($this->anak->fresh()->data_tambahan_lengkap_pada);
        Livewire::test(BerandaWali::class)->assertDontSee('Lengkapi data tambahan Anak Saya');

        Livewire::test(DataTambahanMurid::class, ['murid' => $this->anak->slug])->set('isian.jarak_ke_sekolah', '')->call('simpan');

        $this->assertNull($this->anak->fresh()->data_tambahan_lengkap_pada);
        Livewire::test(BerandaWali::class)->assertSee('Lengkapi data tambahan Anak Saya');
    }

    public function test_kewarganegaraan_dan_domisili_orang_tua_yang_kosong_tampil_dengan_bawaannya(): void
    {
        $this->anak->refresh()->forceFill(['ayah_kewarganegaraan' => null, 'ayah_domisili' => null, 'ibu_status' => 'meninggal', 'ibu_kewarganegaraan' => null])->save();

        Livewire::actingAs($this->wali)->test(DataTambahanMurid::class, ['murid' => $this->anak->slug])
            ->assertSet('isian.ayah_kewarganegaraan', 'wni')
            ->assertSet('isian.ayah_domisili', 'dalam_negeri')
            ->assertSet('isian.ibu_kewarganegaraan', '');
    }

    public function test_banner_hanya_untuk_murid_yang_diterima_lewat_ppdb(): void
    {
        $this->actingAs($this->wali);

        Livewire::test(BerandaWali::class)->assertDontSee('Lengkapi data tambahan');

        $this->diterimaLewatPpdb($this->anak);
        Livewire::test(BerandaWali::class)->assertSee('Lengkapi data tambahan Anak Saya');

        $lain = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->actingAs($lain);
        Livewire::test(BerandaWali::class)->assertDontSee('Anak Saya');
    }

    public function test_wali_tidak_dapat_mengubah_biodata_status_atau_nis_lewat_halaman_ini(): void
    {
        $nama = $this->anak->nama_lengkap;
        $this->actingAs($this->wali);

        Livewire::test(DataTambahanMurid::class, ['murid' => $this->anak->slug])
            ->set('isian.nama_lengkap', 'Nama Diganti')
            ->set('isian.status', 'aktif')
            ->set('isian.nis', '9999')
            ->set('isian.hobi', 'membaca')
            ->call('simpan');

        $murid = $this->anak->fresh();
        $this->assertSame($nama, $murid->nama_lengkap);
        $this->assertSame(StatusMurid::Calon, $murid->status);
        $this->assertNull($murid->nis);
        $this->assertSame('membaca', $murid->hobi->value);

        app(SimpanDataTambahanMurid::class)->handle($this->wali, $this->anak, ['nama_lengkap' => 'Lagi', 'nik' => '3215010101200001', 'ayah_nama' => 'Bukan Wewenang']);
        $murid = $this->anak->fresh();
        $this->assertSame($nama, $murid->nama_lengkap);
        $this->assertNull($murid->nik);
        $this->assertNull($murid->ayah_nama);
    }

    public function test_wali_tidak_dapat_mengisi_anak_orang_lain_dan_id_murid_terkunci(): void
    {
        $anakLain = $this->buatMurid(['nama_lengkap' => 'Anak Orang Lain']);

        try {
            app(SimpanDataTambahanMurid::class)->handle($this->wali, $anakLain, ['hobi' => 'olahraga']);
            $this->fail('Wali anak lain seharusnya ditolak.');
        } catch (AuthorizationException) {
            $this->assertNull($anakLain->fresh()->hobi);
        }

        $this->actingAs($this->wali);
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(DataTambahanMurid::class, ['murid' => $this->anak->slug])->set('muridId', $anakLain->id);
    }

    public function test_bagian_wali_muncul_hanya_jika_ayah_dan_ibu_meninggal_atau_tidak_diketahui(): void
    {
        $this->actingAs($this->wali);

        Livewire::test(DataTambahanMurid::class, ['murid' => $this->anak->slug])->assertDontSee('Data Wali');

        $this->anak->forceFill(['ayah_status' => 'hidup', 'ibu_status' => 'meninggal'])->save();
        Livewire::test(DataTambahanMurid::class, ['murid' => $this->anak->slug])->assertDontSee('Data Wali');

        $this->anak->forceFill(['ayah_status' => 'meninggal', 'ibu_status' => 'tidak_diketahui'])->save();
        Livewire::test(DataTambahanMurid::class, ['murid' => $this->anak->slug])
            ->assertSee('Data Wali')
            ->set('isian.wali_nama', 'Paman Budi')
            ->set('isian.wali_no_hp', '081234567890')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('Paman Budi', $this->anak->fresh()->wali_nama);

        $this->anak->forceFill(['ibu_status' => 'hidup'])->save();
        Livewire::test(DataTambahanMurid::class, ['murid' => $this->anak->slug])->assertDontSee('Data Wali')->call('simpan');

        $this->assertNull($this->anak->fresh()->wali_nama, 'Data wali gugur jika salah satu orang tua masih hidup.');
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function isianTidakSah(): array
    {
        return [
            'lintang tanpa bujur' => [['lintang' => '-6.2', 'bujur' => ''], 'bujur'],
            'bujur tanpa lintang' => [['lintang' => '', 'bujur' => '107.1'], 'lintang'],
            'lintang di luar Indonesia' => [['lintang' => '45', 'bujur' => '107'], 'lintang'],
            'bujur di luar Indonesia' => [['lintang' => '-6', 'bujur' => '10'], 'bujur'],
            'pilihan di luar daftar' => [['transportasi' => 'roket'], 'transportasi'],
            'imunisasi di luar daftar' => [['imunisasi' => ['cacar_air']], 'imunisasi.0'],
        ];
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    #[DataProvider('isianTidakSah')]
    public function test_isian_tidak_sah_ditolak_di_server_dan_ditampilkan_di_bawah_isian(array $ubah, string $kolomGalat): void
    {
        $this->actingAs($this->wali);
        $komponen = Livewire::test(DataTambahanMurid::class, ['murid' => $this->anak->slug]);

        foreach ($ubah as $kolom => $nilai) {
            $komponen->set("isian.{$kolom}", $nilai);
        }

        $komponen->call('simpan')->assertHasErrors("isian.{$kolomGalat}");

        try {
            app(SimpanDataTambahanMurid::class)->handle($this->wali, $this->anak, $ubah);
            $this->fail('Isian tidak sah seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kolomGalat, $e->errors());
        }
    }

    public function test_koordinat_tidak_masuk_log_aktivitas_dan_pengisian_tercatat(): void
    {
        app(SimpanDataTambahanMurid::class)->handle($this->wali, $this->anak, $this->isianLengkap());
        app(SimpanDataTambahanMurid::class)->handle($this->wali, $this->anak, ['lintang' => '-6.9999999', 'bujur' => '106.9999999']);

        $log = LogAktivitas::query()->where('subjek_id', $this->anak->id)->get();
        $this->assertNotEmpty($log);
        $this->assertSame($this->wali->id, $log->first()->akun_id);

        $semua = $log->map(fn (LogAktivitas $baris): string => json_encode([$baris->keterangan, $baris->nilai_lama, $baris->nilai_baru]))->implode(' ');

        foreach (['-6.2345678', '107.1234567', '-6.9999999', '106.9999999'] as $nilai) {
            $this->assertStringNotContainsString($nilai, $semua);
        }

        $this->assertStringContainsString('mengisi data tambahan', $semua);
    }

    public function test_koordinat_tidak_tampil_di_panel_bagi_wali_kelas_dan_dibuka_untuk_operator(): void
    {
        $this->anak->forceFill($this->isianLengkap() + ['status' => StatusMurid::Aktif])->save();
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $kelas = $this->buatKelas($tahun, 'A1');
        $this->tempatkan($this->anak, $kelas, '2026-07-12');
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $this->buatPenugasan($kelas, $guru, JenisPenugasan::WaliKelas, '2026-07-12');

        $this->actingAs($guru)->get("/staf/murid/{$this->anak->id}")->assertOk()->assertDontSee('-6.2345678');
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create())->get("/staf/murid/{$this->anak->id}")->assertOk()->assertSee('-6.2345678');
    }
}
