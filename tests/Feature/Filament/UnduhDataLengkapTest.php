<?php

namespace Tests\Feature\Filament;

use App\Actions\Sistem\UnduhDataLengkap;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\Murid\Pages\DaftarMurid;
use App\Filament\Resources\Keuangan\Pembayaran\Pages\ManagePembayaran;
use App\Filament\Resources\Ppdb\Pendaftaran\Pages\ManagePendaftaran;
use App\Filament\Resources\Sistem\Pegawai\Pages\DaftarPegawai;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\Pembayaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Pegawai;
use App\Support\Ekspor\DataLengkap\DataLengkapMurid;
use App\Support\Ekspor\DataLengkap\DataLengkapPembayaran;
use App\Support\Ekspor\DataLengkap\DataLengkapPendaftaran;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPegawaiUji;
use Tests\Support\DataPpdbUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Menu unduh di bilah alat tabel dan "Unduh data lengkap" (Task 11.6): isi berkas, izin, batas data, dan log.
 */
class UnduhDataLengkapTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataPegawaiUji;
    use DataPpdbUji;
    use DataTagihanUji;
    use RefreshDatabase;

    /**
     * Membaca isi berkas hasil unduhan sebagai buku kerja.
     */
    private function baca(string $isi): Spreadsheet
    {
        $jalur = tempnam(sys_get_temp_dir(), 'ujilengkap');
        file_put_contents($jalur, $isi);
        $buku = IOFactory::load($jalur);
        @unlink($jalur);

        return $buku;
    }

    /**
     * Isi satu sel pada lembar tertentu dari berkas hasil unduhan.
     */
    private function sel(Spreadsheet $buku, string $lembar, string $sel): mixed
    {
        return $buku->getSheetByName($lembar)?->getCell($sel)->getValue();
    }

    public function test_menu_unduh_murid_memuat_tabel_ini_data_lengkap_dan_ekspor_emis_bagi_operator(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());
        $this->buatMurid();

        Livewire::test(DaftarMurid::class)
            ->assertActionVisible(TestAction::make('unduh')->table())
            ->assertActionVisible(TestAction::make('unduhLengkap')->table())
            ->assertActionVisible(TestAction::make('eksporEmis')->table())
            ->assertSee('Unduh tabel ini (1 baris)')
            ->assertSee('Unduh data lengkap (1 baris)')
            ->assertSee('Ekspor untuk EMIS');
    }

    public function test_tombol_ekspor_emis_terpisah_di_kepala_halaman_tidak_ada_lagi(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());

        Livewire::test(DaftarMurid::class)->assertActionDoesNotExist('eksporEmis');
    }

    public function test_data_lengkap_tersembunyi_bagi_akun_tanpa_izin(): void
    {
        $this->actingAs(Akun::factory()->create());

        $this->assertFalse(auth()->user()->can('ekspor.data_lengkap'));
    }

    public function test_data_lengkap_murid_memuat_seluruh_isi_rincian_dan_riwayat_kelas(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $kelas = $this->buatKelas($tahun, 'Adh Dhuha');
        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah Uji', 'nis' => '0012', 'nik' => '3215011203210001', 'ayah_nama' => 'Ayah Uji', 'ibu_nama' => 'Ibu Uji']);
        $this->tempatkan($murid, $kelas, '2026-07-15');

        $hasil = app(UnduhDataLengkap::class)->handle($operator, new DataLengkapMurid, Murid::query()->orderBy('nama_lengkap'));

        $this->assertNotNull($hasil);
        $this->assertSame(1, $hasil['jumlah']);
        $this->assertFalse($hasil['terpotong']);
        $this->assertSame('murid-lengkap-'.now()->format('Y-m-d').'.xlsx', $hasil['berkas']);

        $buku = $this->baca($hasil['isi']);
        $judul = $buku->getSheetByName('Murid')->rangeToArray('A4:ZZ4', null, false, false, false)[0];
        $baris = $buku->getSheetByName('Murid')->rangeToArray('A5:ZZ5', null, false, false, false)[0];
        $data = array_combine(array_filter($judul, fn ($j) => $j !== null), array_slice($baris, 0, count(array_filter($judul, fn ($j) => $j !== null))));

        // Isi yang tidak ada di tabel daftar: NIK, ayah, ibu, dan kelas saat ini.
        $this->assertSame('Aisyah Uji', $data['Nama Lengkap']);
        $this->assertSame('3215011203210001', (string) $data['NIK']);
        $this->assertSame('Ayah Uji', $data['Ayah: Nama']);
        $this->assertSame('Ibu Uji', $data['Ibu: Nama']);
        $this->assertSame('Adh Dhuha', $data['Kelas Saat Ini']);
        $this->assertSame('Aktif', $data['Status']);

        $this->assertSame('Adh Dhuha', $this->sel($buku, 'Riwayat Kelas', 'C5'));
    }

    public function test_data_lengkap_mengikuti_kueri_tabel_dan_membatasi_jumlah_baris(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->buatMurid(['nama_lengkap' => 'Aktif Satu', 'status' => StatusMurid::Aktif]);
        $this->buatMurid(['nama_lengkap' => 'Calon Satu', 'status' => StatusMurid::Calon]);

        $hasil = app(UnduhDataLengkap::class)->handle($operator, new DataLengkapMurid, Murid::query()->where('status', StatusMurid::Calon));

        $this->assertSame(1, $hasil['jumlah']);
        $this->assertSame('Calon Satu', $this->sel($this->baca($hasil['isi']), 'Murid', 'I5'));
    }

    public function test_tanpa_baris_mengembalikan_null_dan_tidak_mencatat_log(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        $this->assertNull(app(UnduhDataLengkap::class)->handle($operator, new DataLengkapMurid, Murid::query()));
        $this->assertSame(0, LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->count());
    }

    public function test_pelaku_tanpa_izin_ditolak_dan_tidak_ada_log(): void
    {
        $tanpaIzin = Akun::factory()->create();
        $this->buatMurid();

        $this->expectException(AuthorizationException::class);

        try {
            app(UnduhDataLengkap::class)->handle($tanpaIzin, new DataLengkapMurid, Murid::query());
        } finally {
            $this->assertSame(0, LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->count());
        }
    }

    public function test_unduh_data_lengkap_dari_tabel_murid_mengunduh_berkas_dan_mencatat_log(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->actingAs($operator);
        $this->buatMurid(['nama_lengkap' => 'Aisyah Uji']);

        Livewire::test(DaftarMurid::class)
            ->callAction(TestAction::make('unduhLengkap')->table())
            ->assertFileDownloaded('murid-lengkap-'.now()->format('Y-m-d').'.xlsx');

        $log = LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($operator->id, $log->akun_id);
        $this->assertStringContainsString('mengunduh data lengkap murid (1 baris)', $log->keterangan);
    }

    public function test_guru_mengunduh_data_lengkap_hanya_murid_kelas_yang_diampunya(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $kelasSaya = $this->buatKelas($tahun, 'A1');
        $kelasLain = $this->buatKelas($tahun, 'A2');
        $guru = $this->buatGuru('Bu Siti');
        $this->buatPenugasan($kelasSaya, $guru, JenisPenugasan::WaliKelas, '2026-07-12');
        $muridSaya = $this->buatMurid(['nama_lengkap' => 'Murid Kelas Saya']);
        $muridLain = $this->buatMurid(['nama_lengkap' => 'Murid Kelas Lain']);
        $this->tempatkan($muridSaya, $kelasSaya, '2026-07-12');
        $this->tempatkan($muridLain, $kelasLain, '2026-07-12');
        $this->actingAs($guru);

        Livewire::test(DaftarMurid::class)
            ->assertActionVisible(TestAction::make('unduhLengkap')->table())
            ->assertSee('Unduh data lengkap (1 baris)')
            ->callAction(TestAction::make('unduhLengkap')->table())
            ->assertFileDownloaded('murid-lengkap-'.now()->format('Y-m-d').'.xlsx');

        $this->assertStringContainsString('mengunduh data lengkap murid (1 baris)', LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->latest('id')->value('keterangan'));
    }

    public function test_semua_peran_staf_memegang_izin_tetapi_akun_tanpa_peran_tidak(): void
    {
        foreach ([PeranBawaan::Bendahara, PeranBawaan::KepalaRa, PeranBawaan::Operator, PeranBawaan::Admin, PeranBawaan::Guru] as $peran) {
            $this->assertTrue(Akun::factory()->berperan($peran)->create()->can('ekspor.data_lengkap'), $peran->value);
        }

        $this->assertFalse(Akun::factory()->create()->can('ekspor.data_lengkap'));
    }

    public function test_data_lengkap_pegawai_memuat_data_kepegawaian(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->actingAs($admin);
        $guru = $this->buatPegawai('Bu Guru Uji');
        Pegawai::query()->create(['akun_id' => $guru->id, 'jabatan' => 'Guru Kelas', 'nuptk' => '1234567890123456']);

        Livewire::test(DaftarPegawai::class)
            ->assertActionVisible(TestAction::make('unduhLengkap')->table())
            ->callAction(TestAction::make('unduhLengkap')->table())
            ->assertFileDownloaded('pegawai-lengkap-'.now()->format('Y-m-d').'.xlsx');
    }

    public function test_data_lengkap_pendaftaran_ppdb_memuat_lembar_dokumen_riwayat_dan_tagihan(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->actingAs($admin);
        $this->buatPendaftaran($this->buatPeriode($this->buatTahun(2026, StatusTahunAjaran::Aktif)), ubah: ['nama_lengkap' => 'Calon Uji']);

        $hasil = app(UnduhDataLengkap::class)->handle($admin, new DataLengkapPendaftaran, Pendaftaran::query());

        $buku = $this->baca($hasil['isi']);
        $this->assertSame(['Pendaftaran', 'Dokumen', 'Riwayat Status', 'Tagihan'], $buku->getSheetNames());

        Livewire::test(ManagePendaftaran::class)
            ->assertActionVisible(TestAction::make('unduhLengkap')->table());
    }

    public function test_data_lengkap_pembayaran_memuat_rincian_tagihan(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->actingAs($admin);
        $murid = $this->buatMurid(['nama_lengkap' => 'Anak Bayar']);
        $tagihan = $this->buatTagihanUji($murid);
        $this->bayarUji($tagihan, 10000);

        $hasil = app(UnduhDataLengkap::class)->handle($admin, new DataLengkapPembayaran, Pembayaran::query());

        $buku = $this->baca($hasil['isi']);
        $this->assertSame(['Pembayaran', 'Rincian Tagihan'], $buku->getSheetNames());
        $this->assertSame('Anak Bayar', $this->sel($buku, 'Rincian Tagihan', 'C5'));

        Livewire::test(ManagePembayaran::class)
            ->assertActionVisible(TestAction::make('unduhLengkap')->table());
    }
}
