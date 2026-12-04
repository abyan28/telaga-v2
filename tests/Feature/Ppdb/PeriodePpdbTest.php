<?php

namespace Tests\Feature\Ppdb;

use App\Actions\Ppdb\AturAktifJenisDokumen;
use App\Actions\Ppdb\BukaPeriodePpdb;
use App\Actions\Ppdb\HapusJenisDokumen;
use App\Actions\Ppdb\HapusPeriodePpdb;
use App\Actions\Ppdb\SimpanJenisDokumen;
use App\Actions\Ppdb\SimpanPeriodePpdb;
use App\Actions\Ppdb\TutupPeriodePpdb;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\KodeJenisDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Ppdb\RiwayatPendaftaran;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Database\Seeders\JenisDokumenBawaanSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\ValidationException;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Periode PPDB, dokumen wajib, dan kuota (alur 5, spec 4.1): kursi terisi, simpan, buka, tutup (termasuk otomatis),
 * hapus, jenis dokumen, dan izin.
 */
class PeriodePpdbTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private Akun $operator;

    private TahunAjaran $tahun;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-05 09:00:00');

        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->tahun = $this->buatTahun(2027);
    }

    /**
     * Isian periode yang sah. `$ubah` menimpa sebagian isian.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isian(array $ubah = []): array
    {
        return array_merge([
            'tahun_ajaran_id' => $this->tahun->id,
            'tanggal_buka' => '2026-10-01',
            'tanggal_tutup' => '2027-06-30',
            'kuota' => 60,
            'dokumen_wajib' => JenisDokumen::query()->pluck('id')->all(),
        ], $ubah);
    }

    /**
     * Menyimpan periode lewat action sebagai Operator.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function simpan(array $ubah = [], ?PeriodePpdb $periode = null): PeriodePpdb
    {
        return app(SimpanPeriodePpdb::class)->handle($this->operator, $this->isian($ubah), $periode);
    }

    /**
     * Menjalankan aksi yang diharapkan ditolak, lalu mengembalikan pesan penolakannya.
     */
    private function pesanTolak(callable $aksi): string
    {
        try {
            $aksi();
        } catch (ValidationException $e) {
            return $e->validator->errors()->first();
        }

        $this->fail('Aksi seharusnya ditolak.');
    }

    public function test_kursi_terisi_menghitung_status_yang_menahan_kursi_dan_peralihan_draf(): void
    {
        $periode = $this->buatPeriode($this->tahun, StatusPeriodePpdb::Dibuka, kuota: 4);

        foreach ([StatusPendaftaran::Dikirim, StatusPendaftaran::PerluPerbaikan, StatusPendaftaran::Diterima] as $status) {
            $this->buatPendaftaran($periode, $status);
        }

        // Tidak dihitung: draf PPDB, daftar tunggu, ditolak, dibatalkan.
        foreach ([StatusPendaftaran::Draf, StatusPendaftaran::DaftarTunggu, StatusPendaftaran::Ditolak, StatusPendaftaran::Dibatalkan] as $status) {
            $this->buatPendaftaran($periode, $status);
        }

        $this->assertSame(3, $periode->kursiTerisi());
        $this->assertFalse($periode->kuotaPenuh());

        // Pendaftaran peralihan menahan kursi sejak dibuat, termasuk selama masih Draf. Pindahan Dikirim juga dihitung.
        $this->buatPendaftaran($periode, StatusPendaftaran::Draf, JenisPendaftaran::Peralihan);
        $this->assertSame(4, $periode->kursiTerisi());
        $this->assertTrue($periode->kuotaPenuh());
        $this->assertSame(0, $periode->sisaKursi());

        $periode->update(['kuota' => 5]);
        $this->buatPendaftaran($periode, StatusPendaftaran::Dikirim, JenisPendaftaran::Pindahan);
        $this->assertSame(5, $periode->kursiTerisi());
    }

    public function test_periode_baru_berstatus_draf_dengan_jatuh_tempo_bawaan_dan_tercatat_di_log(): void
    {
        $periode = $this->simpan();

        $this->assertSame(StatusPeriodePpdb::Draf, $periode->status);
        $this->assertSame('2027-01-31', $periode->jatuh_tempo_uang_pangkal->toDateString());
        $this->assertSame(3, $periode->dokumenWajib()->count());

        $log = LogAktivitas::query()->where('aksi', AksiLog::Tambah->value)->where('subjek_tipe', 'periode_ppdb')->sole();
        $this->assertSame('menambah periode PPDB 2027/2028', $log->keterangan);
        $this->assertSame('Kartu Keluarga, Akta Kelahiran, Foto Anak', $log->nilai_baru['dokumen_wajib'] ?? null);

        // Jatuh tempo yang diisi tetap dipakai.
        $this->assertSame('2027-02-28', $this->simpan(['jatuh_tempo_uang_pangkal' => '2027-02-28'], $periode)->fresh()?->jatuh_tempo_uang_pangkal->toDateString());
    }

    public function test_tahun_tujuan_selesai_atau_sudah_berperiode_ditolak(): void
    {
        $this->simpan();
        $this->assertSame('Tahun ajaran 2027/2028 sudah punya periode PPDB.', $this->pesanTolak(fn () => $this->simpan()));

        $selesai = $this->buatTahun(2025, StatusTahunAjaran::Selesai);
        $this->assertSame('Tahun ajaran 2025/2026 sudah Selesai.', $this->pesanTolak(fn () => $this->simpan(['tahun_ajaran_id' => $selesai->id])));
    }

    public function test_tanggal_kuota_dan_dokumen_diperiksa(): void
    {
        $this->assertSame('Tanggal tutup tidak boleh sebelum tanggal buka.', $this->pesanTolak(fn () => $this->simpan(['tanggal_tutup' => '2026-09-30'])));
        $this->assertSame('Pilih minimal satu dokumen wajib.', $this->pesanTolak(fn () => $this->simpan(['dokumen_wajib' => []])));
        $this->assertStringContainsString('Kuota', $this->pesanTolak(fn () => $this->simpan(['kuota' => 0])));

        $ktp = app(SimpanJenisDokumen::class)->handle($this->operator, ['nama' => 'KTP Orang Tua']);
        app(AturAktifJenisDokumen::class)->handle($this->operator, $ktp, false);
        $this->assertSame('Jenis dokumen nonaktif tidak dapat dipilih: KTP Orang Tua.', $this->pesanTolak(fn () => $this->simpan(['dokumen_wajib' => [$ktp->id]])));
    }

    public function test_jenis_nonaktif_yang_sudah_dipakai_periode_tetap_berlaku_saat_periode_diubah(): void
    {
        $ktp = app(SimpanJenisDokumen::class)->handle($this->operator, ['nama' => 'KTP Orang Tua']);
        $periode = $this->simpan(['dokumen_wajib' => [$ktp->id]]);
        app(AturAktifJenisDokumen::class)->handle($this->operator, $ktp, false);

        $this->simpan(['dokumen_wajib' => [$ktp->id], 'kuota' => 70], $periode);

        $this->assertSame(70, $periode->fresh()?->kuota);
        $this->assertSame([$ktp->id], $periode->dokumenWajib()->pluck('jenis_dokumen.id')->all());
    }

    public function test_kuota_tidak_boleh_di_bawah_kursi_terisi(): void
    {
        $periode = $this->simpan(['kuota' => 5]);

        foreach (range(1, 3) as $_) {
            $this->buatPendaftaran($periode);
        }

        $this->assertSame('Kuota tidak boleh di bawah kursi terisi (3).', $this->pesanTolak(fn () => $this->simpan(['kuota' => 2], $periode)));

        $this->simpan(['kuota' => 3], $periode);
        $this->assertTrue($periode->fresh()?->kuotaPenuh());
    }

    public function test_dokumen_wajib_terkunci_setelah_formulir_dikirim_tetapi_kuota_tetap_dapat_diubah(): void
    {
        $periode = $this->simpan();
        $kk = JenisDokumen::query()->where('kode', KodeJenisDokumen::KartuKeluarga->value)->value('id');

        // Peralihan yang belum dikirim belum mengunci dokumen.
        $this->buatPendaftaran($periode, StatusPendaftaran::Draf, JenisPendaftaran::Peralihan);
        $this->simpan(['dokumen_wajib' => [$kk]], $periode);
        $this->assertSame([$kk], $periode->dokumenWajib()->pluck('jenis_dokumen.id')->all());

        $this->buatPendaftaran($periode);
        $this->assertTrue($periode->dokumenTerkunci());
        $this->assertSame(
            'Sudah ada formulir yang dikirim pada periode ini, jadi dokumen wajibnya tidak dapat diubah.',
            $this->pesanTolak(fn () => $this->simpan([], $periode)),
        );

        $this->simpan(['dokumen_wajib' => [$kk], 'kuota' => 80], $periode);
        $this->assertSame(80, $periode->fresh()?->kuota);
    }

    public function test_tahun_tujuan_tidak_dapat_diganti_setelah_ada_pendaftaran(): void
    {
        $periode = $this->simpan();
        $lain = $this->buatTahun(2028);

        $this->simpan(['tahun_ajaran_id' => $lain->id], $periode);
        $this->assertSame($lain->id, $periode->fresh()?->tahun_ajaran_id);

        $this->buatPendaftaran($periode, StatusPendaftaran::Draf);
        $this->assertSame(
            'Periode ini sudah punya pendaftaran, jadi tahun ajaran tujuannya tidak dapat diganti.',
            $this->pesanTolak(fn () => $this->simpan(['tahun_ajaran_id' => $this->tahun->id], $periode)),
        );
    }

    public function test_buka_tutup_dan_buka_kembali_tercatat_di_log(): void
    {
        $periode = $this->simpan();
        $buka = app(BukaPeriodePpdb::class);

        $buka->handle($this->operator, $periode);
        $this->assertSame(StatusPeriodePpdb::Dibuka, $periode->fresh()?->status);
        $this->assertSame($periode->id, PeriodePpdb::dibuka()?->id);
        $this->assertSame('Periode PPDB 2027/2028 sudah Dibuka.', $this->pesanTolak(fn () => $buka->handle($this->operator, $periode)));

        app(TutupPeriodePpdb::class)->handle($this->operator, $periode);
        $this->assertSame(StatusPeriodePpdb::Ditutup, $periode->fresh()->status);
        $this->assertSame('Periode PPDB 2027/2028 sudah Ditutup.', $this->pesanTolak(fn () => app(TutupPeriodePpdb::class)->handle($this->operator, $periode)));

        $buka->handle($this->operator, $periode);
        $this->assertSame(StatusPeriodePpdb::Dibuka, $periode->fresh()->status);

        $this->assertSame(
            ['membuka periode PPDB 2027/2028', 'menutup periode PPDB 2027/2028', 'membuka kembali periode PPDB 2027/2028'],
            LogAktivitas::query()->whereIn('aksi', [AksiLog::PpdbPeriodeBuka->value, AksiLog::PpdbPeriodeTutup->value])->orderBy('id')->pluck('keterangan')->all(),
        );
    }

    public function test_periode_draf_dapat_langsung_ditutup(): void
    {
        $periode = $this->simpan();

        app(TutupPeriodePpdb::class)->handle($this->operator, $periode);

        $this->assertSame(StatusPeriodePpdb::Ditutup, $periode->fresh()?->status);
    }

    public function test_hanya_satu_periode_yang_dapat_dibuka(): void
    {
        $periode = $this->simpan();
        $lain = $this->simpan(['tahun_ajaran_id' => $this->buatTahun(2028)->id]);
        app(BukaPeriodePpdb::class)->handle($this->operator, $periode);

        $this->assertSame(
            'Periode PPDB 2027/2028 masih Dibuka. Tutup dulu periode itu.',
            $this->pesanTolak(fn () => app(BukaPeriodePpdb::class)->handle($this->operator, $lain)),
        );
    }

    public function test_buka_ditolak_jika_tanggal_tutup_lewat_atau_tahun_selesai(): void
    {
        $periode = $this->simpan(['tanggal_buka' => '2026-09-01', 'tanggal_tutup' => '2026-10-04']);
        $this->assertSame(
            'Tanggal tutup 04/10/2026 sudah lewat. Ubah tanggal tutupnya dulu.',
            $this->pesanTolak(fn () => app(BukaPeriodePpdb::class)->handle($this->operator, $periode)),
        );

        // Tanggal tutup hari ini masih boleh, dan tanpa tanggal tutup juga boleh.
        $this->simpan(['tanggal_buka' => '2026-09-01', 'tanggal_tutup' => '2026-10-05'], $periode);
        app(BukaPeriodePpdb::class)->handle($this->operator, $periode);
        $this->assertSame(StatusPeriodePpdb::Dibuka, $periode->fresh()?->status);

        app(TutupPeriodePpdb::class)->handle($this->operator, $periode);
        $this->tahun->update(['status' => StatusTahunAjaran::Selesai]);
        $this->assertSame(
            'Tahun ajaran 2027/2028 sudah Selesai, jadi periodenya tidak dapat dibuka.',
            $this->pesanTolak(fn () => app(BukaPeriodePpdb::class)->handle($this->operator, $periode)),
        );
    }

    public function test_tutup_menolak_daftar_tunggu_dengan_riwayat_dan_buka_kembali_tidak_memulihkannya(): void
    {
        $periode = $this->buatPeriode($this->tahun, StatusPeriodePpdb::Dibuka, kuota: 1);
        $diterima = $this->buatPendaftaran($periode, StatusPendaftaran::Diterima);
        $tunggu = [$this->buatPendaftaran($periode, StatusPendaftaran::DaftarTunggu), $this->buatPendaftaran($periode, StatusPendaftaran::DaftarTunggu)];

        $ditolak = app(TutupPeriodePpdb::class)->handle($this->operator, $periode);

        $this->assertSame(2, $ditolak);
        $this->assertSame(StatusPendaftaran::Diterima, $diterima->fresh()?->status);

        foreach ($tunggu as $pendaftaran) {
            $this->assertSame(StatusPendaftaran::Ditolak, $pendaftaran->fresh()?->status);
            $riwayat = RiwayatPendaftaran::query()->where('pendaftaran_id', $pendaftaran->id)->sole();
            $this->assertSame(StatusPendaftaran::DaftarTunggu, $riwayat->status_lama);
            $this->assertSame(StatusPendaftaran::Ditolak, $riwayat->status_baru);
            $this->assertSame('Kuota penuh.', $riwayat->catatan);
            $this->assertSame($this->operator->id, $riwayat->oleh_id);
        }

        $log = LogAktivitas::query()->where('aksi', AksiLog::PpdbPeriodeTutup->value)->sole();
        $this->assertSame(['daftar_tunggu_ditolak' => 2], $log->data_tambahan);

        app(BukaPeriodePpdb::class)->handle($this->operator, $periode);
        $this->assertSame(StatusPendaftaran::Ditolak, $tunggu[0]->fresh()?->status);
    }

    public function test_periode_tertutup_otomatis_setelah_tanggal_tutup_lewat_dan_aman_diulang(): void
    {
        $periode = $this->simpan(['tanggal_tutup' => '2026-10-31']);
        app(BukaPeriodePpdb::class)->handle($this->operator, $periode);
        $tunggu = $this->buatPendaftaran($periode, StatusPendaftaran::DaftarTunggu);

        // Pada tanggal tutup, periode masih Dibuka.
        Carbon::setTestNow('2026-10-31 23:00:00');
        Artisan::call('telaga:tutup-periode-ppdb');
        $this->assertSame(StatusPeriodePpdb::Dibuka, $periode->fresh()?->status);

        Carbon::setTestNow('2026-11-01 00:10:00');
        $this->assertSame(0, Artisan::call('telaga:tutup-periode-ppdb'));
        $this->assertSame(StatusPeriodePpdb::Ditutup, $periode->fresh()->status);
        $this->assertSame(StatusPendaftaran::Ditolak, $tunggu->fresh()?->status);
        $this->assertNull(RiwayatPendaftaran::query()->where('pendaftaran_id', $tunggu->id)->sole()->oleh_id);

        $log = LogAktivitas::query()->where('aksi', AksiLog::PpdbPeriodeTutup->value)->sole();
        $this->assertNull($log->akun_id);
        $this->assertSame('menutup otomatis periode PPDB 2027/2028', $log->keterangan);

        Artisan::call('telaga:tutup-periode-ppdb');
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::PpdbPeriodeTutup->value)->count());
    }

    public function test_periode_tanpa_tanggal_tutup_tidak_ditutup_otomatis(): void
    {
        $periode = $this->simpan(['tanggal_tutup' => null]);
        app(BukaPeriodePpdb::class)->handle($this->operator, $periode);

        Carbon::setTestNow('2027-12-01 00:10:00');
        Artisan::call('telaga:tutup-periode-ppdb');

        $this->assertSame(StatusPeriodePpdb::Dibuka, $periode->fresh()?->status);
    }

    public function test_periode_berpendaftaran_tidak_dapat_dihapus(): void
    {
        $periode = $this->simpan();
        $this->buatPendaftaran($periode, StatusPendaftaran::Draf);
        $this->assertSame(
            'Periode PPDB 2027/2028 sudah punya pendaftaran, jadi tidak dapat dihapus.',
            $this->pesanTolak(fn () => app(HapusPeriodePpdb::class)->handle($this->operator, $periode)),
        );

        $kosong = $this->simpan(['tahun_ajaran_id' => $this->buatTahun(2028)->id]);
        app(HapusPeriodePpdb::class)->handle($this->operator, $kosong);
        $this->assertNull(PeriodePpdb::query()->find($kosong->id));
        $this->assertDatabaseMissing('periode_dokumen', ['periode_ppdb_id' => $kosong->id]);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::Hapus->value)->where('subjek_tipe', 'periode_ppdb')->count());
    }

    public function test_jenis_dokumen_bawaan_terpasang_sekali_dan_nama_yang_diubah_tidak_ditimpa(): void
    {
        $kk = JenisDokumen::query()->where('kode', KodeJenisDokumen::KartuKeluarga->value)->sole();
        app(SimpanJenisDokumen::class)->handle($this->operator, ['nama' => 'Kartu Keluarga (KK)'], $kk);

        $this->seed(JenisDokumenBawaanSeeder::class);

        $this->assertDatabaseCount('jenis_dokumen', 3);
        $this->assertSame('Kartu Keluarga (KK)', $kk->fresh()?->nama);
    }

    public function test_jenis_dokumen_baru_mendapat_kode_dari_nama_dan_nama_ganda_ditolak(): void
    {
        $ktp = app(SimpanJenisDokumen::class)->handle($this->operator, ['nama' => 'KTP Orang Tua']);

        $this->assertSame('ktp_orang_tua', $ktp->kode);
        $this->assertTrue($ktp->aktif);
        $this->assertFalse($ktp->bawaan());
        $this->assertSame('Nama jenis dokumen sudah dipakai.', $this->pesanTolak(fn () => app(SimpanJenisDokumen::class)->handle($this->operator, ['nama' => 'KTP Orang Tua'])));

        // Kode tidak ikut berubah saat nama diganti, dan kode yang sudah dipakai diberi angka.
        app(SimpanJenisDokumen::class)->handle($this->operator, ['nama' => 'KTP Ayah'], $ktp);
        $this->assertSame('ktp_orang_tua', $ktp->fresh()?->kode);
        $this->assertSame('ktp_orang_tua_2', app(SimpanJenisDokumen::class)->handle($this->operator, ['nama' => 'KTP orang-tua'])->kode);
    }

    public function test_jenis_bawaan_tidak_dapat_dinonaktifkan_atau_dihapus_dan_jenis_terpakai_tidak_dapat_dihapus(): void
    {
        $foto = JenisDokumen::query()->where('kode', KodeJenisDokumen::FotoAnak->value)->sole();
        $this->assertSame('Jenis bawaan Foto Anak tidak dapat dinonaktifkan.', $this->pesanTolak(fn () => app(AturAktifJenisDokumen::class)->handle($this->operator, $foto, false)));
        $this->assertSame('Jenis bawaan Foto Anak tidak dapat dihapus.', $this->pesanTolak(fn () => app(HapusJenisDokumen::class)->handle($this->operator, $foto)));

        $ktp = app(SimpanJenisDokumen::class)->handle($this->operator, ['nama' => 'KTP Orang Tua']);
        $this->simpan(['dokumen_wajib' => [$ktp->id]]);
        $this->assertStringContainsString('sudah dipakai periode atau pendaftaran', $this->pesanTolak(fn () => app(HapusJenisDokumen::class)->handle($this->operator, $ktp)));

        app(AturAktifJenisDokumen::class)->handle($this->operator, $ktp, false);
        $this->assertFalse($ktp->fresh()?->aktif);

        $sertifikat = app(SimpanJenisDokumen::class)->handle($this->operator, ['nama' => 'Sertifikat Vaksin']);
        app(HapusJenisDokumen::class)->handle($this->operator, $sertifikat);
        $this->assertNull(JenisDokumen::query()->find($sertifikat->id));
    }

    public function test_hanya_pemegang_ppdb_periode_yang_mengelola(): void
    {
        $periode = $this->simpan();

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru, PeranBawaan::Wali] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            foreach ([
                fn () => app(SimpanPeriodePpdb::class)->handle($akun, $this->isian(), $periode),
                fn () => app(BukaPeriodePpdb::class)->handle($akun, $periode),
                fn () => app(TutupPeriodePpdb::class)->handle($akun, $periode),
                fn () => app(HapusPeriodePpdb::class)->handle($akun, $periode),
                fn () => app(SimpanJenisDokumen::class)->handle($akun, ['nama' => 'Lain']),
            ] as $aksi) {
                try {
                    $aksi();
                    $this->fail("{$peran->nama()} seharusnya ditolak.");
                } catch (AuthorizationException) {
                    $this->addToAssertionCount(1);
                }
            }
        }

        $this->assertSame(StatusPeriodePpdb::Draf, $periode->fresh()?->status);
    }
}
