<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\EksporEmisMurid;
use App\Enums\Kesiswaan\Agama;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\PekerjaanOrangTua;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\Murid\Pages\DaftarMurid;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Ekspor\BukuEmisMurid;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Ekspor EMIS murid (spec 5.4): nama dan urutan kolom sama dengan layar dan ekspor EMIS, isi sel benar, kolom wali
 * terisi dari orang tua jika wali tidak dicatat, dan hanya pemegang `murid.ekspor` yang dapat mengunduh.
 */
class EksporEmisMuridTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    /** Baris judul ekspor Daftar Siswa EMIS (referensi/emis/unduhan), tanpa data murid. */
    private const JUDUL_EMIS = ['No', 'Nama Lengkap', 'NISN', 'NIK', 'Tempat Lahir', 'Tanggal Lahir', 'Tingkat - Rombel', 'Umur', 'Status', 'Jenis Kelamin', 'Alamat', 'No Telepon', 'Kebutuhan Khusus', 'Disabilitas', 'Nomor KIP/PIP', 'Nama Ayah Kandung', 'Nama Ibu Kandung', 'Nama Wali'];

    private Akun $operator;

    private Kelas $a1;

    private Kelas $b1;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-20 09:00:00');

        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->a1 = $this->buatKelas($tahun, 'Adh Dhuha');
        $this->b1 = $this->buatKelas($tahun, 'An-Nur', 'B');
    }

    /**
     * Membaca isi berkas hasil ekspor sebagai buku kerja.
     */
    private function baca(string $isi): Spreadsheet
    {
        $jalur = tempnam(sys_get_temp_dir(), 'ujiemis');
        file_put_contents($jalur, $isi);
        $buku = IOFactory::load($jalur);
        @unlink($jalur);

        return $buku;
    }

    /**
     * Murid Aktif lengkap di kelas A1.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function muridLengkap(array $ubah = []): Murid
    {
        $murid = $this->buatMurid(array_merge([
            'nama_lengkap' => 'Aisyah Uji',
            'jenis_kelamin' => JenisKelamin::Perempuan,
            'nisn' => '0012345678',
            'nik' => '3215011203210001',
            'tempat_lahir' => 'Karawang',
            'tanggal_lahir' => '2021-09-14',
            'agama' => Agama::Islam,
            'no_kk' => '3215010000000001',
            'ayah_status' => StatusOrangTua::Hidup,
            'ayah_nama' => 'Ayah Uji',
            'ayah_no_hp' => '081234567890',
            'ayah_pekerjaan' => PekerjaanOrangTua::Wiraswasta,
            'ibu_status' => StatusOrangTua::Hidup,
            'ibu_nama' => 'Ibu Uji',
            'ibu_no_hp' => '081200000000',
            'alamat_jalan' => 'Jl. Uji No. 1',
            'alamat_rt' => '003',
            'alamat_rw' => '012',
        ], $ubah));
        $this->tempatkan($murid, $this->a1, '2026-07-12');

        return $murid;
    }

    public function test_judul_lembar_ringkas_sama_dengan_ekspor_daftar_siswa_emis(): void
    {
        $this->assertSame(self::JUDUL_EMIS, BukuEmisMurid::judulRingkas());
    }

    public function test_urutan_kolom_lembar_layar_mengikuti_tab_siswa_orang_tua_lalu_alamat(): void
    {
        $this->muridLengkap();
        $hasil = app(EksporEmisMurid::class)->handle($this->operator);
        $buku = $this->baca($hasil['isi']);
        $layar = $buku->getSheetByName(BukuEmisMurid::LEMBAR_LAYAR);

        $this->assertSame([BukuEmisMurid::LEMBAR_LAYAR, BukuEmisMurid::LEMBAR_RINGKAS], $buku->getSheetNames());

        $kelompok = [];

        foreach ($layar->getRowIterator(1, 1) as $baris) {
            foreach ($baris->getCellIterator() as $sel) {
                if ($sel->getValue() !== null) {
                    $kelompok[] = $sel->getValue();
                }
            }
        }

        $this->assertSame(
            ['Data Siswa', 'Data Orang Tua - Ayah Kandung', 'Data Orang Tua - Ibu Kandung', 'Data Orang Tua - Wali', 'Data Alamat - Ayah Kandung', 'Data Alamat - Ibu Kandung', 'Data Alamat - Siswa'],
            $kelompok,
        );

        $judul = BukuEmisMurid::judulLayar();
        $this->assertSame('Nama Lengkap', $judul[0]);
        $this->assertSame('Nama Lengkap', $layar->getCell('A2')->getValue());
        $this->assertSame($judul[array_search('NIK', $judul, true)], 'NIK');
        $this->assertLessThan(array_search('Nama Lengkap Ayah Kandung', $judul, true), array_search('No KK', $judul, true));
        $this->assertLessThan(array_search('Status Tempat Tinggal', $judul, true), array_search('Nomor PKH', $judul, true));
        $this->assertSame($layar->getHighestColumn(), Coordinate::stringFromColumnIndex(count($judul)));
    }

    public function test_isi_sel_layar_dan_ringkas_benar(): void
    {
        $this->muridLengkap();
        $buku = $this->baca(app(EksporEmisMurid::class)->handle($this->operator)['isi']);
        $layar = $buku->getSheetByName(BukuEmisMurid::LEMBAR_LAYAR);
        $ringkas = $buku->getSheetByName(BukuEmisMurid::LEMBAR_RINGKAS);

        $this->assertSame(self::JUDUL_EMIS, array_values(array_map(fn ($sel) => $sel->getValue(), iterator_to_array($ringkas->getRowIterator(1, 1)->current()->getCellIterator()))));

        // NIK dan NISN tetap teks utuh, nol di depan tidak hilang.
        $this->assertSame('3215011203210001', (string) $ringkas->getCell('D2')->getValue());
        $this->assertSame('0012345678', (string) $ringkas->getCell('C2')->getValue());
        $this->assertSame('s', $ringkas->getCell('D2')->getDataType());
        $this->assertSame(1, $ringkas->getCell('A2')->getValue());
        $this->assertSame('Aisyah Uji', $ringkas->getCell('B2')->getValue());
        $this->assertSame('Perempuan', $ringkas->getCell('J2')->getValue());
        $this->assertSame('Aktif', $ringkas->getCell('I2')->getValue());
        $this->assertSame(Tingkat::query()->where('kode', 'A')->value('nama').' - Adh Dhuha', $ringkas->getCell('G2')->getValue());
        // 14/09/2021 sampai 20/05/2027.
        $this->assertSame('5 th, 8 bln', $ringkas->getCell('H2')->getValue());
        $this->assertSame('081234567890', (string) $ringkas->getCell('L2')->getValue());
        $this->assertSame('Ayah Uji', $ringkas->getCell('P2')->getValue());
        $this->assertSame('Ibu Uji', $ringkas->getCell('Q2')->getValue());
        $this->assertTrue($ringkas->getCell('F2')->getStyle()->getNumberFormat()->getFormatCode() === 'dd/mm/yyyy');

        $judul = BukuEmisMurid::judulLayar();
        $sel = fn (string $nama) => $layar->getCell(Coordinate::stringFromColumnIndex(array_search($nama, $judul, true) + 1).'3')->getValue();

        $this->assertSame('Islam', $sel('Agama'));
        $this->assertSame('Perempuan', $sel('Jenis Kelamin'));
        $this->assertSame('3215010000000001', (string) $sel('No KK'));
        $this->assertSame('Masih hidup', $sel('Status Ayah Kandung'));
        $this->assertSame(PekerjaanOrangTua::Wiraswasta->label(), $sel('Pekerjaan Utama Ayah Kandung'));
        // Alamat ayah kosong berarti sama dengan alamat anak.
        $this->assertStringContainsString('Jl. Uji No. 1', (string) $sel('Alamat Ayah Kandung'));
        $this->assertSame('003', (string) $sel('RT'));
    }

    public function test_isian_berawalan_sama_dengan_tetap_teks_bukan_rumus(): void
    {
        // Spec 10.1: isian dari wali tidak boleh berjalan sebagai rumus saat Excel dibuka staf.
        $this->muridLengkap(['nama_lengkap' => '=HYPERLINK("http://contoh.test","klik")', 'ayah_nama' => '=1+1']);
        $ringkas = $this->baca(app(EksporEmisMurid::class)->handle($this->operator)['isi'])->getSheetByName(BukuEmisMurid::LEMBAR_RINGKAS);

        $this->assertSame('s', $ringkas->getCell('B2')->getDataType());
        $this->assertSame('=HYPERLINK("http://contoh.test","klik")', $ringkas->getCell('B2')->getValue());
        $this->assertSame('s', $ringkas->getCell('P2')->getDataType());
        $this->assertSame('=1+1', $ringkas->getCell('P2')->getValue());
    }

    public function test_wali_terisi_dari_orang_tua_yang_masih_hidup_atau_dari_kolom_wali(): void
    {
        $this->muridLengkap(['nama_lengkap' => 'A Ayah']);
        $ibu = $this->muridLengkap(['nama_lengkap' => 'B Ibu', 'nik' => '3215011203210002', 'nisn' => '0012345679', 'ayah_status' => StatusOrangTua::Meninggal]);
        $wali = $this->muridLengkap([
            'nama_lengkap' => 'C Wali', 'nik' => '3215011203210003', 'nisn' => '0012345680',
            'ayah_status' => StatusOrangTua::Meninggal, 'ibu_status' => StatusOrangTua::TidakDiketahui,
            'wali_nama' => 'Paman Uji', 'wali_no_hp' => '089900000000',
        ]);

        $this->assertSame('Ibu Uji', BukuEmisMurid::isianWali($ibu, 'nama'));
        $this->assertSame('Paman Uji', BukuEmisMurid::isianWali($wali, 'nama'));

        $buku = $this->baca(app(EksporEmisMurid::class)->handle($this->operator)['isi']);
        $ringkas = $buku->getSheetByName(BukuEmisMurid::LEMBAR_RINGKAS);
        $nama = [];

        foreach ([2, 3, 4] as $baris) {
            $nama[$ringkas->getCell("B{$baris}")->getValue()] = $ringkas->getCell("R{$baris}")->getValue();
        }

        $this->assertSame(['A Ayah' => 'Ayah Uji', 'B Ibu' => 'Ibu Uji', 'C Wali' => 'Paman Uji'], $nama);
    }

    public function test_nomor_telepon_turun_dari_ayah_ke_ibu_ke_wali(): void
    {
        $this->muridLengkap(['nama_lengkap' => 'A Ibu', 'ayah_no_hp' => null]);
        $buku = $this->baca(app(EksporEmisMurid::class)->handle($this->operator)['isi']);

        $this->assertSame('081200000000', (string) $buku->getSheetByName(BukuEmisMurid::LEMBAR_RINGKAS)->getCell('L2')->getValue());
    }

    public function test_cakupan_dan_kelas_memilih_murid(): void
    {
        $this->muridLengkap(['nama_lengkap' => 'Aktif Satu']);
        $this->buatMurid(['nama_lengkap' => 'Calon Satu', 'status' => StatusMurid::Calon]);
        $this->buatMurid(['nama_lengkap' => 'Lulus Satu', 'status' => StatusMurid::Lulus]);
        $b = $this->buatMurid(['nama_lengkap' => 'Aktif Dua']);
        $this->tempatkan($b, $this->b1, '2026-07-12');
        $aksi = app(EksporEmisMurid::class);
        $nama = fn (array $hasil): array => collect(range(2, 1 + $hasil['jumlah']))
            ->map(fn (int $baris) => $this->baca($hasil['isi'])->getSheetByName(BukuEmisMurid::LEMBAR_RINGKAS)->getCell("B{$baris}")->getValue())->sort()->values()->all();

        $this->assertSame(['Aktif Dua', 'Aktif Satu'], $nama($aksi->handle($this->operator)));
        $this->assertSame(['Aktif Dua', 'Aktif Satu', 'Calon Satu'], $nama($aksi->handle($this->operator, ['cakupan' => EksporEmisMurid::CAKUPAN_AKTIF_CALON])));
        $this->assertSame(['Aktif Dua', 'Aktif Satu', 'Calon Satu', 'Lulus Satu'], $nama($aksi->handle($this->operator, ['cakupan' => EksporEmisMurid::CAKUPAN_SEMUA])));
        $this->assertSame(['Aktif Satu'], $nama($aksi->handle($this->operator, ['kelas_id' => $this->a1->id])));
    }

    public function test_tanpa_murid_yang_cocok_ditolak(): void
    {
        $this->expectException(ValidationException::class);

        app(EksporEmisMurid::class)->handle($this->operator, ['kelas_id' => $this->b1->id]);
    }

    public function test_pilihan_cakupan_tidak_sah_ditolak(): void
    {
        $this->muridLengkap();

        $this->expectException(ValidationException::class);

        app(EksporEmisMurid::class)->handle($this->operator, ['cakupan' => 'ngawur']);
    }

    /**
     * @return array<string, array{PeranBawaan, bool}>
     */
    public static function peran(): array
    {
        return [
            'Admin' => [PeranBawaan::Admin, true],
            'Operator' => [PeranBawaan::Operator, true],
            'Kepala RA' => [PeranBawaan::KepalaRa, false],
            'Bendahara' => [PeranBawaan::Bendahara, false],
            'Guru' => [PeranBawaan::Guru, false],
            'Wali' => [PeranBawaan::Wali, false],
        ];
    }

    #[DataProvider('peran')]
    public function test_hanya_pemegang_izin_ekspor_yang_boleh(PeranBawaan $peran, bool $boleh): void
    {
        $this->muridLengkap();
        $akun = Akun::factory()->berperan($peran)->create();

        if (! $boleh) {
            $this->expectException(AuthorizationException::class);
        }

        $hasil = app(EksporEmisMurid::class)->handle($akun);

        $this->assertSame(1, $hasil['jumlah']);
    }

    public function test_ekspor_dicatat_di_log_tanpa_koordinat(): void
    {
        $this->muridLengkap(['lintang' => '-6.3012345', 'bujur' => '107.3012345']);

        app(EksporEmisMurid::class)->handle($this->operator, ['cakupan' => EksporEmisMurid::CAKUPAN_SEMUA]);

        $log = LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->latest('id')->firstOrFail();

        $this->assertSame($this->operator->id, $log->akun_id);
        $this->assertStringContainsString('1 murid', $log->keterangan);
        $this->assertStringNotContainsString('-6.3012345', json_encode($log->toArray()));
    }

    public function test_koordinat_ikut_di_lembar_layar(): void
    {
        $this->muridLengkap(['lintang' => '-6.3012345', 'bujur' => '107.3012345']);
        $buku = $this->baca(app(EksporEmisMurid::class)->handle($this->operator)['isi']);
        $judul = BukuEmisMurid::judulLayar();
        $huruf = Coordinate::stringFromColumnIndex(array_search('Koordinat Alamat', $judul, true) + 1);

        $this->assertSame('-6.3012345, 107.3012345', $buku->getSheetByName(BukuEmisMurid::LEMBAR_LAYAR)->getCell($huruf.'3')->getValue());
    }

    public function test_tombol_di_halaman_murid_terlihat_dan_mengunduh_bagi_operator(): void
    {
        $this->muridLengkap();
        $this->actingAs($this->operator);

        Livewire::test(DaftarMurid::class)
            ->assertActionVisible(TestAction::make('eksporEmis')->table())
            ->callAction(TestAction::make('eksporEmis')->table(), ['cakupan' => EksporEmisMurid::CAKUPAN_AKTIF])
            ->assertFileDownloaded('ekspor-emis-murid-'.now()->format('Y-m-d').'.xlsx');
    }

    public function test_jendela_ekspor_emis_terisi_awal_dari_tab_dan_saringan_kelas(): void
    {
        $this->muridLengkap();
        $this->actingAs($this->operator);

        Livewire::test(DaftarMurid::class)
            ->set('activeTab', StatusMurid::Calon->value)
            ->mountAction(TestAction::make('eksporEmis')->table())
            ->assertSchemaStateSet(['cakupan' => EksporEmisMurid::CAKUPAN_AKTIF_CALON, 'kelas_id' => null]);

        Livewire::test(DaftarMurid::class)
            ->set('activeTab', 'semua')
            ->set('tableFilters.kelas.value', (string) $this->b1->id)
            ->mountAction(TestAction::make('eksporEmis')->table())
            ->assertSchemaStateSet(['cakupan' => EksporEmisMurid::CAKUPAN_SEMUA, 'kelas_id' => $this->b1->id]);
    }

    public function test_tombol_tidak_terlihat_bagi_bendahara(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());

        Livewire::test(DaftarMurid::class)->assertActionHidden(TestAction::make('eksporEmis')->table());
    }
}
