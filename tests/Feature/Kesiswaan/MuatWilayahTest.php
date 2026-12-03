<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\MuatWilayah;
use App\Console\Commands\MuatWilayahCommand;
use App\Enums\Kesiswaan\TingkatWilayah;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Wilayah;
use App\Models\Sistem\LogAktivitas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataWilayahUji;
use Tests\TestCase;

/**
 * Pemuatan data wilayah dari CSV, perintah artisan, pembuat CSV, dan data asli di repositori (spec 2.1).
 */
class MuatWilayahTest extends TestCase
{
    use DataWilayahUji;
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $berkasSementara = [];

    protected function tearDown(): void
    {
        foreach ($this->berkasSementara as $jalur) {
            @unlink($jalur);
        }

        parent::tearDown();
    }

    /**
     * Memuat baris tertentu dan mengembalikan hasil hitungannya.
     *
     * @param  array<int, array<int, string>>|null  $baris
     * @return array{ditambah: int, diperbarui: int, dinonaktifkan: int}
     */
    private function muat(?array $baris = null): array
    {
        $jalur = $this->tulisCsvWilayahUji($baris);
        $this->berkasSementara[] = $jalur;

        return app(MuatWilayah::class)->handle($jalur);
    }

    public function test_muat_awal_menambah_semua_baris_dengan_tingkat_dan_induk(): void
    {
        $hasil = $this->muat();

        $this->assertSame(['ditambah' => 12, 'diperbarui' => 0, 'dinonaktifkan' => 0], $hasil);
        $this->assertSame(12, Wilayah::query()->count());

        $desa = Wilayah::findOrFail(self::DESA_SUKAMAJU);
        $this->assertSame(TingkatWilayah::Desa, $desa->tingkat);
        $this->assertSame('32.16.10', $desa->kode_induk);
        $this->assertSame('17520', $desa->kode_pos);
        $this->assertTrue($desa->aktif);
        $this->assertNull(Wilayah::findOrFail('32')->kode_induk);
        $this->assertNull(Wilayah::findOrFail(self::DESA_WANASARI)->kode_pos);
    }

    public function test_muat_ulang_tanpa_perubahan_tidak_menggandakan(): void
    {
        $this->muat();
        $hasil = $this->muat();

        $this->assertSame(['ditambah' => 0, 'diperbarui' => 12, 'dinonaktifkan' => 0], $hasil);
        $this->assertSame(12, Wilayah::query()->count());
    }

    public function test_nama_dan_kode_pos_yang_berubah_diperbarui(): void
    {
        $this->muat();
        $baris = $this->barisWilayahUji();
        $baris[7][2] = 'Sukamaju Baru';
        $baris[7][4] = '17521';
        $baris[8][4] = '17522';

        $hasil = $this->muat($baris);

        $this->assertSame(0, $hasil['ditambah']);
        $this->assertSame('Sukamaju Baru', Wilayah::findOrFail(self::DESA_SUKAMAJU)->nama);
        $this->assertSame('17521', Wilayah::findOrFail(self::DESA_SUKAMAJU)->kode_pos);
        $this->assertSame('17522', Wilayah::findOrFail(self::DESA_WANASARI)->kode_pos);
    }

    public function test_kode_baru_ditambahkan_dan_kode_hilang_dinonaktifkan_bukan_dihapus(): void
    {
        $this->muat();
        $baris = array_values(array_filter($this->barisWilayahUji(), fn (array $b): bool => $b[0] !== self::DESA_WANASARI));
        $baris[] = ['32.16.10.2003', '32.16.10', 'Desa Baru', 'desa', '17520'];

        $hasil = $this->muat($baris);

        $this->assertSame(['ditambah' => 1, 'diperbarui' => 11, 'dinonaktifkan' => 1], $hasil);
        $this->assertFalse(Wilayah::findOrFail(self::DESA_WANASARI)->aktif, 'Baris tidak dihapus, hanya ditandai.');
        $this->assertTrue(Wilayah::findOrFail('32.16.10.2003')->aktif);
        $this->assertSame(13, Wilayah::query()->count());
    }

    public function test_kode_yang_muncul_lagi_menjadi_aktif_kembali(): void
    {
        $this->muat();
        $this->muat(array_values(array_filter($this->barisWilayahUji(), fn (array $b): bool => $b[0] !== self::DESA_WANASARI)));
        $this->assertFalse(Wilayah::findOrFail(self::DESA_WANASARI)->aktif);

        $hasil = $this->muat();

        $this->assertSame(['ditambah' => 0, 'diperbarui' => 12, 'dinonaktifkan' => 0], $hasil);
        $this->assertTrue(Wilayah::findOrFail(self::DESA_WANASARI)->aktif);
    }

