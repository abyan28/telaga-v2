<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\HapusKelas;
use App\Actions\Kesiswaan\HapusPenempatan;
use App\Actions\Kesiswaan\PeringatanAktivasi;
use App\Actions\Kesiswaan\TempatkanMurid;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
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
 * Penempatan murid di kelas: menempatkan, pindah kelas di tengah tahun, koreksi, dan akibatnya pada kelas (spec 2.2).
 */
class PenempatanMuridTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private function operator(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    private function tempatkanLewatAction(Murid $murid, Kelas $kelas, string $tanggal): PenempatanKelas
    {
        return app(TempatkanMurid::class)->handle($this->operator(), $murid, $kelas, Carbon::parse($tanggal));
    }

    public function test_murid_ditempatkan_di_kelas_dan_tercatat(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif), 'A1');
        $murid = $this->buatMurid();

        $penempatan = $this->tempatkanLewatAction($murid, $kelas, '2026-07-12');

        $this->assertSame($kelas->id, $penempatan->kelas_id);
        $this->assertNull($penempatan->tanggal_selesai);
        $this->assertSame($kelas->id, $murid->kelasSaatIni(Carbon::parse('2026-08-01'))?->id);

        $log = LogAktivitas::query()->where('aksi', 'murid.tempatkan')->sole();
        $this->assertSame('A1', $log->nilai_baru['kelas']);
    }

    public function test_calon_boleh_ditempatkan_di_tahun_yang_disiapkan(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2027), 'A1');
        $calon = $this->buatMurid(['status' => StatusMurid::Calon]);

        $this->tempatkanLewatAction($calon, $kelas, '2027-07-12');

        $this->assertSame(1, $calon->penempatan()->count());
    }

    #[DataProvider('statusYangDitolak')]
    public function test_murid_yang_sudah_tidak_bersekolah_tidak_dapat_ditempatkan(StatusMurid $status): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif));

        $this->expectException(ValidationException::class);
        $this->tempatkanLewatAction($this->buatMurid(['status' => $status]), $kelas, '2026-07-12');
    }

    /**
     * @return array<string, array{StatusMurid}>
     */
    public static function statusYangDitolak(): array
    {
        return ['Lulus' => [StatusMurid::Lulus], 'Pindah' => [StatusMurid::Pindah], 'Keluar' => [StatusMurid::Keluar]];
    }

    public function test_kelas_di_tahun_selesai_ditolak(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2025, StatusTahunAjaran::Selesai));

        $this->expectException(ValidationException::class);
        $this->tempatkanLewatAction($this->buatMurid(), $kelas, '2025-08-01');
    }

    #[DataProvider('tanggalDiLuarTahun')]
    public function test_tanggal_di_luar_tahun_ajaran_kelas_ditolak(string $tanggal): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif));

        try {
            $this->tempatkanLewatAction($this->buatMurid(), $kelas, $tanggal);
            $this->fail('Tanggal di luar tahun ajaran seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tanggal_mulai', $e->errors());
        }

        $this->assertSame(0, PenempatanKelas::query()->count());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function tanggalDiLuarTahun(): array
    {
        return ['sebelum mulai' => ['2026-07-11'], 'sesudah selesai' => ['2027-06-20']];
    }

    public function test_pindah_kelas_menutup_penempatan_lama_sehari_sebelumnya(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $a = $this->buatKelas($tahun, 'A1');
        $b = $this->buatKelas($tahun, 'A2');
        $murid = $this->buatMurid();
        $lama = $this->tempatkanLewatAction($murid, $a, '2026-07-12');

        $baru = $this->tempatkanLewatAction($murid, $b, '2026-10-05');

        $this->assertSame('2026-10-04', $lama->fresh()->tanggal_selesai->toDateString());
        $this->assertNull($baru->tanggal_selesai);
        $this->assertSame($a->id, $murid->kelasSaatIni(Carbon::parse('2026-10-04'))?->id);
        $this->assertSame($b->id, $murid->kelasSaatIni(Carbon::parse('2026-10-05'))?->id);

        $log = LogAktivitas::query()->where('aksi', 'murid.tempatkan')->latest('id')->firstOrFail();
        $this->assertSame('A1', $log->data_tambahan['penempatan_ditutup'][0]['kelas']);
    }

    public function test_tanggal_sama_dengan_penempatan_lama_ditolak_baik_kelas_sama_maupun_beda(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $a = $this->buatKelas($tahun, 'A1');
        $b = $this->buatKelas($tahun, 'A2');
        $murid = $this->buatMurid();
        $this->tempatkanLewatAction($murid, $a, '2026-07-12');

        foreach ([$a, $b] as $kelas) {
            try {
                $this->tempatkanLewatAction($murid, $kelas, '2026-07-12');
                $this->fail('Tanggal yang sama seharusnya ditolak.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('tanggal_mulai', $e->errors());
            }
        }

        $this->assertSame(1, $murid->penempatan()->count());
    }

    public function test_tanggal_sebelum_penempatan_berikutnya_di_tahun_sama_ditolak(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $a = $this->buatKelas($tahun, 'A1');
        $b = $this->buatKelas($tahun, 'A2');
        $murid = $this->buatMurid();
        $this->tempatkanLewatAction($murid, $a, '2026-10-01');

        $this->expectException(ValidationException::class);
        $this->tempatkanLewatAction($murid, $b, '2026-09-01');
    }

    public function test_penempatan_di_tahun_baru_menutup_penempatan_tahun_lama_yang_masih_terbuka(): void
    {
        $lama = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Selesai), 'A1');
        $baru = $this->buatKelas($this->buatTahun(2027, StatusTahunAjaran::Aktif), 'B1', 'B');
        $murid = $this->buatMurid();
        $penempatanLama = $this->tempatkan($murid, $lama, '2026-07-12');

        $this->tempatkanLewatAction($murid, $baru, '2027-07-12');

        $this->assertSame('2027-07-11', $penempatanLama->fresh()->tanggal_selesai->toDateString());
    }

    public function test_hapus_penempatan_membuka_lagi_penempatan_sebelumnya(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $a = $this->buatKelas($tahun, 'A1');
        $b = $this->buatKelas($tahun, 'A2');
        $murid = $this->buatMurid();
        $lama = $this->tempatkanLewatAction($murid, $a, '2026-07-12');
        $salah = $this->tempatkanLewatAction($murid, $b, '2026-10-05');

        app(HapusPenempatan::class)->handle($this->operator(), $salah);

        $this->assertNull(PenempatanKelas::query()->find($salah->id));
        $this->assertNull($lama->fresh()->tanggal_selesai);
        $log = LogAktivitas::query()->where('aksi', 'hapus')->sole();
        $this->assertSame('A2', $log->nilai_lama['kelas']);
    }

    public function test_hapus_penempatan_di_tahun_selesai_ditolak(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2025, StatusTahunAjaran::Selesai));
        $penempatan = $this->tempatkan($this->buatMurid(), $kelas, '2025-07-12');

        $this->expectException(ValidationException::class);
        app(HapusPenempatan::class)->handle($this->operator(), $penempatan);
    }

    public function test_kelas_berpenempatan_tidak_dapat_dihapus(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2027), 'A1');
        $this->assertFalse($kelas->punyaRiwayat());

        $this->tempatkan($this->buatMurid(), $kelas, '2027-07-12');

        $this->assertTrue($kelas->fresh()->punyaRiwayat());
        $this->expectException(ValidationException::class);
        app(HapusKelas::class)->handle(Akun::factory()->berperan(PeranBawaan::Operator)->create(), $kelas);
    }

    public function test_peringatan_aktivasi_menyebut_murid_aktif_yang_belum_ditempatkan(): void
    {
        $tahun = $this->buatTahun(2027);
        $kelas = $this->buatKelas($tahun);
        $sudah = $this->buatMurid(['nama_lengkap' => 'Sudah Dapat Kelas']);
        $this->tempatkan($sudah, $kelas, '2027-07-12');
        $this->buatMurid(['nama_lengkap' => 'Belum Dapat Kelas']);
        $this->buatMurid(['nama_lengkap' => 'Calon Belum', 'status' => StatusMurid::Calon]);
        $this->buatMurid(['nama_lengkap' => 'Sudah Lulus', 'status' => StatusMurid::Lulus]);

        $peringatan = implode(' ', app(PeringatanAktivasi::class)->untuk($tahun));

        $this->assertStringContainsString('1 murid Aktif belum ditempatkan', $peringatan);
        $this->assertStringContainsString('Belum Dapat Kelas', $peringatan);
        $this->assertStringNotContainsString('Sudah Dapat Kelas', $peringatan);
        $this->assertStringNotContainsString('Calon Belum', $peringatan);
        $this->assertStringNotContainsString('Sudah Lulus', $peringatan);
    }

    public function test_peringatan_aktivasi_membatasi_contoh_nama(): void
    {
        $tahun = $this->buatTahun(2027);
        $this->buatKelas($tahun);

        foreach (range(1, 8) as $i) {
            $this->buatMurid(['nama_lengkap' => "Murid {$i}"]);
        }

        $peringatan = implode(' ', app(PeringatanAktivasi::class)->untuk($tahun));

        $this->assertStringContainsString('8 murid Aktif belum ditempatkan', $peringatan);
        $this->assertStringContainsString('dan 3 lainnya', $peringatan);
    }

    public function test_peran_tanpa_izin_ubah_ditolak(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif));
        $murid = $this->buatMurid();
        $penempatan = $this->tempatkan($murid, $kelas, '2026-07-12');

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru, PeranBawaan::Wali] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            try {
                app(TempatkanMurid::class)->handle($akun, $murid, $kelas, Carbon::parse('2026-08-01'));
                $this->fail("{$peran->value} seharusnya ditolak menempatkan.");
            } catch (AuthorizationException) {
                $this->assertSame(1, $murid->penempatan()->count());
            }

            try {
                app(HapusPenempatan::class)->handle($akun, $penempatan);
                $this->fail("{$peran->value} seharusnya ditolak menghapus.");
            } catch (AuthorizationException) {
                $this->assertNotNull(PenempatanKelas::query()->find($penempatan->id));
            }
        }
    }
}
