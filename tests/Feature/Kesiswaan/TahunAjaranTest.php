<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\AktifkanTahunAjaran;
use App\Actions\Kesiswaan\HapusTahunAjaran;
use App\Actions\Kesiswaan\PeringatanAktivasi;
use App\Actions\Kesiswaan\SalinStrukturKelas;
use App\Actions\Kesiswaan\SimpanTahunAjaran;
use App\Actions\Kesiswaan\UsulanTahunAjaranBerikutnya;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\JenisSemester;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\TestCase;

/**
 * Tahun ajaran dan semester: simpan, usulan berikutnya, salin kelas, aktivasi, hapus, izin, dan log (spec 1.7).
 */
class TahunAjaranTest extends TestCase
{
    use DataAkademikUji;
    use RefreshDatabase;

    private function operator(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    public function test_tahun_baru_disimpan_dengan_status_disiapkan_dan_dua_semester(): void
    {
        $tahun = app(SimpanTahunAjaran::class)->handle($this->operator(), $this->isianTahun());

        $this->assertSame('2027/2028', $tahun->nama);
        $this->assertSame(StatusTahunAjaran::Disiapkan, $tahun->status);
        $this->assertCount(2, $tahun->semester);
        $this->assertSame('2027-12-18', $tahun->semesterJenis(JenisSemester::Ganjil)?->tanggal_selesai->toDateString());
        $this->assertSame('2028-01-11', $tahun->semesterJenis(JenisSemester::Genap)?->tanggal_mulai->toDateString());
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function isianTidakSah(): array
    {
        return [
            'nama bukan bentuk tahun' => [['nama' => '2027-2028'], 'nama'],
            'tahun kedua bukan tahun berikutnya' => [['nama' => '2027/2029'], 'nama'],
            'nama kosong' => [['nama' => ''], 'nama'],
            'tanggal tahun terbalik' => [['tanggal_selesai' => '2027-07-12'], 'tanggal_selesai'],
            'semester ganjil terbalik' => [['ganjil_selesai' => '2027-07-12'], 'ganjil_selesai'],
            'semester genap terbalik' => [['genap_selesai' => '2028-01-11'], 'genap_selesai'],
            'ganjil keluar dari rentang tahun' => [['ganjil_mulai' => '2027-07-01'], 'ganjil_mulai'],
            'genap keluar dari rentang tahun' => [['genap_selesai' => '2028-07-01'], 'genap_mulai'],
            'genap mulai sebelum ganjil selesai' => [['genap_mulai' => '2027-12-18'], 'genap_mulai'],
            'tanggal bukan tanggal' => [['ganjil_mulai' => 'kemarin'], 'ganjil_mulai'],
            'tanggal kosong' => [['genap_selesai' => ''], 'genap_selesai'],
        ];
    }

    /**
     * @param  array<string, string>  $ubah
     */
    #[DataProvider('isianTidakSah')]
    public function test_isian_tidak_sah_ditolak(array $ubah, string $kunci): void
    {
        try {
            app(SimpanTahunAjaran::class)->handle($this->operator(), $this->isianTahun(2027, $ubah));
            $this->fail('Isian tidak sah seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kunci, $e->errors());
        }

        $this->assertDatabaseCount('tahun_ajaran', 0);
        $this->assertDatabaseCount('semester', 0);
    }

    public function test_nama_tahun_harus_unik(): void
    {
        $this->buatTahun(2027);

        $this->expectException(ValidationException::class);

        app(SimpanTahunAjaran::class)->handle($this->operator(), $this->isianTahun(2027));
    }

    public function test_tahun_diubah_dan_semesternya_ikut_berubah_tanpa_menambah_baris(): void
    {
        $tahun = $this->buatTahun(2027);

        app(SimpanTahunAjaran::class)->handle($this->operator(), $this->isianTahun(2027, ['ganjil_selesai' => '2027-12-20']), $tahun);

        $this->assertDatabaseCount('tahun_ajaran', 1);
        $this->assertDatabaseCount('semester', 2);
        $this->assertSame('2027-12-20', Semester::query()->where('jenis', 'ganjil')->firstOrFail()->tanggal_selesai->toDateString());
    }

    public function test_perubahan_tidak_menghapus_tanggal_rapor_di_semester(): void
    {
        $tahun = $this->buatTahun(2027);
        $tahun->semesterJenis(JenisSemester::Ganjil)?->update(['tanggal_akhir_hitung' => '2027-12-10', 'tanggal_pembagian_rapor' => '2027-12-20']);

        app(SimpanTahunAjaran::class)->handle($this->operator(), $this->isianTahun(2027, ['ganjil_selesai' => '2027-12-21']), $tahun);

        $ganjil = Semester::query()->where('jenis', 'ganjil')->firstOrFail();
        $this->assertSame('2027-12-10', $ganjil->tanggal_akhir_hitung?->toDateString());
        $this->assertSame('2027-12-20', $ganjil->tanggal_pembagian_rapor?->toDateString());
    }

    public function test_tahun_selesai_tidak_dapat_diubah_atau_dihapus_atau_diaktifkan(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Selesai);
        $operator = $this->operator();

        foreach ([
            fn () => app(SimpanTahunAjaran::class)->handle($operator, $this->isianTahun(2026), $tahun),
            fn () => app(HapusTahunAjaran::class)->handle($operator, $tahun),
            fn () => app(AktifkanTahunAjaran::class)->handle($operator, $tahun),
        ] as $tindakan) {
            try {
                $tindakan();
                $this->fail('Tahun yang Selesai seharusnya dikunci.');
            } catch (ValidationException) {
                $this->assertSame(StatusTahunAjaran::Selesai, $tahun->fresh()?->status);
            }
        }
    }

    public function test_usulan_menggeser_nama_dan_semua_tanggal_satu_tahun_tanpa_menyimpan(): void
    {
        $this->buatTahun(2026);
        $this->buatTahun(2027);

        $usulan = app(UsulanTahunAjaranBerikutnya::class)->handle($this->operator());

        $this->assertSame('2028/2029', $usulan['nama']);
        $this->assertSame('2028-07-12', $usulan['tanggal_mulai']);
        $this->assertSame('2029-06-19', $usulan['tanggal_selesai']);
        $this->assertSame('2028-12-18', $usulan['ganjil_selesai']);
        $this->assertSame('2029-01-11', $usulan['genap_mulai']);
        $this->assertDatabaseCount('tahun_ajaran', 2);
    }

    public function test_usulan_kosong_jika_belum_ada_tahun_dan_usulan_dapat_disimpan(): void
    {
        $this->assertSame([], app(UsulanTahunAjaranBerikutnya::class)->handle($this->operator()));

        $this->buatTahun(2027);
        $usulan = app(UsulanTahunAjaranBerikutnya::class)->handle($this->operator());
        $baru = app(SimpanTahunAjaran::class)->handle($this->operator(), $usulan);

        $this->assertSame('2028/2029', $baru->nama);
    }

    public function test_struktur_kelas_disalin_tanpa_penugasan_dan_nama_yang_ada_dilewati(): void
    {
        $lama = $this->buatTahun(2027);
        $baru = $this->buatTahun(2028);
        $a1 = $this->buatKelas($lama, 'A1');
        $this->buatKelas($lama, 'B1', 'B');
        $this->buatPenugasan($a1, $this->buatGuru(), JenisPenugasan::WaliKelas, '2027-07-12');
        $this->buatKelas($baru, 'A1');

        $jumlah = app(SalinStrukturKelas::class)->handle($this->operator(), $lama, $baru);

        $this->assertSame(1, $jumlah);
        $this->assertSame(['A1', 'B1'], Kelas::query()->where('tahun_ajaran_id', $baru->id)->orderBy('nama')->pluck('nama')->all());
        $this->assertDatabaseCount('penugasan_guru', 1);
        $this->assertSame('B', Kelas::query()->where('tahun_ajaran_id', $baru->id)->where('nama', 'B1')->firstOrFail()->tingkat->kode);
    }

    public function test_salin_ditolak_ke_tahun_selesai_atau_tahun_yang_sama(): void
    {
        $lama = $this->buatTahun(2027);
        $selesai = $this->buatTahun(2026, StatusTahunAjaran::Selesai);

        foreach ([$selesai, $lama] as $tujuan) {
            try {
                app(SalinStrukturKelas::class)->handle($this->operator(), $lama, $tujuan);
                $this->fail('Salin seharusnya ditolak.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_peringatan_aktivasi_tidak_memblokir(): void
    {
        // Pada tanggal mulai tahun ajaran, agar peringatan aktivasi terlalu awal tidak ikut (spec 2.6).
        Carbon::setTestNow('2027-07-12 08:00:00');
        $tahun = $this->buatTahun(2027);

        $kosong = app(PeringatanAktivasi::class)->untuk($tahun);
        $this->assertCount(1, $kosong);
        $this->assertStringContainsString('belum punya kelas', $kosong[0]);

        $this->buatKelas($tahun, 'A1');
        $tanpaWali = app(PeringatanAktivasi::class)->untuk($tahun);
        $this->assertStringContainsString('A1', $tanpaWali[0]);

        $peringatan = app(AktifkanTahunAjaran::class)->handle($this->operator(), $tahun);

        $this->assertSame($tanpaWali, $peringatan);
        $this->assertSame(StatusTahunAjaran::Aktif, $tahun->fresh()?->status);
    }

    public function test_tidak_ada_peringatan_jika_semua_kelas_punya_wali(): void
    {
        Carbon::setTestNow('2027-07-12 08:00:00');
        $tahun = $this->buatTahun(2027);
        $this->buatPenugasan($this->buatKelas($tahun), $this->buatGuru(), JenisPenugasan::WaliKelas, '2027-07-12');

        $this->assertSame([], app(PeringatanAktivasi::class)->untuk($tahun));
    }

    public function test_aktivasi_menyelesaikan_tahun_lama_dan_hanya_satu_yang_aktif(): void
    {
        $lama = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $baru = $this->buatTahun(2027);
        $berikutnya = $this->buatTahun(2028);

        app(AktifkanTahunAjaran::class)->handle($this->operator(), $baru);

        $this->assertSame(StatusTahunAjaran::Selesai, $lama->fresh()?->status);
        $this->assertSame(StatusTahunAjaran::Aktif, $baru->fresh()?->status);
        $this->assertSame($baru->id, TahunAjaran::aktif()?->id);

        app(AktifkanTahunAjaran::class)->handle($this->operator(), $berikutnya);

        $this->assertSame(1, TahunAjaran::query()->where('status', StatusTahunAjaran::Aktif)->count());
        $this->assertSame(StatusTahunAjaran::Selesai, $baru->refresh()->status);
    }

    public function test_aktivasi_tahun_yang_sudah_aktif_ditolak(): void
    {
        $aktif = $this->buatTahun(2027, StatusTahunAjaran::Aktif);

        $this->expectException(ValidationException::class);

        app(AktifkanTahunAjaran::class)->handle($this->operator(), $aktif);
    }

    public function test_aktivasi_dicatat_satu_kali_dengan_tahun_lama_dan_peringatan(): void
    {
        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $baru = $this->buatTahun(2027);

        app(AktifkanTahunAjaran::class)->handle($this->operator(), $baru);

        $log = LogAktivitas::query()->where('aksi', 'tahun_ajaran.aktifkan')->sole();
        $this->assertSame('2026/2027', $log->data_tambahan['tahun_selesai']);
        $this->assertNotEmpty($log->data_tambahan['peringatan']);
        $this->assertSame('disiapkan', $log->nilai_lama['status']);
        $this->assertSame('aktif', $log->nilai_baru['status']);
    }

    public function test_hanya_tahun_disiapkan_tanpa_kelas_yang_dapat_dihapus(): void
    {
        $operator = $this->operator();
        $polos = $this->buatTahun(2027);
        $berkelas = $this->buatTahun(2028);
        $this->buatKelas($berkelas);
        $aktif = $this->buatTahun(2026, StatusTahunAjaran::Aktif);

        foreach ([$berkelas, $aktif] as $tahun) {
            try {
                app(HapusTahunAjaran::class)->handle($operator, $tahun);
                $this->fail('Penghapusan seharusnya ditolak.');
            } catch (ValidationException) {
                $this->assertNotNull(TahunAjaran::query()->find($tahun->id));
            }
        }

        app(HapusTahunAjaran::class)->handle($operator, $polos);

        $this->assertNull(TahunAjaran::query()->find($polos->id));
        $this->assertSame(0, Semester::query()->where('tahun_ajaran_id', $polos->id)->count());
        $this->assertSame('2027/2028', LogAktivitas::query()->where('aksi', 'hapus')->sole()->nilai_lama['nama']);
    }

    public function test_tambah_dan_ubah_tercatat_di_log_dan_ubah_tanpa_perubahan_tidak(): void
    {
        $operator = $this->operator();
        $tahun = app(SimpanTahunAjaran::class)->handle($operator, $this->isianTahun());

        app(SimpanTahunAjaran::class)->handle($operator, $this->isianTahun(2027, ['ganjil_selesai' => '2027-12-20']), $tahun);
        app(SimpanTahunAjaran::class)->handle($operator, $this->isianTahun(2027, ['ganjil_selesai' => '2027-12-20']), $tahun);

        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'tambah')->count());
        $ubah = LogAktivitas::query()->where('aksi', 'ubah')->sole();
        $this->assertSame(['ganjil_selesai' => '2027-12-18'], $ubah->nilai_lama);
        $this->assertSame(['ganjil_selesai' => '2027-12-20'], $ubah->nilai_baru);
        $this->assertSame($operator->id, $ubah->akun_id);
    }

    /**
     * @return array<string, array{PeranBawaan|null}>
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
    public function test_peran_tanpa_izin_kelola_ditolak_di_setiap_action(PeranBawaan $peran): void
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $tahun = $this->buatTahun(2027);
        $lain = $this->buatTahun(2028);

        foreach ([
            fn () => app(SimpanTahunAjaran::class)->handle($akun, $this->isianTahun(2029)),
            fn () => app(SimpanTahunAjaran::class)->handle($akun, $this->isianTahun(2027), $tahun),
            fn () => app(AktifkanTahunAjaran::class)->handle($akun, $tahun),
            fn () => app(HapusTahunAjaran::class)->handle($akun, $tahun),
            fn () => app(SalinStrukturKelas::class)->handle($akun, $tahun, $lain),
            fn () => app(UsulanTahunAjaranBerikutnya::class)->handle($akun),
        ] as $tindakan) {
            try {
                $tindakan();
                $this->fail('Peran tanpa izin kelola seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertDatabaseCount('tahun_ajaran', 2);
        $this->assertSame(0, LogAktivitas::query()->count());
    }

    public function test_admin_boleh_mengelola(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        $tahun = app(SimpanTahunAjaran::class)->handle($admin, $this->isianTahun());

        $this->assertSame('2027/2028', $tahun->nama);
    }
}
