<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\HapusKelas;
use App\Actions\Kesiswaan\SimpanKelas;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Database\Seeders\TingkatBawaanSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\TestCase;

/**
 * Tingkat dan kelas: seeder tingkat, simpan, hapus, batas tahun Selesai, izin, dan log (spec 1.7).
 */
class KelasTest extends TestCase
{
    use DataAkademikUji;
    use RefreshDatabase;

    private function operator(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    private function idTingkat(string $kode = 'A'): int
    {
        return (int) Tingkat::query()->where('kode', $kode)->value('id');
    }

    public function test_seeder_tingkat_memasang_dua_tingkat_dan_aman_diulang(): void
    {
        $this->seed(TingkatBawaanSeeder::class);
        $this->seed(TingkatBawaanSeeder::class);

        $this->assertSame(['A' => 1, 'B' => 2], Tingkat::query()->pluck('urutan', 'kode')->all());
        $this->assertFalse(Tingkat::query()->where('kode', 'A')->firstOrFail()->adalahAkhir());
        $this->assertTrue(Tingkat::query()->where('kode', 'B')->firstOrFail()->adalahAkhir());
    }

    public function test_kelas_ditambah_dan_tercatat(): void
    {
        $tahun = $this->buatTahun();

        $kelas = app(SimpanKelas::class)->handle($this->operator(), [
            'tahun_ajaran_id' => $tahun->id,
            'tingkat_id' => $this->idTingkat('B'),
            'nama' => '  B1  ',
        ]);

        $this->assertSame('B1', $kelas->nama);
        $this->assertSame($tahun->id, $kelas->tahun_ajaran_id);
        $this->assertSame('B1', LogAktivitas::query()->where('aksi', 'tambah')->sole()->nilai_baru['nama']);
    }

    public function test_nama_kelas_unik_per_tahun_tetapi_boleh_sama_di_tahun_lain(): void
    {
        $satu = $this->buatTahun(2027);
        $dua = $this->buatTahun(2028);
        $this->buatKelas($satu, 'A1');

        app(SimpanKelas::class)->handle($this->operator(), ['tahun_ajaran_id' => $dua->id, 'tingkat_id' => $this->idTingkat(), 'nama' => 'A1']);
        $this->assertSame(2, Kelas::query()->where('nama', 'A1')->count());

        $this->expectException(ValidationException::class);
        app(SimpanKelas::class)->handle($this->operator(), ['tahun_ajaran_id' => $satu->id, 'tingkat_id' => $this->idTingkat(), 'nama' => 'A1']);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function isianKelasTidakSah(): array
    {
        return [
            'nama kosong' => [['nama' => ''], 'nama'],
            'nama kelewat panjang' => [['nama' => str_repeat('a', 51)], 'nama'],
            'tingkat tidak ada' => [['tingkat_id' => 999], 'tingkat_id'],
            'tingkat kosong' => [['tingkat_id' => null], 'tingkat_id'],
        ];
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    #[DataProvider('isianKelasTidakSah')]
    public function test_isian_kelas_tidak_sah_ditolak(array $ubah, string $kunci): void
    {
        $tahun = $this->buatTahun();
        $isian = array_merge(['tahun_ajaran_id' => $tahun->id, 'tingkat_id' => $this->idTingkat(), 'nama' => 'A1'], $ubah);

        try {
            app(SimpanKelas::class)->handle($this->operator(), $isian);
            $this->fail('Isian tidak sah seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kunci, $e->errors());
        }

        $this->assertDatabaseCount('kelas', 0);
    }

    public function test_tahun_ajaran_wajib_dan_harus_ada(): void
    {
        $this->expectException(ValidationException::class);

        app(SimpanKelas::class)->handle($this->operator(), ['tahun_ajaran_id' => 999, 'tingkat_id' => $this->idTingkat(), 'nama' => 'A1']);
    }

    public function test_kelas_diubah_tanpa_pindah_tahun_dan_tercatat_nilai_lama_dan_baru(): void
    {
        $tahun = $this->buatTahun(2027);
        $lain = $this->buatTahun(2028);
        $kelas = $this->buatKelas($tahun, 'A1');

        app(SimpanKelas::class)->handle($this->operator(), [
            'tahun_ajaran_id' => $lain->id,
            'tingkat_id' => $this->idTingkat('B'),
            'nama' => 'B1',
        ], $kelas);

        $kelas->refresh();
        $this->assertSame($tahun->id, $kelas->tahun_ajaran_id);
        $this->assertSame('B1', $kelas->nama);
        $log = LogAktivitas::query()->where('aksi', 'ubah')->sole();
        $this->assertSame('A1', $log->nilai_lama['nama']);
        $this->assertSame('B1', $log->nilai_baru['nama']);
    }

    public function test_kelas_di_tahun_selesai_tidak_dapat_ditambah_diubah_atau_dihapus(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Selesai);
        $kelas = $this->buatKelas($tahun, 'A1');
        $operator = $this->operator();

        foreach ([
            fn () => app(SimpanKelas::class)->handle($operator, ['tahun_ajaran_id' => $tahun->id, 'tingkat_id' => $this->idTingkat(), 'nama' => 'A2']),
            fn () => app(SimpanKelas::class)->handle($operator, ['tingkat_id' => $this->idTingkat(), 'nama' => 'A9'], $kelas),
            fn () => app(HapusKelas::class)->handle($operator, $kelas),
        ] as $tindakan) {
            try {
                $tindakan();
                $this->fail('Tahun yang Selesai seharusnya dikunci.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(['A1'], Kelas::query()->pluck('nama')->all());
    }

    public function test_kelas_kosong_dapat_dihapus_dan_kelas_bertugas_tidak(): void
    {
        $tahun = $this->buatTahun();
        $kosong = $this->buatKelas($tahun, 'A1');
        $dipakai = $this->buatKelas($tahun, 'A2');
        $this->buatPenugasan($dipakai, $this->buatGuru(), JenisPenugasan::WaliKelas, '2027-07-12', '2027-07-13');

        app(HapusKelas::class)->handle($this->operator(), $kosong);

        $this->assertNull(Kelas::query()->find($kosong->id));
        $this->assertSame('A1', LogAktivitas::query()->where('aksi', 'hapus')->sole()->nilai_lama['nama']);

        $this->expectException(ValidationException::class);
        app(HapusKelas::class)->handle($this->operator(), $dipakai);
    }

    /**
     * @return array<string, array{PeranBawaan}>
     */
    public static function perananTanpaIzinKelola(): array
    {
        return [
            'Kepala RA hanya melihat' => [PeranBawaan::KepalaRa],
            'Bendahara' => [PeranBawaan::Bendahara],
            'Guru' => [PeranBawaan::Guru],
            'Wali' => [PeranBawaan::Wali],
        ];
    }

    #[DataProvider('perananTanpaIzinKelola')]
    public function test_peran_tanpa_izin_kelola_ditolak(PeranBawaan $peran): void
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $tahun = $this->buatTahun();
        $kelas = $this->buatKelas($tahun);

        foreach ([
            fn () => app(SimpanKelas::class)->handle($akun, ['tahun_ajaran_id' => $tahun->id, 'tingkat_id' => $this->idTingkat(), 'nama' => 'X']),
            fn () => app(SimpanKelas::class)->handle($akun, ['tingkat_id' => $this->idTingkat(), 'nama' => 'X'], $kelas),
            fn () => app(HapusKelas::class)->handle($akun, $kelas),
        ] as $tindakan) {
            try {
                $tindakan();
                $this->fail('Peran tanpa izin kelola seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(['A1'], Kelas::query()->pluck('nama')->all());
        $this->assertSame(0, LogAktivitas::query()->count());
    }
}
