<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\SiapkanDataUji;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\Semester;
use App\Models\Sistem\Akun;
use App\Notifications\Absensi\LupaAbsenPulang;
use App\Support\Impor\PembacaSaldoTabungan;
use App\Support\Impor\PembacaTunggakan;
use App\Support\Impor\PilihanMuridImpor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Perintah `telaga:siapkan-uji` (bagian N skenario uji manual): penjaga lingkungan dan hasil tiap butir.
 * Hari uji: Jumat 20/08/2027 pukul 10.00, di dalam semester Ganjil 2027/2028.
 */
class SiapkanDataUjiTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-20 10:00:00');
        Cache::flush();
    }

    /**
     * Membuat akun pegawai dengan username tertentu.
     */
    private function pegawai(string $username): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Guru)->create(['username' => $username, 'wajib_absen' => true]);
    }

    public function test_menolak_lingkungan_produksi(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('telaga:siapkan-uji', ['butir' => 'N1'])
            ->expectsOutputToContain('tidak boleh dijalankan di produksi')
            ->assertFailed();
    }

    public function test_menolak_basis_data_selain_milik_pengembang(): void
    {
        $asli = DB::connection()->getDatabaseName();
        DB::connection()->setDatabaseName('telaga_produksi');

        try {
            $this->artisan('telaga:siapkan-uji', ['butir' => 'N1'])
                ->expectsOutputToContain('bukan basis data pengembang')
                ->assertFailed();
        } finally {
            DB::connection()->setDatabaseName($asli);
        }
    }

    public function test_butir_tidak_dikenal_ditolak_dan_tanpa_butir_menampilkan_daftar(): void
    {
        $this->artisan('telaga:siapkan-uji', ['butir' => 'N99'])->expectsOutputToContain('Butir tidak dikenal')->assertFailed();
        $this->artisan('telaga:siapkan-uji')->expectsOutputToContain('N1  ')->assertSuccessful();
    }

    public function test_n1_menghapus_catatan_hari_kerja_terakhir_dan_hari_itu_tanpa_keterangan(): void
    {
        $guru = $this->pegawai('gurub1');
        AbsensiPegawai::query()->create(['akun_id' => $guru->id, 'tanggal' => '2027-08-19', 'jam_masuk' => '07:00:00']);

        $this->artisan('telaga:siapkan-uji', ['butir' => 'N1'])->expectsOutputToContain('19/08/2027')->assertSuccessful();

        $this->assertSame(0, AbsensiPegawai::query()->where('akun_id', $guru->id)->count());
        $this->assertSame('2027-08-19', $guru->fresh()->wajib_absen_sejak->toDateString());
    }

    public function test_n1_melewati_akhir_pekan(): void
    {
        $guru = $this->pegawai('gurub1');
        Carbon::setTestNow('2027-08-23 10:00:00');
        AbsensiPegawai::query()->create(['akun_id' => $guru->id, 'tanggal' => '2027-08-20', 'jam_masuk' => '07:00:00']);

        $this->artisan('telaga:siapkan-uji', ['butir' => 'N1'])->expectsOutputToContain('20/08/2027')->assertSuccessful();

        $this->assertSame(0, AbsensiPegawai::query()->where('akun_id', $guru->id)->count());
    }

    public function test_n2_belum_waktunya_dan_n3_sudah_waktunya_untuk_pengingat_pulang(): void
    {
        $guru = $this->pegawai('gurua2');

        $this->artisan('telaga:siapkan-uji', ['butir' => 'N2'])->expectsOutputToContain('terkirim ke 0 pegawai')->assertSuccessful();
        $this->assertSame(0, $guru->notifications()->where('type', LupaAbsenPulang::class)->count());
        $this->assertSame('10:30:00', AbsensiPegawai::query()->where('akun_id', $guru->id)->value('jam_pulang_resmi'));

        $this->artisan('telaga:siapkan-uji', ['butir' => 'N3'])->expectsOutputToContain('terkirim ke 1 pegawai')->assertSuccessful();
        $this->assertSame(1, $guru->notifications()->where('type', LupaAbsenPulang::class)->count());
        $this->assertSame(1, AbsensiPegawai::query()->where('akun_id', $guru->id)->count());

        // Dijalankan ulang: notifikasi lama dihapus dan satu notifikasi baru terkirim, bukan dua.
        $this->artisan('telaga:siapkan-uji', ['butir' => 'N3'])->assertSuccessful();
        $this->assertSame(1, $guru->notifications()->where('type', LupaAbsenPulang::class)->count());
    }

    public function test_n4_dan_n5_mengatur_tanggal_pembagian_rapor(): void
    {
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $semester = Semester::query()->where('tahun_ajaran_id', $tahun->id)->orderBy('tanggal_mulai')->firstOrFail();

        $this->artisan('telaga:siapkan-uji', ['butir' => 'N4'])->expectsOutputToContain('21/08/2027')->assertSuccessful();
        $this->assertSame('2027-08-21', $semester->fresh()->tanggal_pembagian_rapor->toDateString());

        $this->artisan('telaga:siapkan-uji', ['butir' => 'N5'])->expectsOutputToContain('20/08/2027')->assertSuccessful();
        $this->assertSame('2027-08-20', $semester->fresh()->tanggal_pembagian_rapor->toDateString());
    }

    public function test_n4_gagal_jika_tidak_ada_semester_berjalan(): void
    {
        $this->artisan('telaga:siapkan-uji', ['butir' => 'N4'])->expectsOutputToContain('Tidak ada semester')->assertFailed();
    }

    public function test_n6_dan_n7_mengubah_tanggal_mulai_tahun_berikutnya_dan_dapat_dipulihkan(): void
    {
        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $berikut = $this->buatTahun(2027);
        $asli = $berikut->tanggal_mulai->toDateString();
        $this->pegawai('admin');

        $this->artisan('telaga:siapkan-uji', ['butir' => 'N6'])->assertSuccessful();
        $this->assertSame('2027-09-03', $berikut->fresh()->tanggal_mulai->toDateString());

        $this->artisan('telaga:siapkan-uji', ['butir' => 'N7'])->assertSuccessful();
        $this->assertSame('2027-08-17', $berikut->fresh()->tanggal_mulai->toDateString());

        $this->artisan('telaga:siapkan-uji', ['butir' => 'N6', '--pulihkan' => true])->expectsOutputToContain($asli)->assertSuccessful();
        $this->assertSame($asli, $berikut->fresh()->tanggal_mulai->toDateString());

        $this->artisan('telaga:siapkan-uji', ['butir' => 'N7', '--pulihkan' => true])->expectsOutputToContain('Tidak ada nilai asli')->assertSuccessful();
    }

    public function test_n8_menutup_periode_yang_lewat_tanggal_tutup_dan_dapat_dipulihkan(): void
    {
        $periode = $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);
        $periode->update(['tanggal_tutup' => '2027-12-31']);

        $this->artisan('telaga:siapkan-uji', ['butir' => 'N8'])->assertSuccessful();
        $this->assertSame(StatusPeriodePpdb::Ditutup, $periode->fresh()->status);
        $this->assertSame('2027-08-19', $periode->fresh()->tanggal_tutup->toDateString());

        $this->artisan('telaga:siapkan-uji', ['butir' => 'N8', '--pulihkan' => true])->assertSuccessful();
        $this->assertSame('2027-12-31', $periode->fresh()->tanggal_tutup->toDateString());
    }

    public function test_n9_menulis_berkas_impor_keuangan_yang_terbaca_untuk_murid_impor_satu(): void
    {
        $folder = sys_get_temp_dir().'/uji-impor-'.uniqid();
        config(['telaga.folder_berkas_uji' => $folder]);

        $this->artisan('telaga:siapkan-uji', ['butir' => 'N9'])->expectsOutputToContain('Kerjakan C21')->assertFailed();

        $murid = Murid::factory()->create(['nama_lengkap' => 'Impor Satu']);
        $this->artisan('telaga:siapkan-uji', ['butir' => 'N9'])->expectsOutputToContain("#{$murid->id}")->assertSuccessful();

        $tunggakan = app(PembacaTunggakan::class)->baca("{$folder}/impor-tunggakan-berhasil.xlsx");
        $this->assertCount(1, $tunggakan);
        $this->assertSame('160000', $tunggakan[0]['nilai']['sisa']);
        $this->assertSame($murid->id, PilihanMuridImpor::cari($tunggakan[0]['nilai']['murid'])->id);
        $this->assertCount(2, app(PembacaTunggakan::class)->baca("{$folder}/impor-tunggakan-salah.xlsx"));

        $saldo = app(PembacaSaldoTabungan::class)->baca("{$folder}/impor-saldo-awal-berhasil.xlsx");
        $this->assertSame('25000', $saldo[0]['nilai']['saldo']);

        File::deleteDirectory($folder);
    }

    public function test_butir_tanpa_yang_perlu_dipulihkan_ditolak(): void
    {
        $this->artisan('telaga:siapkan-uji', ['butir' => 'N1', '--pulihkan' => true])
            ->expectsOutputToContain('tidak punya yang perlu dipulihkan')
            ->assertFailed();
    }

    public function test_daftar_butir_lengkap(): void
    {
        $this->assertSame(['N1', 'N2', 'N3', 'N4', 'N5', 'N6', 'N7', 'N8', 'N9'], array_keys(SiapkanDataUji::BUTIR));
    }
}
