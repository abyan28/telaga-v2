<?php

namespace Tests\Feature\Ppdb;

use App\Actions\Keuangan\BatalkanPembayaran;
use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Keuangan\CatatPembayaranSebelumMulai;
use App\Actions\Ppdb\BatalkanPendaftaran;
use App\Actions\Ppdb\BuatPendaftaranSekolah;
use App\Actions\Ppdb\KirimPendaftaran;
use App\Actions\Ppdb\PeriksaDokumen;
use App\Actions\Ppdb\SimpanFormulirPendaftaran;
use App\Actions\Ppdb\UbahTingkatTujuan;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\CaraPembayaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisToken;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Keuangan\Pembayaran\Pages\ManagePembayaran;
use App\Filament\Resources\Ppdb\Pendaftaran\Pages\ManagePendaftaran;
use App\Filament\Resources\Ppdb\Pendaftaran\Pages\PeriksaPendaftaran;
use App\Filament\Resources\Ppdb\Pendaftaran\PendaftaranResource;
use App\Livewire\Ppdb\FormulirPendaftaran;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Notifications\Keuangan\PembayaranSah;
use App\Notifications\Keuangan\TagihanBaru;
use App\Notifications\Ppdb\PendaftaranDibuatSekolah;
use App\Notifications\Sistem\TautanAktivasi;
use App\Support\Keuangan\BukuKas;
use App\Support\Ppdb\BiayaPenerimaan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Pendaftaran yang dibuat sekolah (PPDB atas nama wali, pindahan, peralihan) dan pembayaran sebelum tanggal mulai
 * (spec 4.4). Tahun 2026/2027 Aktif, PPDB 2027/2028 Dibuka, dan tanggal mulai keuangan 1 September 2026.
 */
class PindahanPeralihanTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private TahunAjaran $tahunAktif;

    private PeriodePpdb $periode;

    private Akun $operator;

    private Akun $bendahara;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-05 09:00:00');
        Storage::fake('local');
        Notification::fake();

        $this->tahunAktif = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->periode = $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);
        $this->buatWilayahUji();
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();

        $tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'tanggal_saldo_awal' => '2026-09-01']);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['akun_kas_tunai_bawaan_id' => $tunai->id]);
    }

    /**
     * Membuat pendaftaran lewat action, oleh Operator bawaan.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function buat(JenisPendaftaran $jenis, array $ubah = []): Pendaftaran
    {
        return app(BuatPendaftaranSekolah::class)->handle($this->operator, array_merge([
            'jenis' => $jenis->value,
            'nama_wali' => 'Siti Aminah',
            'email' => 'siti.'.uniqid().'@contoh.id',
            'no_hp' => '081234567890',
            'nama_lengkap' => 'Budi Santoso',
            'periode_ppdb_id' => $jenis === JenisPendaftaran::Peralihan ? $this->periode->id : null,
        ], $ubah));
    }

    /**
     * Periode Ditutup untuk tahun ajaran Aktif, tempat kuota pindahan.
     */
    private function periodePindahan(int $kuota = 60): PeriodePpdb
    {
        return $this->buatPeriode($this->tahunAktif, StatusPeriodePpdb::Ditutup, $kuota);
    }

    /**
     * Isian pindahan yang sah: Kelompok A, lahir 10 Maret 2022, jatuh tempo akhir Oktober.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isianPindahan(array $ubah = []): array
    {
        return array_merge([
            'tanggal_lahir' => '2022-03-10',
            'tingkat_id' => $this->tingkat('A')->id,
            'jatuh_tempo_penerimaan' => '2026-10-31',
        ], $ubah);
    }

    /**
     * Tingkat berdasarkan kodenya.
     */
    private function tingkat(string $kode): Tingkat
    {
        return Tingkat::query()->where('kode', $kode)->firstOrFail();
    }

    /**
     * Operator melengkapi formulir, mengunggah dokumen, lalu mengirimnya.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function lengkapiDanKirim(Pendaftaran $pendaftaran, array $ubah = []): Pendaftaran
    {
        $pendaftaran = app(SimpanFormulirPendaftaran::class)->handle($this->operator, $this->isianFormulirLengkap($ubah), $pendaftaran);
        $this->unggahSemuaDokumen($pendaftaran->refresh(), $this->operator);

        return app(KirimPendaftaran::class)->handle($this->operator, $pendaftaran->refresh())->refresh();
    }

    /**
     * Semua dokumen diperiksa Diterima oleh Operator.
     */
    private function terimaDokumen(Pendaftaran $pendaftaran): Pendaftaran
    {
        foreach ($pendaftaran->dokumen()->get() as $dokumen) {
            app(PeriksaDokumen::class)->handle($this->operator, $dokumen, StatusDokumen::Diterima->value);
        }

        return $pendaftaran->refresh();
    }

    /**
     * Tagihan berlaku pendaftaran menurut jenis.
     */
    private function tagihan(Pendaftaran $pendaftaran, KodeJenisTagihan $kode): Tagihan
    {
        return Tagihan::query()
            ->where('pendaftaran_id', $pendaftaran->id)
            ->where('status', '<>', StatusTagihan::Dibatalkan)
            ->whereHas('jenis', fn ($q) => $q->where('kode', $kode))
            ->firstOrFail();
    }

    /**
     * Pembayaran sebelum tanggal mulai oleh Bendahara.
     *
     * @param  list<Tagihan>  $tagihan
     */
    private function bayarSebelumMulai(array $tagihan, int $jumlah, string $tanggal = '2026-08-20', ?Akun $pelaku = null): Pembayaran
    {
        return app(CatatPembayaranSebelumMulai::class)->handle($pelaku ?? $this->bendahara, [
            'tagihan' => array_map(fn (Tagihan $t): int => $t->id, $tagihan),
            'jumlah' => $jumlah,
            'metode' => 'tunai',
            'tanggal_bayar' => $tanggal,
            'keterangan' => 'Kuitansi kertas no. 12',
        ]);
    }

    public function test_peralihan_membuat_akun_baru_menahan_kursi_dan_menagih_tanpa_kabar_tagihan(): void
    {
        $pendaftaran = $this->buat(JenisPendaftaran::Peralihan, ['email' => 'Siti.Baru@Contoh.id']);

        $akun = Akun::query()->where('email', 'siti.baru@contoh.id')->firstOrFail();
        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->status);
        $this->assertFalse($akun->peran()->exists(), 'Calon wali belum punya peran.');
        Notification::assertSentTo($akun, TautanAktivasi::class, fn (TautanAktivasi $n): bool => $n->jenis === JenisToken::Aktivasi);
        Notification::assertNotSentTo($akun, TagihanBaru::class);
        Notification::assertNotSentTo($akun, PendaftaranDibuatSekolah::class);

        $this->assertSame(StatusPendaftaran::Draf, $pendaftaran->status);
        $this->assertSame($akun->id, $pendaftaran->akun_id);
        $this->assertSame($this->operator->id, $pendaftaran->diisi_oleh_id);
        $this->assertTrue($pendaftaran->dibuatSekolah());
        $this->assertSame(1, $this->periode->kursiTerisi());
        $this->assertSame(100_000, $this->tagihan($pendaftaran, KodeJenisTagihan::BiayaPendaftaran)->nominal);
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::PpdbBuat->value)->where('subjek_id', $pendaftaran->id)->exists());
    }

    public function test_email_lama_dipakai_tanpa_akun_kedua_dan_dikabari_menurut_status(): void
    {
        $aktif = Akun::factory()->create(['email' => 'aktif@contoh.id', 'nama' => 'Nama Lama']);
        $belum = Akun::factory()->create(['email' => 'belum@contoh.id', 'status' => Akun::STATUS_BELUM_AKTIF]);
        $otomatis = Akun::factory()->create(['email' => 'otomatis@contoh.id', 'status' => Akun::STATUS_NONAKTIF, 'nonaktif_karena' => Akun::NONAKTIF_OTOMATIS]);
        Akun::factory()->create(['email' => 'manual@contoh.id', 'status' => Akun::STATUS_NONAKTIF, 'nonaktif_karena' => Akun::NONAKTIF_MANUAL]);
        $jumlahAkun = Akun::query()->count();

        $pendaftaran = $this->buat(JenisPendaftaran::Ppdb, ['email' => 'AKTIF@contoh.id', 'nama_wali' => 'Nama Baru']);
        $this->assertSame($aktif->id, $pendaftaran->akun_id);
        $this->assertSame('Nama Lama', $aktif->refresh()->nama, 'Nama akun lama tidak diubah.');
        Notification::assertSentTo($aktif, PendaftaranDibuatSekolah::class, fn (PendaftaranDibuatSekolah $n): bool => $n->idPendaftaran === $pendaftaran->id);
        Notification::assertNotSentTo($aktif, TautanAktivasi::class);

        $this->buat(JenisPendaftaran::Ppdb, ['email' => 'belum@contoh.id']);
        Notification::assertSentTo($belum, TautanAktivasi::class, fn (TautanAktivasi $n): bool => $n->jenis === JenisToken::Aktivasi);

        $this->buat(JenisPendaftaran::Ppdb, ['email' => 'otomatis@contoh.id']);
        Notification::assertSentTo($otomatis, TautanAktivasi::class, fn (TautanAktivasi $n): bool => $n->jenis === JenisToken::AktivasiUlang);

        $this->assertDitolak(fn () => $this->buat(JenisPendaftaran::Ppdb, ['email' => 'manual@contoh.id']), 'dinonaktifkan oleh sekolah');
        $this->assertSame($jumlahAkun, Akun::query()->count(), 'Tidak ada akun kedua.');
    }

    public function test_peralihan_butuh_kursi_dan_periode_dibuka_atau_ditutup(): void
    {
        $this->periode->update(['kuota' => 1]);
        $this->buat(JenisPendaftaran::Peralihan);
        $this->assertDitolak(fn () => $this->buat(JenisPendaftaran::Peralihan), 'sudah penuh');

        $draf = $this->buatPeriode($this->buatTahun(2028));
        $this->assertDitolak(fn () => $this->buat(JenisPendaftaran::Peralihan, ['periode_ppdb_id' => $draf->id]), 'Dibuka atau Ditutup');

        $draf->update(['status' => StatusPeriodePpdb::Ditutup]);
        $this->assertSame(StatusPendaftaran::Draf, $this->buat(JenisPendaftaran::Peralihan, ['periode_ppdb_id' => $draf->id])->status);
    }

    public function test_peralihan_dikirim_operator_tanpa_tagihan_kedua(): void
    {
        $pendaftaran = $this->lengkapiDanKirim($this->buat(JenisPendaftaran::Peralihan));

        $this->assertSame(StatusPendaftaran::Dikirim, $pendaftaran->status);
        $this->assertNotNull($pendaftaran->nomor);
        $this->assertSame(1, $pendaftaran->tagihan()->count(), 'Biaya pendaftaran tidak ditagih dua kali.');
        $this->assertSame(1, $this->periode->kursiTerisi());
    }

    public function test_pindahan_untuk_tahun_ajaran_aktif_dengan_kuota_usia_dan_batas_kelompok_b(): void
    {
        $this->assertDitolak(fn () => $this->buat(JenisPendaftaran::Pindahan, $this->isianPindahan()), 'Buat periode berstatus Ditutup');

        $periode = $this->periodePindahan(kuota: 1);
        $this->assertDitolak(fn () => $this->buat(JenisPendaftaran::Pindahan, $this->isianPindahan(['jatuh_tempo_penerimaan' => null])), 'Jatuh Tempo Biaya Penerimaan wajib');
        $this->assertDitolak(fn () => $this->buat(JenisPendaftaran::Pindahan, $this->isianPindahan(['tanggal_lahir' => '2023-01-01'])), 'Anak yang dapat mendaftar lahir');
        $this->assertDitolak(
            fn () => $this->buat(JenisPendaftaran::Pindahan, $this->isianPindahan(['tanggal_lahir' => '2021-03-10', 'tingkat_id' => $this->tingkat('B')->id])),
            'hanya dapat dibuat sampai 07/09/2026',
        );

        $pendaftaran = $this->buat(JenisPendaftaran::Pindahan, $this->isianPindahan());
        $this->assertSame($periode->id, $pendaftaran->periode_ppdb_id);
        $this->assertSame('2026-10-31', $pendaftaran->jatuh_tempo_penerimaan?->toDateString());
        $this->assertSame(0, $periode->kursiTerisi(), 'Draf pindahan belum menahan kursi.');

        // Kursi diambil pendaftaran lain: pindahan baru ditolak.
        $this->buatPendaftaran($periode, StatusPendaftaran::Dikirim);
        $this->assertDitolak(fn () => $this->buat(JenisPendaftaran::Pindahan, $this->isianPindahan()), 'sudah penuh');
    }

    public function test_pindahan_kelompok_b_sebelum_batas_dan_tingkat_tidak_diusulkan_ulang(): void
    {
        Carbon::setTestNow('2026-09-07 15:00:00');
        $this->periodePindahan();

        $pendaftaran = $this->buat(JenisPendaftaran::Pindahan, $this->isianPindahan(['tanggal_lahir' => '2021-03-10', 'tingkat_id' => $this->tingkat('B')->id]));
        $this->assertSame($this->tingkat('B')->id, $pendaftaran->tingkat_id);

        // Tanggal lahir di formulir mengusulkan Kelompok A, tetapi tingkat pindahan tetap pilihan Operator.
        $pendaftaran = $this->lengkapiDanKirim($pendaftaran, ['tanggal_lahir' => '2022-03-10']);
        $this->assertSame(StatusPendaftaran::Dikirim, $pendaftaran->status);
        $this->assertSame($this->tingkat('B')->id, $pendaftaran->tingkat_id);

        app(UbahTingkatTujuan::class)->handle($this->operator, $pendaftaran, $this->tingkat('A')->id);
        Carbon::setTestNow('2026-09-08 08:00:00');
        $this->assertDitolak(fn () => app(UbahTingkatTujuan::class)->handle($this->operator, $pendaftaran->refresh(), $this->tingkat('B')->id), 'hanya dapat dibuat sampai');
    }

    public function test_pindahan_diterima_dengan_jatuh_tempo_biaya_penerimaan_sendiri(): void
    {
        $this->periodePindahan();
        $pendaftaran = $this->lengkapiDanKirim($this->buat(JenisPendaftaran::Pindahan, $this->isianPindahan()));
        $this->assertSame(StatusPendaftaran::Dikirim, $pendaftaran->status);

        app(CatatPembayaran::class)->handle($this->bendahara, [
            'tagihan' => [$this->tagihan($pendaftaran, KodeJenisTagihan::BiayaPendaftaran)->id],
            'jumlah' => 100_000,
            'metode' => 'tunai',
            'tanggal_bayar' => today()->toDateString(),
        ]);
        $pendaftaran = $this->terimaDokumen($pendaftaran);

        $this->assertSame(StatusPendaftaran::Diterima, $pendaftaran->status);
        $this->assertSame('2026-10-31', $this->tagihan($pendaftaran, KodeJenisTagihan::UangPangkal)->jatuh_tempo->toDateString());
        $this->assertSame('2026-10-31', $this->tagihan($pendaftaran, KodeJenisTagihan::Spp)->jatuh_tempo->toDateString());
        $this->assertNull(BiayaPenerimaan::untuk($pendaftaran)->minimal(), 'Pindahan wajib lunas.');
    }

    public function test_ppdb_atas_nama_wali_tampil_di_panel_dan_dapat_dibatalkan(): void
    {
        $sekolah = $this->buat(JenisPendaftaran::Ppdb, ['tanggal_lahir' => '2023-03-10']);
        $wali = Akun::factory()->create();
        $milikWali = $this->buatPendaftaran($this->periode, StatusPendaftaran::Draf, akun: $wali);

        $this->assertSame($this->periode->id, $sekolah->periode_ppdb_id);
        $this->assertSame($this->tingkat('A')->id, $sekolah->tingkat_id);
        $this->assertSame(0, $sekolah->tagihan()->count(), 'PPDB atas nama wali ditagih saat dikirim.');

        $tampil = PendaftaranResource::getEloquentQuery()->pluck('id')->all();
        $this->assertContains($sekolah->id, $tampil);
        $this->assertNotContains($milikWali->id, $tampil, 'Draf milik wali tidak tampil di panel.');

        app(BatalkanPendaftaran::class)->handle($this->operator, $sekolah, 'Orang tua batal mendaftar.');
        $this->assertSame(StatusPendaftaran::Dibatalkan, $sekolah->refresh()->status);
        $this->assertDitolak(fn () => app(BatalkanPendaftaran::class)->handle($this->operator, $milikWali, 'Uji.'), 'tidak dapat');
    }

    public function test_ppdb_atas_nama_wali_butuh_periode_dibuka(): void
    {
        $this->periode->update(['status' => StatusPeriodePpdb::Ditutup]);

        $this->assertDitolak(fn () => $this->buat(JenisPendaftaran::Ppdb), 'Tidak ada periode PPDB yang Dibuka');
    }

    public function test_hanya_pemegang_izin_daftarkan_yang_boleh_membuat(): void
    {
        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Wali] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            try {
                app(BuatPendaftaranSekolah::class)->handle($akun, ['jenis' => 'ppdb']);
                $this->fail("{$peran->value} seharusnya ditolak.");
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, Pendaftaran::query()->count());
    }

    public function test_pembayaran_sebelum_mulai_sah_tanpa_kuitansi_kas_dan_kabar(): void
    {
        $pendaftaran = $this->buat(JenisPendaftaran::Peralihan);
        $biaya = $this->tagihan($pendaftaran, KodeJenisTagihan::BiayaPendaftaran);

        $pembayaran = $this->bayarSebelumMulai([$biaya], 100_000);

        $this->assertSame(StatusPembayaran::Sah, $pembayaran->status);
        $this->assertSame(CaraPembayaran::SaldoAwal, $pembayaran->cara);
        $this->assertNull($pembayaran->nomor_kuitansi);
        $this->assertNull($pembayaran->akun_kas_id);
        $this->assertSame('2026-08-20', $pembayaran->tanggal_bayar->toDateString());
        $this->assertSame(StatusTagihan::Lunas, $biaya->refresh()->status);
        $this->assertSame(0, TransaksiKas::query()->count(), 'Tidak dicatat di kas.');
        Notification::assertNotSentTo($pendaftaran->akun()->firstOrFail(), PembayaranSah::class);
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::PembayaranSebelumMulai->value)->where('subjek_id', $pembayaran->id)->exists());
    }

    public function test_pembayaran_sebelum_mulai_ditolak_di_luar_aturannya(): void
    {
        $peralihan = $this->buat(JenisPendaftaran::Peralihan);
        $biaya = $this->tagihan($peralihan, KodeJenisTagihan::BiayaPendaftaran);

        $this->assertDitolak(fn () => $this->bayarSebelumMulai([$biaya], 100_000, '2026-09-01'), 'harus sebelum tanggal mulai pembukuan, 01/09/2026');
        $this->assertDitolak(fn () => $this->bayarSebelumMulai([$biaya], 100_000, '2026-10-06'), 'tidak boleh setelah hari ini');

        $ppdb = $this->lengkapiDanKirim($this->buat(JenisPendaftaran::Ppdb));
        $this->assertDitolak(fn () => $this->bayarSebelumMulai([$this->tagihan($ppdb, KodeJenisTagihan::BiayaPendaftaran)], 100_000), 'bukan tagihan pendaftaran formulir kertas');

        try {
            $this->bayarSebelumMulai([$biaya], 100_000, pelaku: $this->operator);
            $this->fail('Operator seharusnya ditolak.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        AkunKas::query()->delete();
        $this->assertDitolak(fn () => $this->bayarSebelumMulai([$biaya], 100_000), 'Tanggal mulai pembukuan belum ada');
        $this->assertSame(0, Pembayaran::query()->count());
    }

    public function test_pembayaran_sebelum_mulai_ikut_terbayar_biaya_penerimaan_dan_dibatalkan_tanpa_kas(): void
    {
        $pendaftaran = $this->buat(JenisPendaftaran::Peralihan);
        $this->bayarSebelumMulai([$this->tagihan($pendaftaran, KodeJenisTagihan::BiayaPendaftaran)], 100_000, '2026-02-10');
        $pendaftaran = $this->terimaDokumen($this->lengkapiDanKirim($pendaftaran));
        $this->assertSame(StatusPendaftaran::Diterima, $pendaftaran->status);

        $uangPangkal = $this->tagihan($pendaftaran, KodeJenisTagihan::UangPangkal);
        $this->assertSame(1_300_000, $uangPangkal->nominal, 'Biaya penerimaan peralihan bernominal penuh.');
        $cicilan = $this->bayarSebelumMulai([$uangPangkal], 500_000, '2026-03-15');
        $this->assertSame(600_000, BiayaPenerimaan::untuk($pendaftaran->refresh())->terbayar());

        app(BatalkanPembayaran::class)->handle($this->bendahara, $cicilan, 'Salah catat.');
        $this->assertSame(100_000, BiayaPenerimaan::untuk($pendaftaran->refresh())->terbayar());
        $this->assertSame(StatusTagihan::BelumDibayar, $uangPangkal->refresh()->status);
        $this->assertSame(0, TransaksiKas::query()->count(), 'Pembatalan tidak membuat koreksi kas.');
    }

    public function test_halaman_buat_pendaftaran_dan_tab_belum_dikirim(): void
    {
        $this->actingAs($this->operator);
        $milikWali = $this->buatPendaftaran($this->periode, StatusPendaftaran::Draf, ubah: ['nama_lengkap' => 'Draf Wali']);

        Livewire::test(ManagePendaftaran::class)
            ->assertActionVisible('buatPendaftaran')
            ->callAction('buatPendaftaran', [
                'jenis' => 'peralihan',
                'nama_wali' => 'Siti Aminah',
                'email' => 'siti@contoh.id',
                'no_hp' => '081234567890',
                'nama_lengkap' => 'Ani Peralihan',
                'periode_ppdb_id' => $this->periode->id,
            ])
            ->assertHasNoActionErrors()
            ->assertRedirect(route('ppdb.formulir.ubah', Pendaftaran::query()->where('nama_lengkap', 'Ani Peralihan')->sole()));

        $peralihan = Pendaftaran::query()->where('nama_lengkap', 'Ani Peralihan')->sole();

        Livewire::test(ManagePendaftaran::class)
            ->set('activeTab', 'belum_dikirim')
            ->assertCanSeeTableRecords([$peralihan])
            ->assertCanNotSeeTableRecords([$milikWali]);

        Livewire::test(PeriksaPendaftaran::class, ['record' => $peralihan->id])
            ->assertActionVisible('isiFormulir')
            ->assertActionVisible('batalkan')
            ->assertSee('Dibuat Oleh');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());
        Livewire::test(ManagePendaftaran::class)->assertActionHidden('buatPendaftaran');
        Livewire::test(PeriksaPendaftaran::class, ['record' => $peralihan->id])->assertActionHidden('isiFormulir');
    }

    public function test_formulir_diisi_operator_atas_nama_wali_kembali_ke_periksa(): void
    {
        $pendaftaran = $this->buat(JenisPendaftaran::Peralihan, ['email' => 'siti@contoh.id']);
        app(SimpanFormulirPendaftaran::class)->handle($this->operator, $this->isianFormulirLengkap(), $pendaftaran);
        $this->unggahSemuaDokumen($pendaftaran->refresh(), $this->operator);
        $this->actingAs($this->operator);

        Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $pendaftaran->refresh()])
            ->assertSee('Anda mengisi formulir ini atas nama Siti Aminah (siti@contoh.id)')
            ->call('kirim')
            ->assertHasNoErrors()
            ->assertRedirect(route('filament.staf.ppdb.resources.pendaftaran.periksa', ['record' => $pendaftaran->id]));

        $this->assertSame(StatusPendaftaran::Dikirim, $pendaftaran->refresh()->status);
    }

    public function test_halaman_pembayaran_mencatat_sebelum_tanggal_mulai(): void
    {
        $pendaftaran = $this->buat(JenisPendaftaran::Peralihan);
        $biaya = $this->tagihan($pendaftaran, KodeJenisTagihan::BiayaPendaftaran);
        $this->actingAs($this->bendahara);

        Livewire::test(ManagePembayaran::class)
            ->assertActionVisible('catatSebelumMulai')
            ->callAction('catatSebelumMulai', [
                'pendaftaran_id' => $pendaftaran->id,
                'tagihan' => [$biaya->id],
                'jumlah' => 100_000,
                'metode' => 'tunai',
                'tanggal_bayar' => '2026-08-20',
            ])
            ->assertHasNoActionErrors()
            ->assertNotified('Pembayaran lama dicatat.');

        $pembayaran = Pembayaran::query()->sole();
        $this->assertSame(CaraPembayaran::SaldoAwal, $pembayaran->cara);
        $this->assertNull($pembayaran->nomor_kuitansi);

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());
        Livewire::test(ManagePembayaran::class)->assertActionHidden('catatSebelumMulai');
    }

    public function test_dialog_catat_sebelum_mulai_menyebut_batas_tanggal_bayar(): void
    {
        $this->buat(JenisPendaftaran::Peralihan);
        $this->actingAs($this->bendahara);
        $mulai = app(BukuKas::class)->tanggalMulai();
        $this->assertNotNull($mulai);

        $uji = Livewire::test(ManagePembayaran::class)->mountAction('catatSebelumMulai');
        $skema = (new \ReflectionMethod($uji->instance(), 'getMountedActionSchema'))->invoke($uji->instance());

        $this->assertStringContainsString('paling lambat '.$mulai->subDay()->format('d/m/Y'), (string) $skema->toHtml());
    }

    /**
     * Memastikan `$kerja` ditolak validasi dengan pesan yang memuat `$potongan`.
     */
    private function assertDitolak(\Closure $kerja, string $potongan): void
    {
        try {
            $kerja();
            $this->fail("Seharusnya ditolak: {$potongan}");
        } catch (ValidationException $e) {
            $this->assertStringContainsString($potongan, implode(' ', $e->validator->errors()->all()));
        }
    }

    public function test_nomor_hp_orang_tua_wajib_dan_akun_lama_hanya_dilengkapi(): void
    {
        Notification::fake();
        $this->assertDitolak(fn () => $this->buat(JenisPendaftaran::Peralihan, ['no_hp' => '']), 'Nomor HP wajib diisi');

        $tanpa = Akun::factory()->create(['email' => 'tanpa@contoh.id', 'no_hp' => null]);
        $sudah = Akun::factory()->create(['email' => 'sudah@contoh.id', 'no_hp' => '085600000001']);
        $this->buat(JenisPendaftaran::Peralihan, ['email' => 'tanpa@contoh.id']);
        $this->buat(JenisPendaftaran::Peralihan, ['email' => 'sudah@contoh.id']);

        $this->assertSame('081234567890', $tanpa->fresh()->no_hp);
        $this->assertSame('085600000001', $sudah->fresh()->no_hp);
    }
}
