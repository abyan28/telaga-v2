<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\BatalkanStatusMurid;
use App\Actions\Kesiswaan\UbahStatusMurid;
use App\Enums\Kesiswaan\AlasanKeluar;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Perpindahan status murid: Aktif ke Lulus, Pindah, atau Keluar, pembatalannya, dan dampaknya pada penempatan (spec 2.2).
 */
class StatusMuridTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-03 10:00:00');
    }

    private function operator(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    public function test_aktif_menjadi_lulus_tanpa_isian_tambahan(): void
    {
        $murid = $this->buatMurid();

        app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Lulus, ['tanggal_keluar' => '2026-12-01']);

        $murid = $murid->fresh();
        $this->assertSame(StatusMurid::Lulus, $murid->status);
        $this->assertSame('2026-12-01', $murid->tanggal_keluar->toDateString());
        $this->assertNull($murid->sekolah_tujuan);
    }

    public function test_pindah_wajib_sekolah_tujuan_dan_alasan(): void
    {
        $murid = $this->buatMurid();

        foreach ([['alasan_keluar' => 'ikut_pindah_orang_tua'], ['sekolah_tujuan' => 'SDN 1']] as $kurang) {
            try {
                app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Pindah, ['tanggal_keluar' => '2026-12-01'] + $kurang);
                $this->fail('Isian wajib seharusnya ditolak.');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }

        app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Pindah, [
            'tanggal_keluar' => '2026-12-01', 'sekolah_tujuan' => 'SDN 1', 'alasan_keluar' => 'ikut_pindah_orang_tua', 'keterangan_keluar' => 'Pindah rumah',
        ]);

        $this->assertSame('SDN 1', $murid->fresh()->sekolah_tujuan);
        $this->assertSame(StatusMurid::Pindah, $murid->fresh()->status);
    }

    public function test_keluar_wajib_alasan_dan_keterangan_hanya_jika_lainnya(): void
    {
        $murid = $this->buatMurid();

        try {
            app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Keluar, ['tanggal_keluar' => '2026-12-01']);
            $this->fail('Alasan wajib untuk Keluar.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('alasan_keluar', $e->errors());
        }

        try {
            app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Keluar, ['tanggal_keluar' => '2026-12-01', 'alasan_keluar' => 'lainnya']);
            $this->fail('Keterangan wajib jika alasannya Lainnya.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('keterangan_keluar', $e->errors());
        }

        app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Keluar, ['tanggal_keluar' => '2026-12-01', 'alasan_keluar' => 'sakit']);

        $murid = $murid->fresh();
        $this->assertSame(AlasanKeluar::Sakit, $murid->alasan_keluar);
        $this->assertNull($murid->keterangan_keluar);
    }

    public function test_alasan_di_luar_pilihan_ditolak_dan_alasan_lainnya_menyimpan_keterangan(): void
    {
        $murid = $this->buatMurid();

        try {
            app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Keluar, ['tanggal_keluar' => '2026-12-01', 'alasan_keluar' => 'bebas']);
            $this->fail('Alasan di luar pilihan seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('alasan_keluar', $e->errors());
        }

        app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Keluar, ['tanggal_keluar' => '2026-12-01', 'alasan_keluar' => 'lainnya', 'keterangan_keluar' => 'Meninggal dunia']);

        $murid = $murid->fresh();
        $this->assertSame(AlasanKeluar::Lainnya, $murid->alasan_keluar);
        $this->assertSame('Meninggal dunia', $murid->keterangan_keluar);
    }

    public function test_lulus_tidak_memerlukan_alasan_dan_pembatalan_mengosongkannya(): void
    {
        $murid = $this->buatMurid();
        app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Keluar, ['tanggal_keluar' => '2026-12-01', 'alasan_keluar' => 'sakit']);

        app(BatalkanStatusMurid::class)->handle($this->operator(), $murid);

        $this->assertNull($murid->fresh()->alasan_keluar);

        app(UbahStatusMurid::class)->handle($this->operator(), $murid->fresh(), StatusMurid::Lulus, ['tanggal_keluar' => '2026-12-02']);

        $this->assertNull($murid->fresh()->alasan_keluar);
    }

    /**
     * @return array<string, array{StatusMurid}>
     */
    public static function statusAsalSelainAktif(): array
    {
        return [
            'Calon' => [StatusMurid::Calon],
            'Lulus' => [StatusMurid::Lulus],
            'Pindah' => [StatusMurid::Pindah],
            'Keluar' => [StatusMurid::Keluar],
        ];
    }

    #[DataProvider('statusAsalSelainAktif')]
    public function test_hanya_murid_aktif_yang_dapat_diubah_statusnya(StatusMurid $asal): void
    {
        $murid = $this->buatMurid(['status' => $asal]);

        $this->expectException(ValidationException::class);
        app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Lulus, ['tanggal_keluar' => '2026-12-01']);
    }

    public function test_status_tujuan_hanya_lulus_pindah_atau_keluar(): void
    {
        $this->expectException(ValidationException::class);

        app(UbahStatusMurid::class)->handle($this->operator(), $this->buatMurid(), StatusMurid::Calon, ['tanggal_keluar' => '2026-12-01']);
    }

    public function test_tanggal_masa_depan_ditolak_dan_kedua_tanggal_kosong_ditolak(): void
    {
        $murid = $this->buatMurid();

        foreach ([['tanggal_keluar' => '2026-12-04'], ['tanggal_terakhir_kelas' => '2027-01-01'], []] as $tanggal) {
            try {
                app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Lulus, $tanggal);
                $this->fail('Tanggal tidak sah seharusnya ditolak.');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }

        $this->assertSame(StatusMurid::Aktif, $murid->fresh()->status);
    }

    public function test_tanggal_keluar_dan_hari_terakhir_di_kelas_boleh_berbeda(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif));
        $murid = $this->buatMurid();
        $penempatan = $this->tempatkan($murid, $kelas, '2026-07-12');

        app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Pindah, [
            'tanggal_keluar' => '2026-12-01',
            'tanggal_terakhir_kelas' => '2026-11-20',
            'sekolah_tujuan' => 'SDN 1',
            'alasan_keluar' => 'ikut_pindah_orang_tua', 'keterangan_keluar' => 'Pindah rumah',
        ]);

        $this->assertSame('2026-12-01', $murid->fresh()->tanggal_keluar->toDateString());
        $this->assertSame('2026-11-20', $penempatan->fresh()->tanggal_selesai->toDateString());
    }

    public function test_hanya_tanggal_keluar_diisi_maka_hari_terakhir_di_kelas_mengikutinya(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif));
        $murid = $this->buatMurid();
        $penempatan = $this->tempatkan($murid, $kelas, '2026-07-12');

        app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Lulus, ['tanggal_keluar' => '2026-12-01']);

        $this->assertSame('2026-12-01', $penempatan->fresh()->tanggal_selesai->toDateString());
    }

    public function test_hanya_hari_terakhir_di_kelas_diisi_maka_tanggal_keluar_mengikutinya(): void
    {
        $murid = $this->buatMurid();

        app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Lulus, ['tanggal_terakhir_kelas' => '2026-11-30']);

        $this->assertSame('2026-11-30', $murid->fresh()->tanggal_keluar->toDateString());
    }

    public function test_hari_terakhir_di_kelas_sebelum_tanggal_mulai_penempatan_ditolak(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif));
        $murid = $this->buatMurid();
        $this->tempatkan($murid, $kelas, '2026-11-01');

        try {
            app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Lulus, ['tanggal_keluar' => '2026-10-01']);
            $this->fail('Hari terakhir sebelum tanggal mulai seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tanggal_terakhir_kelas', $e->errors());
        }

        $this->assertSame(StatusMurid::Aktif, $murid->fresh()->status);
    }

    public function test_penempatan_di_tahun_selesai_tidak_disentuh(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2025, StatusTahunAjaran::Selesai));
        $murid = $this->buatMurid();
        $penempatan = $this->tempatkan($murid, $kelas, '2025-07-12');

        app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Lulus, ['tanggal_keluar' => '2026-06-19']);

        $this->assertNull($penempatan->fresh()->tanggal_selesai);
        $this->assertSame(StatusMurid::Lulus, $murid->fresh()->status);
    }

    public function test_perubahan_status_tercatat_di_log(): void
    {
        $murid = $this->buatMurid();

        app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Keluar, ['tanggal_keluar' => '2026-12-01', 'alasan_keluar' => 'kendala_ekonomi', 'keterangan_keluar' => 'Tidak melanjutkan']);

        $log = LogAktivitas::query()->where('aksi', 'murid.status')->sole();
        $this->assertSame(['status' => 'aktif'], $log->nilai_lama);
        $this->assertSame('keluar', $log->nilai_baru['status']);
        $this->assertSame('Tidak melanjutkan', $log->nilai_baru['keterangan_keluar']);
        $this->assertSame('kendala_ekonomi', $log->nilai_baru['alasan_keluar']);
    }

    public function test_pembatalan_mengembalikan_aktif_dan_membuka_lagi_penempatan(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif));
        $murid = $this->buatMurid();
        $penempatan = $this->tempatkan($murid, $kelas, '2026-07-12');
        app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Lulus, ['tanggal_keluar' => '2026-12-01']);

        app(BatalkanStatusMurid::class)->handle($this->operator(), $murid);

        $murid = $murid->fresh();
        $this->assertSame(StatusMurid::Aktif, $murid->status);
        $this->assertNull($murid->tanggal_keluar);
        $this->assertNull($murid->keterangan_keluar);
        $this->assertNull($penempatan->fresh()->tanggal_selesai);

        $log = LogAktivitas::query()->where('aksi', 'murid.batal_status')->sole();
        $this->assertSame('lulus', $log->nilai_lama['status']);
    }

    public function test_pembatalan_pindah_mengosongkan_sekolah_tujuan(): void
    {
        $murid = $this->buatMurid();
        app(UbahStatusMurid::class)->handle($this->operator(), $murid, StatusMurid::Pindah, [
            'tanggal_keluar' => '2026-12-01', 'sekolah_tujuan' => 'SDN 1', 'alasan_keluar' => 'ikut_pindah_orang_tua', 'keterangan_keluar' => 'Pindah rumah',
        ]);

        app(BatalkanStatusMurid::class)->handle($this->operator(), $murid);

        $this->assertNull($murid->fresh()->sekolah_tujuan);
    }

    public function test_pembatalan_tidak_membuka_penempatan_di_tahun_selesai(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2025, StatusTahunAjaran::Selesai));
        $murid = Murid::factory()->sudahKeluar(StatusMurid::Lulus, '2026-06-19')->create();
        $penempatan = $this->tempatkan($murid, $kelas, '2025-07-12', '2026-06-19');

        app(BatalkanStatusMurid::class)->handle($this->operator(), $murid);

        $this->assertSame('2026-06-19', $penempatan->fresh()->tanggal_selesai->toDateString());
        $this->assertSame(StatusMurid::Aktif, $murid->fresh()->status);
    }

    public function test_pembatalan_ditolak_untuk_murid_aktif_dan_murid_yang_tidak_pernah_aktif(): void
    {
        $aktif = $this->buatMurid();
        $calonKeluar = Murid::factory()->calon()->sudahKeluar()->create();

        foreach ([$aktif, $calonKeluar] as $murid) {
            try {
                app(BatalkanStatusMurid::class)->handle($this->operator(), $murid);
                $this->fail('Pembatalan seharusnya ditolak.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('status', $e->errors());
            }
        }

        $this->assertSame(StatusMurid::Keluar, $calonKeluar->fresh()->status);
    }

    public function test_peran_tanpa_izin_ubah_ditolak(): void
    {
        $murid = $this->buatMurid();
        $keluar = Murid::factory()->sudahKeluar()->create();

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru, PeranBawaan::Wali] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            try {
                app(UbahStatusMurid::class)->handle($akun, $murid, StatusMurid::Lulus, ['tanggal_keluar' => '2026-12-01']);
                $this->fail("{$peran->value} seharusnya ditolak.");
            } catch (AuthorizationException) {
                $this->assertSame(StatusMurid::Aktif, $murid->fresh()->status);
            }

            try {
                app(BatalkanStatusMurid::class)->handle($akun, $keluar);
                $this->fail("{$peran->value} seharusnya ditolak membatalkan.");
            } catch (AuthorizationException) {
                $this->assertSame(StatusMurid::Keluar, $keluar->fresh()->status);
            }
        }
    }
}
