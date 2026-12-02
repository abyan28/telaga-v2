<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\HapusPenugasanGuru;
use App\Actions\Kesiswaan\SimpanPenugasanGuru;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\PenugasanGuru;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\TestCase;

/**
 * Penugasan guru dan pencarian kelas yang diampu: tumpang tindih, jenis, tanggal, tahun Selesai, izin, dan log (spec 1.7).
 */
class PenugasanGuruTest extends TestCase
{
    use DataAkademikUji;
    use RefreshDatabase;

    private function operator(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    /**
     * Isian penugasan yang sah.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isian(Kelas $kelas, Akun $guru, array $ubah = []): array
    {
        return array_merge([
            'kelas_id' => $kelas->id,
            'akun_id' => $guru->id,
            'jenis' => JenisPenugasan::WaliKelas->value,
            'tanggal_mulai' => '2027-07-12',
            'tanggal_selesai' => null,
        ], $ubah);
    }

    public function test_wali_kelas_dan_beberapa_pendamping_dapat_ditugaskan_dan_dicatat(): void
    {
        $kelas = $this->buatKelas($this->buatTahun());
        $operator = $this->operator();

        $wali = app(SimpanPenugasanGuru::class)->handle($operator, $this->isian($kelas, $this->buatGuru()));
        app(SimpanPenugasanGuru::class)->handle($operator, $this->isian($kelas, $this->buatGuru(), ['jenis' => 'guru_pendamping']));
        app(SimpanPenugasanGuru::class)->handle($operator, $this->isian($kelas, $this->buatGuru(), ['jenis' => 'guru_pendamping']));

        $this->assertSame(JenisPenugasan::WaliKelas, $wali->jenis);
        $this->assertSame(3, PenugasanGuru::query()->where('kelas_id', $kelas->id)->count());
        $this->assertSame(3, LogAktivitas::query()->where('aksi', 'tambah')->count());
    }

    public function test_satu_guru_boleh_memegang_beberapa_kelas(): void
    {
        $tahun = $this->buatTahun();
        $guru = $this->buatGuru();

        app(SimpanPenugasanGuru::class)->handle($this->operator(), $this->isian($this->buatKelas($tahun, 'A1'), $guru));
        app(SimpanPenugasanGuru::class)->handle($this->operator(), $this->isian($this->buatKelas($tahun, 'A2'), $guru, ['jenis' => 'guru_pendamping']));

        $this->assertSame(2, PenugasanGuru::query()->where('akun_id', $guru->id)->count());
    }

    public function test_dua_wali_kelas_yang_bertumpuk_ditolak_termasuk_yang_tanpa_tanggal_selesai(): void
    {
        $kelas = $this->buatKelas($this->buatTahun());
        $this->buatPenugasan($kelas, $this->buatGuru(), JenisPenugasan::WaliKelas, '2027-07-12');

        foreach ([
            ['tanggal_mulai' => '2027-07-12'],
            ['tanggal_mulai' => '2028-02-01'],
            ['tanggal_mulai' => '2027-01-01', 'tanggal_selesai' => '2027-07-12'],
        ] as $ubah) {
            try {
                app(SimpanPenugasanGuru::class)->handle($this->operator(), $this->isian($kelas, $this->buatGuru(), $ubah));
                $this->fail('Wali kelas bertumpuk seharusnya ditolak.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('jenis', $e->errors());
            }
        }

        $this->assertSame(1, PenugasanGuru::query()->count());
    }

    public function test_pergantian_wali_kelas_di_tengah_tahun_diterima_dan_tanggal_batas_bertumpuk(): void
    {
        $kelas = $this->buatKelas($this->buatTahun());
        $lama = $this->buatPenugasan($kelas, $this->buatGuru(), JenisPenugasan::WaliKelas, '2027-07-12', '2027-12-31');

        app(SimpanPenugasanGuru::class)->handle($this->operator(), $this->isian($kelas, $this->buatGuru(), ['tanggal_mulai' => '2028-01-01']));

        $this->assertSame(2, PenugasanGuru::query()->where('kelas_id', $kelas->id)->count());

        // Tanggal selesai yang lama sama dengan tanggal mulai yang baru dianggap bertumpuk.
        $this->expectException(ValidationException::class);
        app(SimpanPenugasanGuru::class)->handle($this->operator(), $this->isian($kelas, $this->buatGuru(), ['tanggal_mulai' => '2027-12-31', 'tanggal_selesai' => '2028-01-01']));
        $this->assertNotNull($lama->fresh());
    }

    public function test_wali_kelas_dua_kelas_berbeda_tidak_dianggap_bertumpuk(): void
    {
        $tahun = $this->buatTahun();
        $this->buatPenugasan($this->buatKelas($tahun, 'A1'), $this->buatGuru(), JenisPenugasan::WaliKelas, '2027-07-12');

        $baru = app(SimpanPenugasanGuru::class)->handle($this->operator(), $this->isian($this->buatKelas($tahun, 'A2'), $this->buatGuru()));

        $this->assertSame(JenisPenugasan::WaliKelas, $baru->jenis);
    }

    public function test_guru_yang_sama_tidak_boleh_bertumpuk_di_kelas_yang_sama(): void
    {
        $kelas = $this->buatKelas($this->buatTahun());
        $guru = $this->buatGuru();
        $this->buatPenugasan($kelas, $guru, JenisPenugasan::GuruPendamping, '2027-07-12');

        try {
            app(SimpanPenugasanGuru::class)->handle($this->operator(), $this->isian($kelas, $guru, ['jenis' => 'guru_pendamping', 'tanggal_mulai' => '2027-09-01']));
            $this->fail('Guru bertumpuk seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('akun_id', $e->errors());
        }

        // Berpindah jenis setelah penugasan pertama selesai tetap diterima.
        $this->buatPenugasan($kelas, $this->buatGuru(), JenisPenugasan::WaliKelas, '2027-07-12', '2027-08-31');
        $this->assertSame(2, PenugasanGuru::query()->count());
    }

    public function test_mengubah_penugasan_tidak_bertabrakan_dengan_dirinya_sendiri(): void
    {
        $kelas = $this->buatKelas($this->buatTahun());
        $guru = $this->buatGuru();
        $penugasan = $this->buatPenugasan($kelas, $guru, JenisPenugasan::WaliKelas, '2027-07-12');

        $diubah = app(SimpanPenugasanGuru::class)->handle($this->operator(), $this->isian($kelas, $guru, ['tanggal_selesai' => '2028-06-19']), $penugasan);

        $this->assertSame('2028-06-19', $diubah->tanggal_selesai?->toDateString());
        $log = LogAktivitas::query()->where('aksi', 'ubah')->sole();
        $this->assertSame(['tanggal_selesai' => null], $log->nilai_lama);
        $this->assertSame(['tanggal_selesai' => '2028-06-19'], $log->nilai_baru);
    }

    public function test_perubahan_tidak_memindahkan_kelas(): void
    {
        $tahun = $this->buatTahun();
        $kelas = $this->buatKelas($tahun, 'A1');
        $lain = $this->buatKelas($tahun, 'A2');
        $guru = $this->buatGuru();
        $penugasan = $this->buatPenugasan($kelas, $guru, JenisPenugasan::GuruPendamping, '2027-07-12');

        app(SimpanPenugasanGuru::class)->handle($this->operator(), $this->isian($lain, $guru, ['jenis' => 'guru_pendamping']), $penugasan);

        $this->assertSame($kelas->id, $penugasan->fresh()?->kelas_id);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function isianTidakSah(): array
    {
        return [
            'tanggal selesai sebelum mulai' => [['tanggal_mulai' => '2027-09-01', 'tanggal_selesai' => '2027-08-31'], 'tanggal_selesai'],
            'tanggal mulai kosong' => [['tanggal_mulai' => null], 'tanggal_mulai'],
            'jenis tidak dikenal' => [['jenis' => 'kepala'], 'jenis'],
            'kelas tidak ada' => [['kelas_id' => 999], 'kelas_id'],
        ];
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    #[DataProvider('isianTidakSah')]
    public function test_isian_tidak_sah_ditolak(array $ubah, string $kunci): void
    {
        $kelas = $this->buatKelas($this->buatTahun());

        try {
            app(SimpanPenugasanGuru::class)->handle($this->operator(), $this->isian($kelas, $this->buatGuru(), $ubah));
            $this->fail('Isian tidak sah seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kunci, $e->errors());
        }

        $this->assertDatabaseCount('penugasan_guru', 0);
    }

    public function test_tanggal_penugasan_boleh_di_luar_rentang_tahun_ajaran(): void
    {
        $kelas = $this->buatKelas($this->buatTahun());

        $penugasan = app(SimpanPenugasanGuru::class)->handle($this->operator(), $this->isian($kelas, $this->buatGuru(), ['tanggal_mulai' => '2027-07-01']));

        $this->assertSame('2027-07-01', $penugasan->tanggal_mulai->toDateString());
    }

    public function test_hanya_akun_guru_yang_aktif_dapat_ditugaskan(): void
    {
        $kelas = $this->buatKelas($this->buatTahun());
        $bukanGuru = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $nonaktif = Akun::factory()->berperan(PeranBawaan::Guru)->nonaktif()->create();
        $belumAktif = Akun::factory()->berperan(PeranBawaan::Guru)->belumAktif()->create();
        $tanpaPeran = Akun::factory()->create();

        foreach ([$bukanGuru, $nonaktif, $belumAktif, $tanpaPeran] as $akun) {
            try {
                app(SimpanPenugasanGuru::class)->handle($this->operator(), $this->isian($kelas, $akun));
                $this->fail('Akun yang bukan Guru aktif seharusnya ditolak.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('akun_id', $e->errors());
            }
        }

        $this->assertDatabaseCount('penugasan_guru', 0);
    }

    public function test_penugasan_di_tahun_selesai_tidak_dapat_ditambah_diubah_atau_dihapus(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Selesai));
        $guru = $this->buatGuru();
        $penugasan = $this->buatPenugasan($kelas, $guru, JenisPenugasan::WaliKelas, '2026-07-12');
        $operator = $this->operator();

        foreach ([
            fn () => app(SimpanPenugasanGuru::class)->handle($operator, $this->isian($kelas, $this->buatGuru(), ['jenis' => 'guru_pendamping'])),
            fn () => app(SimpanPenugasanGuru::class)->handle($operator, $this->isian($kelas, $guru, ['tanggal_selesai' => '2026-12-01']), $penugasan),
            fn () => app(HapusPenugasanGuru::class)->handle($operator, $penugasan),
        ] as $tindakan) {
            try {
                $tindakan();
                $this->fail('Tahun yang Selesai seharusnya dikunci.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(1, PenugasanGuru::query()->count());
    }

    public function test_penugasan_dapat_dihapus_dan_dicatat_nilai_lamanya(): void
    {
        $kelas = $this->buatKelas($this->buatTahun());
        $guru = $this->buatGuru();
        $penugasan = $this->buatPenugasan($kelas, $guru, JenisPenugasan::WaliKelas, '2027-07-12');

        app(HapusPenugasanGuru::class)->handle($this->operator(), $penugasan);

        $this->assertDatabaseCount('penugasan_guru', 0);
        $log = LogAktivitas::query()->where('aksi', 'hapus')->sole();
        $this->assertSame($guru->id, $log->nilai_lama['akun_id']);
        $this->assertSame('wali_kelas', $log->nilai_lama['jenis']);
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
        $kelas = $this->buatKelas($this->buatTahun());
        $guru = $this->buatGuru();
        $penugasan = $this->buatPenugasan($kelas, $guru, JenisPenugasan::WaliKelas, '2027-07-12');

        foreach ([
            fn () => app(SimpanPenugasanGuru::class)->handle($akun, $this->isian($kelas, $this->buatGuru(), ['jenis' => 'guru_pendamping'])),
            fn () => app(SimpanPenugasanGuru::class)->handle($akun, $this->isian($kelas, $guru, ['tanggal_selesai' => '2028-01-01']), $penugasan),
            fn () => app(HapusPenugasanGuru::class)->handle($akun, $penugasan),
        ] as $tindakan) {
            try {
                $tindakan();
                $this->fail('Peran tanpa izin kelola seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(1, PenugasanGuru::query()->count());
        $this->assertSame(0, LogAktivitas::query()->count());
    }

    public function test_kelas_diampu_oleh_mengikuti_tanggal_dan_jenis(): void
    {
        $tahun = $this->buatTahun();
        $guru = $this->buatGuru();
        $lain = $this->buatGuru();
        $a1 = $this->buatKelas($tahun, 'A1');
        $a2 = $this->buatKelas($tahun, 'A2');
        $b1 = $this->buatKelas($tahun, 'B1', 'B');
        $this->buatPenugasan($a1, $guru, JenisPenugasan::WaliKelas, '2027-07-12', '2027-12-31');
        $this->buatPenugasan($a2, $guru, JenisPenugasan::GuruPendamping, '2027-07-12');
        $this->buatPenugasan($b1, $guru, JenisPenugasan::WaliKelas, '2028-01-01');
        $this->buatPenugasan($b1, $lain, JenisPenugasan::GuruPendamping, '2028-01-01');

        $ampu = fn (string $tanggal, bool $wali = false): array => Kelas::query()
            ->diampuOleh($guru, Carbon::parse($tanggal), $wali)
            ->orderBy('nama')->pluck('nama')->all();

        $this->assertSame(['A1', 'A2'], $ampu('2027-08-01'));
        $this->assertSame(['A1', 'A2'], $ampu('2027-12-31'));
        $this->assertSame(['A2', 'B1'], $ampu('2028-01-01'));
        $this->assertSame(['A1'], $ampu('2027-08-01', true));
        $this->assertSame(['B1'], $ampu('2028-02-01', true));
        $this->assertSame([], $ampu('2027-07-11'));
        $this->assertSame(['B1'], Kelas::query()->diampuOleh($lain, Carbon::parse('2028-03-01'))->pluck('nama')->all());
    }

    public function test_kelas_pernah_diampu_oleh_termasuk_yang_sudah_selesai(): void
    {
        $tahun = $this->buatTahun();
        $guru = $this->buatGuru();
        $a1 = $this->buatKelas($tahun, 'A1');
        $this->buatKelas($tahun, 'A2');
        $this->buatPenugasan($a1, $guru, JenisPenugasan::WaliKelas, '2027-07-12', '2027-08-01');

        $this->assertSame([], Kelas::query()->diampuOleh($guru, Carbon::parse('2027-09-01'))->pluck('nama')->all());
        $this->assertSame(['A1'], Kelas::query()->pernahDiampuOleh($guru)->pluck('nama')->all());
    }

    public function test_wali_kelas_pada_tanggal_dan_keadaan_penugasan(): void
    {
        $kelas = $this->buatKelas($this->buatTahun());
        $lama = $this->buatGuru('Lama');
        $baru = $this->buatGuru('Baru');
        $a = $this->buatPenugasan($kelas, $lama, JenisPenugasan::WaliKelas, '2027-07-12', '2027-12-31');
        $b = $this->buatPenugasan($kelas, $baru, JenisPenugasan::WaliKelas, '2028-01-01');

        $this->assertSame('Lama', $kelas->waliKelasPada(Carbon::parse('2027-10-01'))?->nama);
        $this->assertSame('Baru', $kelas->waliKelasPada(Carbon::parse('2028-01-01'))?->nama);
        $this->assertNull($kelas->waliKelasPada(Carbon::parse('2027-01-01')));

        $hari = Carbon::parse('2027-12-31');
        $this->assertSame(PenugasanGuru::BERLAKU, $a->keadaan($hari));
        $this->assertSame(PenugasanGuru::BELUM_MULAI, $b->keadaan($hari));
        $this->assertSame(PenugasanGuru::SELESAI, $a->keadaan(Carbon::parse('2028-01-01')));
    }
}
