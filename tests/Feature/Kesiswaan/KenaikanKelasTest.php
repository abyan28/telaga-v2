<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\DaftarKenaikanKelas;
use App\Actions\Kesiswaan\SimpanRencanaKenaikan;
use App\Enums\Kesiswaan\HasilKenaikan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\RencanaKenaikan;
use App\Models\Kesiswaan\TahunAjaran;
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
 * Alat kenaikan kelas: daftar murid kelas asal dan aturan menyimpan rencana (spec 2.6, alur 4).
 */
class KenaikanKelasTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private TahunAjaran $lama;

    private TahunAjaran $tujuan;

    private Kelas $a1;

    private Kelas $b1;

    private Kelas $b1Baru;

    private Kelas $b2Baru;

    private Kelas $a1Baru;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-10 10:00:00');

        $this->lama = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->tujuan = $this->buatTahun(2027);
        $this->a1 = $this->buatKelas($this->lama, 'A1', 'A');
        $this->b1 = $this->buatKelas($this->lama, 'B1', 'B');
        $this->a1Baru = $this->buatKelas($this->tujuan, 'A1', 'A');
        $this->b1Baru = $this->buatKelas($this->tujuan, 'B1', 'B');
        $this->b2Baru = $this->buatKelas($this->tujuan, 'B2', 'B');
    }

    private function operator(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    /**
     * Murid Aktif yang ditempatkan di kelas tahun lama sejak awal tahun.
     */
    private function muridDi(Kelas $kelas, string $nama): Murid
    {
        $murid = $this->buatMurid(['nama_lengkap' => $nama]);
        $this->tempatkan($murid, $kelas, '2026-07-12');

        return $murid;
    }

    /**
     * Menyimpan rencana untuk satu murid dan mengembalikan jumlah yang berubah.
     */
    private function simpan(Kelas $asal, Murid $murid, ?HasilKenaikan $hasil, ?Kelas $kelasTujuan = null, ?Akun $pelaku = null): int
    {
        return app(SimpanRencanaKenaikan::class)->handle($pelaku ?? $this->operator(), $asal, [
            $murid->id => ['hasil' => $hasil?->value, 'kelas_tujuan_id' => $kelasTujuan?->id],
        ]);
    }

    /**
     * Menjalankan penyimpanan dan mengembalikan pesan penolakannya.
     */
    private function pesanDitolak(callable $kerja): string
    {
        try {
            $kerja();
        } catch (ValidationException $e) {
            return implode(' ', $e->validator->errors()->all());
        }

        $this->fail('Penyimpanan seharusnya ditolak.');
    }

    public function test_daftar_murid_kelas_asal_hanya_murid_aktif_di_kelas_terakhirnya(): void
    {
        $tetap = $this->muridDi($this->a1, 'Ani Tetap');
        $pindahKelas = $this->muridDi($this->b1, 'Budi Pindah Kelas');
        // Pindah dari B1 ke A1 di tengah tahun: ikut kelas terakhirnya.
        $pindahKelas->penempatan()->update(['tanggal_selesai' => '2026-10-31']);
        $this->tempatkan($pindahKelas, $this->a1, '2026-11-01');
        $lulus = $this->muridDi($this->a1, 'Cici Pindah Sekolah');
        $lulus->update(['status' => StatusMurid::Pindah]);

        $daftar = app(DaftarKenaikanKelas::class);

        $this->assertSame(['Ani Tetap', 'Budi Pindah Kelas'], $daftar->murid($this->a1, $this->tujuan)->pluck('nama_lengkap')->all());
        $this->assertSame([], $daftar->murid($this->b1, $this->tujuan)->pluck('nama_lengkap')->all());
        $this->assertSame([$tetap->id => $this->a1->id, $pindahKelas->id => $this->a1->id], $daftar->petaKelasAsal($this->lama));
    }

    public function test_pilihan_hasil_dan_kelas_tujuan_mengikuti_tingkat(): void
    {
        $daftar = app(DaftarKenaikanKelas::class);

        $this->assertSame([HasilKenaikan::Naik], $daftar->pilihanHasil($this->a1));
        $this->assertSame([HasilKenaikan::Lulus, HasilKenaikan::TinggalKelas], $daftar->pilihanHasil($this->b1));
        $this->assertSame([$this->b1Baru->id => 'B1', $this->b2Baru->id => 'B2'], $daftar->pilihanKelasTujuan($this->a1, $this->tujuan));
        $this->assertSame([$this->b1Baru->id => 'B1', $this->b2Baru->id => 'B2'], $daftar->pilihanKelasTujuan($this->b1, $this->tujuan));
    }

    public function test_kelompok_a_naik_ke_kelompok_b(): void
    {
        $murid = $this->muridDi($this->a1, 'Ani');

        $this->assertSame(1, $this->simpan($this->a1, $murid, HasilKenaikan::Naik, $this->b2Baru));

        $rencana = RencanaKenaikan::query()->sole();
        $this->assertSame($murid->id, $rencana->murid_id);
        $this->assertSame($this->tujuan->id, $rencana->tahun_ajaran_id);
        $this->assertSame(HasilKenaikan::Naik, $rencana->hasil);
        $this->assertSame($this->b2Baru->id, $rencana->kelas_tujuan_id);
        $this->assertNull($rencana->diterapkan_pada);
    }

    public function test_kelompok_a_tidak_dapat_tinggal_kelas_atau_lulus(): void
    {
        $murid = $this->muridDi($this->a1, 'Ani');

        $this->assertStringContainsString('selalu naik', $this->pesanDitolak(fn () => $this->simpan($this->a1, $murid, HasilKenaikan::TinggalKelas, $this->a1Baru)));
        $this->assertStringContainsString('selalu naik', $this->pesanDitolak(fn () => $this->simpan($this->a1, $murid, HasilKenaikan::Lulus)));
        $this->assertSame(0, RencanaKenaikan::query()->count());
    }

    public function test_kelompok_a_tidak_dapat_naik_ke_kelas_kelompok_a(): void
    {
        $murid = $this->muridDi($this->a1, 'Ani');

        $pesan = $this->pesanDitolak(fn () => $this->simpan($this->a1, $murid, HasilKenaikan::Naik, $this->a1Baru));

        $this->assertStringContainsString('harus kelas Kelompok B', $pesan);
    }

    public function test_naik_tanpa_kelas_tujuan_ditolak(): void
    {
        $murid = $this->muridDi($this->a1, 'Ani');

        $this->assertStringContainsString('Pilih kelas tujuan untuk Ani', $this->pesanDitolak(fn () => $this->simpan($this->a1, $murid, HasilKenaikan::Naik)));
    }

    public function test_kelompok_b_lulus_tanpa_kelas_dan_tinggal_kelas_di_kelompok_b(): void
    {
        $lulus = $this->muridDi($this->b1, 'Budi');
        $tinggal = $this->muridDi($this->b1, 'Cici');

        app(SimpanRencanaKenaikan::class)->handle($this->operator(), $this->b1, [
            // Kelas tujuan untuk Lulus diabaikan.
            $lulus->id => ['hasil' => 'lulus', 'kelas_tujuan_id' => $this->b1Baru->id],
            $tinggal->id => ['hasil' => 'tinggal_kelas', 'kelas_tujuan_id' => $this->b1Baru->id],
        ]);

        $rencana = RencanaKenaikan::query()->get()->keyBy('murid_id');
        $this->assertSame(HasilKenaikan::Lulus, $rencana[$lulus->id]->hasil);
        $this->assertNull($rencana[$lulus->id]->kelas_tujuan_id);
        $this->assertSame(HasilKenaikan::TinggalKelas, $rencana[$tinggal->id]->hasil);
        $this->assertSame($this->b1Baru->id, $rencana[$tinggal->id]->kelas_tujuan_id);
    }

    public function test_kelompok_b_tidak_dapat_naik_atau_tinggal_kelas_ke_kelompok_a(): void
    {
        $murid = $this->muridDi($this->b1, 'Budi');

        $this->assertStringContainsString('tingkat akhir hanya dapat Lulus atau Tinggal kelas', $this->pesanDitolak(fn () => $this->simpan($this->b1, $murid, HasilKenaikan::Naik, $this->b1Baru)));
        $this->assertStringContainsString('harus kelas Kelompok B', $this->pesanDitolak(fn () => $this->simpan($this->b1, $murid, HasilKenaikan::TinggalKelas, $this->a1Baru)));
    }

    public function test_kelas_tujuan_di_tahun_lain_ditolak(): void
    {
        $murid = $this->muridDi($this->a1, 'Ani');
        $kelasLain = $this->buatKelas($this->buatTahun(2028), 'B9', 'B');

        $this->assertStringContainsString('harus kelas Kelompok B di tahun ajaran 2027/2028', $this->pesanDitolak(fn () => $this->simpan($this->a1, $murid, HasilKenaikan::Naik, $kelasLain)));
    }

    public function test_murid_yang_bukan_dari_kelas_asal_ditolak(): void
    {
        $muridB = $this->muridDi($this->b1, 'Budi');
        $tanpaKelas = $this->buatMurid(['nama_lengkap' => 'Dodi']);

        $this->assertStringContainsString('Budi bukan murid Aktif kelas A1', $this->pesanDitolak(fn () => $this->simpan($this->a1, $muridB, HasilKenaikan::Naik, $this->b1Baru)));
        $this->assertStringContainsString('Dodi bukan murid Aktif kelas A1', $this->pesanDitolak(fn () => $this->simpan($this->a1, $tanpaKelas, HasilKenaikan::Naik, $this->b1Baru)));
    }

    public function test_murid_tidak_aktif_ditolak(): void
    {
        $murid = $this->muridDi($this->a1, 'Ani');
        $murid->update(['status' => StatusMurid::Keluar]);

        $this->assertStringContainsString('bukan murid Aktif kelas A1', $this->pesanDitolak(fn () => $this->simpan($this->a1, $murid, HasilKenaikan::Naik, $this->b1Baru)));
    }

    public function test_murid_yang_sudah_ditempatkan_di_tahun_tujuan_ditolak(): void
    {
        $murid = $this->muridDi($this->a1, 'Ani');
        $this->tempatkan($murid, $this->b2Baru, '2027-07-12');

        $pesan = $this->pesanDitolak(fn () => $this->simpan($this->a1, $murid, HasilKenaikan::Naik, $this->b1Baru));

        $this->assertStringContainsString('sudah ditempatkan di kelas B2 tahun ajaran 2027/2028', $pesan);
    }

    public function test_hasil_kosong_menghapus_rencana_dan_ubah_mengganti_rencana(): void
    {
        $murid = $this->muridDi($this->b1, 'Budi');
        $this->simpan($this->b1, $murid, HasilKenaikan::Lulus);

        $this->simpan($this->b1, $murid, HasilKenaikan::TinggalKelas, $this->b2Baru);
        $this->assertSame(HasilKenaikan::TinggalKelas, RencanaKenaikan::query()->sole()->hasil);

        $this->simpan($this->b1, $murid, null);
        $this->assertSame(0, RencanaKenaikan::query()->count());
    }

    public function test_satu_baris_salah_membatalkan_semuanya(): void
    {
        $benar = $this->muridDi($this->a1, 'Ani');
        $salah = $this->muridDi($this->a1, 'Bela');

        $this->expectException(ValidationException::class);

        try {
            app(SimpanRencanaKenaikan::class)->handle($this->operator(), $this->a1, [
                $benar->id => ['hasil' => 'naik', 'kelas_tujuan_id' => $this->b1Baru->id],
                $salah->id => ['hasil' => 'naik', 'kelas_tujuan_id' => null],
            ]);
        } finally {
            $this->assertSame(0, RencanaKenaikan::query()->count());
        }
    }

    public function test_tanpa_tahun_tujuan_ditolak(): void
    {
        $murid = $this->muridDi($this->a1, 'Ani');
        $this->tujuan->kelas()->delete();
        $this->tujuan->semester()->delete();
        $this->tujuan->delete();

        $this->assertStringContainsString('Buat tahun ajaran berikutnya', $this->pesanDitolak(fn () => $this->simpan($this->a1, $murid, HasilKenaikan::Naik, $this->b1Baru)));
    }

    public function test_kelas_asal_di_luar_tahun_aktif_ditolak(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Ani']);
        $this->tempatkan($murid, $this->a1Baru, '2027-07-12');

        $this->assertStringContainsString('hanya dari kelas tahun ajaran Aktif', $this->pesanDitolak(fn () => $this->simpan($this->a1Baru, $murid, HasilKenaikan::Naik, $this->b1Baru)));
    }

    public function test_tujuan_adalah_tahun_disiapkan_terdekat_setelah_tahun_aktif(): void
    {
        $this->buatTahun(2028);

        $this->assertSame($this->tujuan->id, TahunAjaran::tujuanKenaikan()?->id);

        $this->lama->update(['status' => StatusTahunAjaran::Selesai]);
        $this->assertNull(TahunAjaran::tujuanKenaikan(), 'Tanpa tahun Aktif tidak ada tahun asal.');
        $this->assertSame($this->tujuan->id, TahunAjaran::berikutnya()?->id);
    }

    public function test_simpan_dicatat_dengan_nilai_lama_dan_baru_dan_tanpa_perubahan_tidak_dicatat(): void
    {
        $operator = $this->operator();
        $murid = $this->muridDi($this->a1, 'Ani');

        $this->simpan($this->a1, $murid, HasilKenaikan::Naik, $this->b1Baru, $operator);
        $this->simpan($this->a1, $murid, HasilKenaikan::Naik, $this->b2Baru, $operator);
        $this->assertSame(0, $this->simpan($this->a1, $murid, HasilKenaikan::Naik, $this->b2Baru, $operator));

        $log = LogAktivitas::query()->where('aksi', AksiLog::KenaikanSimpan->value)->orderBy('id')->get();
        $this->assertCount(2, $log);
        $this->assertSame($operator->id, $log[1]->akun_id);
        $this->assertSame('kelas', $log[1]->subjek_tipe);
        $this->assertSame($this->a1->id, $log[1]->subjek_id);
        $this->assertSame(['Ani' => 'Naik ke B1'], $log[1]->nilai_lama);
        $this->assertSame(['Ani' => 'Naik ke B2'], $log[1]->nilai_baru);
        $this->assertSame(['Ani' => null], $log[0]->nilai_lama);
    }

    /**
     * @return array<string, array{PeranBawaan, bool}>
     */
    public static function peranDanIzin(): array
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

    #[DataProvider('peranDanIzin')]
    public function test_hanya_pemegang_akademik_kelola_yang_menyimpan(PeranBawaan $peran, bool $boleh): void
    {
        $murid = $this->muridDi($this->a1, 'Ani');
        $akun = Akun::factory()->berperan($peran)->create();

        if (! $boleh) {
            $this->expectException(AuthorizationException::class);
        }

        $this->simpan($this->a1, $murid, HasilKenaikan::Naik, $this->b1Baru, $akun);

        $this->assertSame(1, RencanaKenaikan::query()->count());
    }
}