    public function test_berkas_yang_tidak_ada_atau_salah_judul_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(MuatWilayah::class)->handle(sys_get_temp_dir().'/tidak-ada-wilayah.csv');
    }

    public function test_judul_kolom_salah_ditolak_dan_tidak_ada_yang_dimuat(): void
    {
        $jalur = tempnam(sys_get_temp_dir(), 'wilayah');
        $this->berkasSementara[] = $jalur;
        file_put_contents($jalur, "kode,nama\n32,Jawa Barat\n");

        try {
            app(MuatWilayah::class)->handle($jalur);
            $this->fail('Judul salah seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Judul kolom', $e->getMessage());
        }

        $this->assertSame(0, Wilayah::query()->count());
    }

    /**
     * @return array<string, array{0: array<int, array<int, string>>, 1: string}>
     */
    public static function barisSalah(): array
    {
        return [
            'tingkat tidak cocok dengan kode' => [[['32.16', '32', 'Kab', 'desa', '']], 'tidak cocok dengan tingkat'],
            'kode tidak dikenal' => [[['3216', '', 'Kab', 'kabupaten', '']], 'tidak cocok dengan tingkat'],
            'induk salah' => [[['32.16', '31', 'Kab', 'kabupaten', '']], 'bukan induk'],
            'induk kosong padahal bukan provinsi' => [[['32.16', '', 'Kab', 'kabupaten', '']], 'bukan induk'],
            'nama kosong' => [[['32', '', '', 'provinsi', '']], 'nama kosong'],
            'kode pos bukan lima angka' => [[['32.16.10.2001', '32.16.10', 'Desa', 'desa', '1752']], 'kode pos'],
            'kolom kurang' => [[['32', '', 'Jawa Barat']], 'tidak memuat'],
        ];
    }

    /**
     * @param  array<int, array<int, string>>  $baris
     */
    #[DataProvider('barisSalah')]
    public function test_baris_yang_salah_ditolak_dan_tidak_ada_yang_dimuat(array $baris, string $pesan): void
    {
        $jalur = $this->tulisCsvWilayahUji($baris);
        $this->berkasSementara[] = $jalur;

        try {
            app(MuatWilayah::class)->handle($jalur);
            $this->fail('Baris salah seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString($pesan, $e->getMessage());
        }

        $this->assertSame(0, Wilayah::query()->count());
    }

    public function test_perintah_memuat_dan_mencatat_log(): void
    {
        $jalur = $this->tulisCsvWilayahUji();
        $this->berkasSementara[] = $jalur;

        $this->artisan('telaga:muat-wilayah', ['--berkas' => $jalur])
            ->expectsOutputToContain('12 ditambah, 0 diperbarui, 0 dinonaktifkan')
            ->assertSuccessful();

        $log = LogAktivitas::query()->where('aksi', AksiLog::WilayahMuat->value)->sole();
        $this->assertStringContainsString('memuat data wilayah', $log->keterangan);
        $this->assertSame(12, $log->data_tambahan['ditambah']);
        $this->assertSame(12, Wilayah::query()->count());
    }

    public function test_perintah_gagal_dengan_pesan_jika_berkas_tidak_ada(): void
    {
        $this->artisan('telaga:muat-wilayah', ['--berkas' => sys_get_temp_dir().'/tidak-ada.csv'])
            ->expectsOutputToContain('tidak ditemukan')
            ->assertFailed();

        $this->assertSame(0, LogAktivitas::query()->where('aksi', AksiLog::WilayahMuat->value)->count());
    }

    public function test_pembuat_csv_mengubah_dump_sql_tanpa_menjalankannya(): void
    {
        $wilayah = tempnam(sys_get_temp_dir(), 'sql');
        $kodePos = tempnam(sys_get_temp_dir(), 'sql');
        $keluaran = tempnam(sys_get_temp_dir(), 'csv');
        array_push($this->berkasSementara, $wilayah, $kodePos, $keluaran);

        file_put_contents($wilayah, "\xEF\xBB\xBF/* judul */\nDROP TABLE IF EXISTS wilayah;\nINSERT INTO wilayah (kode, nama)\nVALUES\n('32','Jawa Barat'),\n('32.16','Kabupaten Bekasi'),\n('32.16.10','Cibitung'),\n('32.16.10.2001','Ba\\'u Satu'),\n('32.16.10.2002','Ba''u Dua');\n");
        file_put_contents($kodePos, "INSERT INTO wilayah_kodepos(kode,kodepos)\nVALUES\n('32.16.10.2001', '17520'),\n('32.16.10.2002', NULL);\n");

        $this->artisan('telaga:buat-csv-wilayah', ['wilayah' => $wilayah, 'kodepos' => $kodePos, '--keluaran' => $keluaran])->assertSuccessful();

        $this->assertSame(
            "kode,kode_induk,nama,tingkat,kode_pos\n32,,\"Jawa Barat\",provinsi,\n32.16,32,\"Kabupaten Bekasi\",kabupaten,\n32.16.10,32.16,Cibitung,kecamatan,\n32.16.10.2001,32.16.10,\"Ba'u Satu\",desa,17520\n32.16.10.2002,32.16.10,\"Ba'u Dua\",desa,\n",
            file_get_contents($keluaran),
        );

        // CSV hasilnya langsung dapat dimuat.
        $this->assertSame(['ditambah' => 5, 'diperbarui' => 0, 'dinonaktifkan' => 0], app(MuatWilayah::class)->handle($keluaran));
    }

    public function test_pembuat_csv_menolak_kode_tanpa_induk_dan_berkas_tak_dikenal(): void
    {
        $wilayah = tempnam(sys_get_temp_dir(), 'sql');
        $kodePos = tempnam(sys_get_temp_dir(), 'sql');
        $keluaran = tempnam(sys_get_temp_dir(), 'csv');
        array_push($this->berkasSementara, $wilayah, $kodePos, $keluaran);

        file_put_contents($wilayah, "('32','Jawa Barat'),\n('32.16.10','Cibitung');\n");
        file_put_contents($kodePos, "('32.16.10.2001', '17520');\n");
        $this->artisan('telaga:buat-csv-wilayah', ['wilayah' => $wilayah, 'kodepos' => $kodePos, '--keluaran' => $keluaran])
            ->expectsOutputToContain('tidak punya induk')
            ->assertFailed();

        file_put_contents($wilayah, "isi yang bukan data wilayah\n");
        $this->artisan('telaga:buat-csv-wilayah', ['wilayah' => $wilayah, 'kodepos' => $kodePos, '--keluaran' => $keluaran])
            ->expectsOutputToContain('Tidak ada baris data')
            ->assertFailed();
    }

    public function test_data_asli_di_repositori_utuh(): void
    {
        $jalur = base_path(MuatWilayahCommand::BERKAS_BAWAAN);
        $this->assertFileExists($jalur);

        $kode = [];
        $jumlah = array_fill_keys(array_column(TingkatWilayah::cases(), 'value'), 0);
        $desaTanpaPos = 0;
        $berkas = fopen($jalur, 'r');
        $this->assertSame(MuatWilayah::KOLOM, fgetcsv($berkas, escape: ''));

        while (($baris = fgetcsv($berkas, escape: '')) !== false) {
            [$k, $induk, $nama, $tingkat, $pos] = $baris;
            $kode['k'.$k] = $tingkat;
            $jumlah[$tingkat]++;
            $this->assertSame($tingkat, TingkatWilayah::dariKode($k)?->value, $k);
            $this->assertSame(TingkatWilayah::indukDari($k) ?? '', $induk, $k);
            $this->assertNotSame('', $nama, $k);
            $desaTanpaPos += ($tingkat === 'desa' && $pos === '') ? 1 : 0;
            $this->assertTrue($pos === '' || preg_match('/^\d{5}$/', $pos) === 1, $k);
            $this->assertTrue($pos === '' || $tingkat === 'desa', "Kode pos hanya untuk desa: {$k}");
        }

        fclose($berkas);

        foreach ($kode as $k => $tingkat) {
            $induk = TingkatWilayah::indukDari(substr($k, 1));
            $this->assertTrue($induk === null || isset($kode['k'.$induk]), "Induk {$induk} dari {$k} tidak ada.");
        }

        $this->assertSame(38, $jumlah['provinsi']);
        $this->assertGreaterThan(500, $jumlah['kabupaten']);
        $this->assertGreaterThan(7000, $jumlah['kecamatan']);
        $this->assertGreaterThan(80000, $jumlah['desa']);
        $this->assertLessThan($jumlah['desa'] * 0.05, $desaTanpaPos, 'Hampir semua desa punya kode pos.');
        $this->assertSame('provinsi', $kode['k32']);
        $this->assertSame('kabupaten', $kode['k32.15']);
    }
}
