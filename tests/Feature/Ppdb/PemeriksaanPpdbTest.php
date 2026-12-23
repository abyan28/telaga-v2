<?php

namespace Tests\Feature\Ppdb;

use App\Actions\Keuangan\BatalkanPembayaran;
use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Keuangan\SahkanPembayaran;
use App\Actions\Keuangan\TolakPembayaran;
use App\Actions\Keuangan\UnggahBuktiPembayaran;
use App\Actions\Ppdb\BatalkanPendaftaran;
use App\Actions\Ppdb\BuatTagihanPenerimaan;
use App\Actions\Ppdb\BukaKembaliKeputusan;
use App\Actions\Ppdb\KirimPendaftaran;
use App\Actions\Ppdb\MintaPerbaikan;
use App\Actions\Ppdb\PeriksaDokumen;
use App\Actions\Ppdb\PilihDariDaftarTunggu;
use App\Actions\Ppdb\SimpanFormulirPendaftaran;
use App\Actions\Ppdb\TerimaPendaftaran;
use App\Actions\Ppdb\TolakPendaftaran;
use App\Actions\Ppdb\TutupPeriodePpdb;
use App\Actions\Ppdb\UbahTingkatTujuan;
use App\Actions\Ppdb\UnggahDokumenPendaftaran;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Ppdb\DokumenPendaftaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Notifications\Keuangan\PembayaranSah;
use App\Notifications\Keuangan\TagihanBaru;
use App\Notifications\Ppdb\DataTambahanDiminta;
use App\Notifications\Ppdb\NikSudahDipakai;
use App\Notifications\Ppdb\PendaftaranDikirim;
use App\Notifications\Ppdb\StatusPendaftaranBerubah;
use App\Policies\Keuangan\PembayaranPolicy;
use App\Support\Berkas\BuktiTransferBerkas;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\Support\DataTagihanUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Pemeriksaan PPDB (spec 4.3): biaya pendaftaran tanpa murid dan pembayarannya, pemeriksaan dokumen, penerimaan
 * otomatis, aturan NIK, perbaikan, tolak, batal, daftar tunggu, buka kembali, ubah tingkat, kabar, dan izin.
 */
class PemeriksaanPpdbTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use DataTagihanUji;
    use GambarUji;
    use RefreshDatabase;

    private TahunAjaran $tahun;

    private PeriodePpdb $periode;

    private Akun $operator;

    private Akun $bendahara;

    private AkunKas $bank;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-05 09:00:00');
        Storage::fake('local');
        Notification::fake();

        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->tahun = $this->buatTahun(2027);
        $this->periode = $this->buatPeriode($this->tahun, StatusPeriodePpdb::Dibuka);
        $this->buatWilayahUji();
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();

        $tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'tanggal_saldo_awal' => '2026-01-01']);
        $this->bank = AkunKas::factory()->bank()->create(['nama' => 'BSI Sekolah', 'tanggal_saldo_awal' => '2026-01-01']);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['akun_kas_tunai_bawaan_id' => $tunai->id]);
    }

    /**
     * Formulir lengkap yang dikirim oleh calon wali baru.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function kirim(array $ubah = [], ?Akun $wali = null): Pendaftaran
    {
        $wali ??= Akun::factory()->create();
        $pendaftaran = app(SimpanFormulirPendaftaran::class)->handle($wali, $this->isianFormulirLengkap($ubah));
        $this->unggahSemuaDokumen($pendaftaran);

        return app(KirimPendaftaran::class)->handle($wali, $pendaftaran->refresh())->refresh();
    }

    /**
     * Tagihan biaya pendaftaran yang berlaku.
     */
    private function biaya(Pendaftaran $pendaftaran): Tagihan
    {
        $tagihan = $pendaftaran->tagihanBiayaPendaftaran();
        $this->assertNotNull($tagihan);

        return $tagihan;
    }

    /**
     * Mencatat pembayaran tunai Sah oleh Bendahara.
     *
     * @param  list<Tagihan>  $tagihan
     */
    private function bayar(array $tagihan, int $jumlah): Pembayaran
    {
        return app(CatatPembayaran::class)->handle($this->bendahara, [
            'tagihan' => array_map(fn (Tagihan $t): int => $t->id, $tagihan),
            'jumlah' => $jumlah,
            'metode' => 'tunai',
            'tanggal_bayar' => '2026-10-05',
        ]);
    }

    /**
     * Pendaftaran Dikirim yang biaya pendaftarannya sudah Lunas, siap diperiksa.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function siapPeriksa(array $ubah = []): Pendaftaran
    {
        $pendaftaran = $this->kirim($ubah);
        $this->bayar([$this->biaya($pendaftaran)], 100_000);

        return $pendaftaran->refresh();
    }

    /**
     * Menandai semua dokumen Diterima oleh Operator. Hasilnya pendaftaran terbaru.
     */
    private function terimaSemuaDokumen(Pendaftaran $pendaftaran): Pendaftaran
    {
        foreach ($pendaftaran->dokumen()->get() as $dokumen) {
            app(PeriksaDokumen::class)->handle($this->operator, $dokumen, StatusDokumen::Diterima->value);
        }

        return $pendaftaran->refresh();
    }

    /**
     * Memastikan aksi ditolak dengan pesan pada kunci tertentu.
     */
    private function assertDitolak(Closure $aksi, string $kunci): void
    {
        try {
            $aksi();
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kunci, $e->errors());
        }
    }

    public function test_kiriman_pertama_menagih_biaya_pendaftaran_dan_mengabari(): void
    {
        $adminSaja = Akun::query()->whereHas('peran', fn ($q) => $q->where('kode', PeranBawaan::Admin->value))->firstOrFail();
        $pendaftaran = $this->kirim();
        $tagihan = $this->biaya($pendaftaran);

        $this->assertNull($tagihan->murid_id);
        $this->assertSame(100_000, $tagihan->nominal);
        $this->assertSame('Biaya Pendaftaran PPDB 2027/2028', $tagihan->nama);
        $this->assertSame('2026-10-12', $tagihan->jatuh_tempo->toDateString());
        $this->assertSame('Budi Santoso', $tagihan->namaAnak());

        Notification::assertSentTo($pendaftaran->akun, TagihanBaru::class);
        Notification::assertSentTo($this->operator, PendaftaranDikirim::class, fn (PendaftaranDikirim $n): bool => ! $n->kirimUlang);
        Notification::assertNotSentTo($adminSaja, PendaftaranDikirim::class);
    }

    public function test_daftar_tunggu_dan_peralihan_tidak_ditagih(): void
    {
        $this->periode->update(['kuota' => 1]);
        $this->kirim();
        $tunggu = $this->kirim(['nik' => '3215010101220002']);

        $this->assertSame(StatusPendaftaran::DaftarTunggu, $tunggu->status);
        $this->assertNull($tunggu->tagihanBiayaPendaftaran());
        Notification::assertSentTo($tunggu->akun, StatusPendaftaranBerubah::class, fn ($n): bool => $n->kejadian === StatusPendaftaranBerubah::DAFTAR_TUNGGU);

        $this->periode->update(['kuota' => 10]);
        $wali = Akun::factory()->create();
        $peralihan = app(SimpanFormulirPendaftaran::class)->handle($wali, $this->isianFormulirLengkap(['nik' => '3215010101220003']));
        $peralihan->update(['jenis' => JenisPendaftaran::Peralihan]);
        $this->unggahSemuaDokumen($peralihan);
        app(KirimPendaftaran::class)->handle($wali, $peralihan->refresh());

        $this->assertNull($peralihan->refresh()->tagihanBiayaPendaftaran());
    }

    public function test_kirim_ulang_setelah_perbaikan_tidak_menagih_lagi_dan_dokumen_diterima_tetap(): void
    {
        $pendaftaran = $this->siapPeriksa();
        $foto = $pendaftaran->dokumen()->firstOrFail();
        app(PeriksaDokumen::class)->handle($this->operator, $foto, StatusDokumen::Diterima->value);

        $this->assertDitolak(fn () => app(MintaPerbaikan::class)->handle($this->operator, $pendaftaran, ' '), 'catatan');
        app(MintaPerbaikan::class)->handle($this->operator, $pendaftaran, 'Nama ayah salah ketik.');

        $this->assertSame(StatusPendaftaran::PerluPerbaikan, $pendaftaran->refresh()->status);
        $this->assertSame('Nama ayah salah ketik.', $pendaftaran->riwayatTerakhir()?->catatan);
        Notification::assertSentTo($pendaftaran->akun, StatusPendaftaranBerubah::class, fn ($n): bool => $n->kejadian === StatusPendaftaranBerubah::PERLU_PERBAIKAN && $n->catatan === 'Nama ayah salah ketik.');

        app(KirimPendaftaran::class)->handle($pendaftaran->akun, $pendaftaran);

        $this->assertSame(StatusPendaftaran::Dikirim, $pendaftaran->refresh()->status);
        $this->assertSame(1, $pendaftaran->tagihan()->count());
        $this->assertSame(StatusDokumen::Diterima, $foto->refresh()->status);
        Notification::assertSentTo($this->operator, PendaftaranDikirim::class, fn (PendaftaranDikirim $n): bool => $n->kirimUlang);
    }

    public function test_biaya_pendaftaran_dibayar_tersendiri_dengan_kuitansi_dan_kabar(): void
    {
        $pendaftaran = $this->kirim();
        $lain = $this->kirim(['nik' => '3215010101220002']);
        $murid = Murid::factory()->create();
        $tagihanMurid = $this->buatTagihanUji($murid);

        $this->assertDitolak(fn () => $this->bayar([$this->biaya($pendaftaran), $tagihanMurid], 150_000), 'tagihan');
        $this->assertDitolak(fn () => $this->bayar([$this->biaya($pendaftaran), $this->biaya($lain)], 200_000), 'tagihan');

        $pembayaran = $this->bayar([$this->biaya($pendaftaran)], 100_000);

        $this->assertNotNull($pembayaran->nomor_kuitansi);
        $this->assertSame(StatusTagihan::Lunas, $this->biaya($pendaftaran)->status);
        $this->assertTrue($pendaftaran->biayaPendaftaranLunas());
        $this->assertSame('Budi Santoso', $pembayaran->namaMurid());
        $this->assertTrue(TransaksiKas::query()->where('pembayaran_id', $pembayaran->id)->exists());
        Notification::assertSentTo($pendaftaran->akun, PembayaranSah::class);

        $this->assertTrue(app(PembayaranPolicy::class)->kuitansi($pendaftaran->akun, $pembayaran));
        $this->assertFalse(app(PembayaranPolicy::class)->kuitansi($lain->akun, $pembayaran));
        $this->get(route('kuitansi', $pembayaran))->assertRedirect();
        $this->actingAs($pendaftaran->akun)->get(route('kuitansi', $pembayaran))->assertOk();
    }

    public function test_unggah_bukti_hanya_oleh_akun_pendaftar(): void
    {
        $pendaftaran = $this->kirim();
        $isian = ['tagihan' => [$this->biaya($pendaftaran)->id], 'jumlah' => 100_000, 'tanggal_bayar' => '2026-10-05', 'bank_asal' => 'BRI', 'akun_kas_id' => $this->bank->id];
        $berkas = fn () => UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg());

        try {
            app(UnggahBuktiPembayaran::class)->handle(Akun::factory()->create(), $isian, $berkas());
            $this->fail('Akun lain seharusnya ditolak.');
        } catch (AuthorizationException) {
            $this->assertSame(0, Pembayaran::query()->count());
        }

        $pembayaran = app(UnggahBuktiPembayaran::class)->handle($pendaftaran->akun, $isian, $berkas());
        $berkasBukti = app(BuktiTransferBerkas::class);
        $this->assertTrue($berkasBukti->bolehDibuka($pendaftaran->akun, (string) $pembayaran->id));
        $this->assertFalse($berkasBukti->bolehDibuka(Akun::factory()->create(), (string) $pembayaran->id));

        app(SahkanPembayaran::class)->handle($this->bendahara, $pembayaran, [$this->biaya($pendaftaran)->id => 100_000]);
        Notification::assertSentTo($pendaftaran->akun, PembayaranSah::class);
    }

    public function test_dokumen_diperiksa_setelah_biaya_lunas_dan_catatan_wajib_saat_ditolak(): void
    {
        $pendaftaran = $this->kirim();
        $dokumen = $pendaftaran->dokumen()->firstOrFail();

        $this->assertDitolak(fn () => app(PeriksaDokumen::class)->handle($this->operator, $dokumen, StatusDokumen::Diterima->value), 'status');

        $this->bayar([$this->biaya($pendaftaran)], 100_000);
        $this->assertDitolak(fn () => app(PeriksaDokumen::class)->handle($this->operator, $dokumen, StatusDokumen::Ditolak->value), 'catatan');

        app(PeriksaDokumen::class)->handle($this->operator, $dokumen, StatusDokumen::Ditolak->value, 'Buram');
        $this->assertSame(StatusDokumen::Ditolak, $dokumen->refresh()->status);
        $this->assertSame('Buram', $dokumen->catatan);
        $this->assertSame($this->operator->id, $dokumen->diperiksa_oleh_id);

        app(MintaPerbaikan::class)->handle($this->operator, $pendaftaran, 'Ganti foto.');
        $this->assertDitolak(fn () => app(PeriksaDokumen::class)->handle($this->operator, $dokumen, StatusDokumen::Diterima->value), 'status');
    }

    public function test_dokumen_terakhir_diterima_membuat_murid_calon_dengan_biaya_penerimaan(): void
    {
        $pendaftaran = $this->terimaSemuaDokumen($this->siapPeriksa());
        $murid = $pendaftaran->murid;

        $this->assertSame(StatusPendaftaran::Diterima, $pendaftaran->status);
        $this->assertNotNull($murid);
        $this->assertSame(StatusMurid::Calon, $murid->status);
        $this->assertSame('Budi Santoso', $murid->nama_lengkap);
        $this->assertSame('3215010101220001', $murid->nik);
        $this->assertSame('Santoso', $murid->ayah_nama);
        $this->assertSame($this->desaUji, $murid->kode_wilayah);
        $this->assertNull($murid->nis);

        $dokumenFoto = DokumenPendaftaran::query()->where('pendaftaran_id', $pendaftaran->id)->whereHas('jenisDokumen', fn ($q) => $q->where('kode', 'foto_anak'))->firstOrFail();
        $this->assertNotNull($murid->foto);
        $this->assertNotSame($dokumenFoto->berkas, $murid->foto);
        Storage::disk('local')->assertExists($murid->foto);

        $wali = $pendaftaran->akun->refresh();
        $this->assertTrue($wali->anak()->whereKey($murid->id)->exists());
        $this->assertTrue($wali->adalahWali());

        $tagihan = Tagihan::query()->where('pendaftaran_id', $pendaftaran->id)->with('jenis')->orderBy('id')->get();
        $this->assertSame([100_000, 1_300_000, 850_000, 840_000, 160_000], $tagihan->pluck('nominal')->all());
        $this->assertSame(['Biaya Pendaftaran PPDB 2027/2028', 'Uang Pangkal', 'Baju Seragam 4 Stel', 'Mutu Pendidikan', 'SPP Juli 2027'], $tagihan->pluck('nama')->all());
        $this->assertTrue($tagihan->every(fn (Tagihan $t): bool => $t->murid_id === $murid->id));
        $this->assertSame('2027-07-01', $tagihan->last()->bulan?->toDateString());
        $this->assertSame(['2027-01-31'], $tagihan->skip(1)->map(fn (Tagihan $t): string => $t->jatuh_tempo->toDateString())->unique()->values()->all());
        $this->assertSame(3_250_000, $pendaftaran->total_biaya_penerimaan);

        Notification::assertSentTo($wali, StatusPendaftaranBerubah::class, fn ($n): bool => $n->kejadian === StatusPendaftaranBerubah::DITERIMA && str_contains($n->pesan(), 'Rp3.150.000'));
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::PpdbTerima->value)->exists());

        // Dijalankan ulang tidak membuat murid, tautan, atau tagihan ganda.
        app(BuatTagihanPenerimaan::class)->handle($pendaftaran, $murid, $this->operator);
        $this->assertDitolak(fn () => app(TerimaPendaftaran::class)->handle($this->operator, $pendaftaran), 'pendaftaran');
        $this->assertSame(5, Tagihan::query()->where('pendaftaran_id', $pendaftaran->id)->count());
        $this->assertSame(1, Murid::query()->count());
        $this->assertSame(1, $wali->anak()->count());
    }

    public function test_nik_milik_murid_keluar_memakai_murid_itu_dan_nis_lamanya(): void
    {
        $lama = Murid::factory()->create(['nik' => '3215010101220001', 'nis' => '1234', 'status' => StatusMurid::Keluar, 'tanggal_keluar' => '2026-01-10', 'keterangan_keluar' => 'Pindah kota']);

        $pendaftaran = $this->terimaSemuaDokumen($this->siapPeriksa());
        $lama->refresh();

        $this->assertSame($lama->id, $pendaftaran->murid_id);
        $this->assertSame(StatusMurid::Calon, $lama->status);
        $this->assertSame('1234', $lama->nis);
        $this->assertNull($lama->tanggal_keluar);
        $this->assertNull($lama->keterangan_keluar);
        $this->assertSame('Budi Santoso', $lama->nama_lengkap);
        $this->assertSame(1, Murid::query()->count());
        Notification::assertSentToTimes($pendaftaran->akun, DataTambahanDiminta::class, 1);
    }

    public function test_nik_milik_murid_aktif_menahan_penerimaan_dan_mengabari_operator(): void
    {
        Murid::factory()->create(['nik' => '3215010101220001', 'nama_lengkap' => 'Murid Lama', 'status' => StatusMurid::Aktif]);

        $pendaftaran = $this->terimaSemuaDokumen($this->siapPeriksa());

        $this->assertSame(StatusPendaftaran::Dikirim, $pendaftaran->status);
        Notification::assertSentTo($this->operator, NikSudahDipakai::class);
        $this->assertDitolak(fn () => app(TerimaPendaftaran::class)->handle($this->operator, $pendaftaran), 'pendaftaran');
        $this->assertSame(1, Murid::query()->count());
    }

    public function test_tolak_membatalkan_biaya_belum_dibayar_dan_membuka_kursi(): void
    {
        $this->periode->update(['kuota' => 1]);
        $pendaftaran = $this->kirim();

        $this->assertDitolak(fn () => app(TolakPendaftaran::class)->handle($this->operator, $pendaftaran, ''), 'alasan');
        app(TolakPendaftaran::class)->handle($this->operator, $pendaftaran, 'Usia belum cukup.');

        $this->assertSame(StatusPendaftaran::Ditolak, $pendaftaran->refresh()->status);
        $this->assertSame(StatusTagihan::Dibatalkan, $pendaftaran->tagihan()->sole()->status);
        $this->assertSame(1, $this->periode->sisaKursi());
        Notification::assertSentTo($pendaftaran->akun, StatusPendaftaranBerubah::class, fn ($n): bool => $n->kejadian === StatusPendaftaranBerubah::DITOLAK && $n->catatan === 'Usia belum cukup.');
        $this->assertDitolak(fn () => app(TolakPendaftaran::class)->handle($this->operator, $pendaftaran, 'Lagi'), 'alasan');
    }

    public function test_batalkan_menyimpan_biaya_yang_sudah_dibayar(): void
    {
        $pendaftaran = $this->siapPeriksa();

        app(BatalkanPendaftaran::class)->handle($this->operator, $pendaftaran, 'Mengundurkan diri.');

        $this->assertSame(StatusPendaftaran::Dibatalkan, $pendaftaran->refresh()->status);
        $this->assertSame(StatusTagihan::Lunas, $pendaftaran->tagihan()->sole()->status);
        Notification::assertSentTo($pendaftaran->akun, StatusPendaftaranBerubah::class, fn ($n): bool => $n->kejadian === StatusPendaftaranBerubah::DIBATALKAN);
    }

    public function test_pilih_dari_daftar_tunggu_saat_ada_kursi(): void
    {
        $this->periode->update(['kuota' => 1]);
        $pertama = $this->kirim();
        $tunggu = $this->kirim(['nik' => '3215010101220002']);

        $this->assertDitolak(fn () => app(PilihDariDaftarTunggu::class)->handle($this->operator, $tunggu), 'pendaftaran');

        app(TolakPendaftaran::class)->handle($this->operator, $pertama, 'Data palsu.');
        app(PilihDariDaftarTunggu::class)->handle($this->operator, $tunggu);

        $this->assertSame(StatusPendaftaran::Dikirim, $tunggu->refresh()->status);
        $this->assertSame(100_000, $this->biaya($tunggu)->nominal);
        Notification::assertSentTo($tunggu->akun, StatusPendaftaranBerubah::class, fn ($n): bool => $n->kejadian === StatusPendaftaranBerubah::DIPILIH && str_contains($n->pesan(), 'Biaya Pendaftaran'));
        Notification::assertNotSentTo($tunggu->akun, TagihanBaru::class);
    }

    public function test_tutup_periode_mengabari_daftar_tunggu_yang_ditolak(): void
    {
        $this->periode->update(['kuota' => 1]);
        $this->kirim();
        $tunggu = $this->kirim(['nik' => '3215010101220002']);

        app(TutupPeriodePpdb::class)->handle($this->operator, $this->periode);

        $this->assertSame(StatusPendaftaran::Ditolak, $tunggu->refresh()->status);
        Notification::assertSentTo($tunggu->akun, StatusPendaftaranBerubah::class, fn ($n): bool => $n->kejadian === StatusPendaftaranBerubah::DITOLAK);
    }

    public function test_buka_kembali_penolakan_kembali_ke_status_sebelumnya_dan_butuh_kursi(): void
    {
        $this->periode->update(['kuota' => 1]);
        $pendaftaran = $this->kirim();
        app(TolakPendaftaran::class)->handle($this->operator, $pendaftaran, 'Salah.');
        $lain = $this->kirim(['nik' => '3215010101220002']);

        $this->assertDitolak(fn () => app(BukaKembaliKeputusan::class)->handle($this->operator, $pendaftaran, 'Keliru'), 'alasan');

        app(TolakPendaftaran::class)->handle($this->operator, $lain, 'Salah.');
        $this->assertDitolak(fn () => app(BukaKembaliKeputusan::class)->handle($this->operator, $pendaftaran, ''), 'alasan');
        app(BukaKembaliKeputusan::class)->handle($this->operator, $pendaftaran, 'Keliru menolak.');

        $this->assertSame(StatusPendaftaran::Dikirim, $pendaftaran->refresh()->status);
        $this->assertSame(StatusTagihan::BelumDibayar, $this->biaya($pendaftaran)->status);
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::PpdbBukaKembali->value)->exists());
    }

    public function test_buka_kembali_penerimaan_membatalkan_tagihan_dan_diterima_lagi_memakai_murid_sama(): void
    {
        $pendaftaran = $this->terimaSemuaDokumen($this->siapPeriksa());
        $murid = $pendaftaran->murid;
        $pangkal = Tagihan::query()->where('pendaftaran_id', $pendaftaran->id)->whereHas('jenis', fn ($q) => $q->where('kode', KodeJenisTagihan::UangPangkal))->firstOrFail();

        $bayar = $this->bayar([$pangkal], 100_000);
        $this->assertDitolak(fn () => app(BukaKembaliKeputusan::class)->handle($this->operator, $pendaftaran, 'Salah terima.'), 'alasan');
        app(BatalkanPembayaran::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), $bayar, 'Salah catat');

        app(BukaKembaliKeputusan::class)->handle($this->operator, $pendaftaran, 'Salah terima.');

        $this->assertSame(StatusPendaftaran::Dikirim, $pendaftaran->refresh()->status);
        $this->assertNull($pendaftaran->total_biaya_penerimaan);
        $this->assertSame(StatusMurid::Keluar, $murid->refresh()->status);
        $this->assertSame(BukaKembaliKeputusan::KETERANGAN_MURID, $murid->keterangan_keluar);
        $this->assertSame(4, Tagihan::query()->where('pendaftaran_id', $pendaftaran->id)->where('status', StatusTagihan::Dibatalkan)->count());
        $this->assertSame(StatusTagihan::Lunas, $this->biaya($pendaftaran)->status);

        app(TerimaPendaftaran::class)->handle($this->operator, $pendaftaran);

        $this->assertSame(StatusPendaftaran::Diterima, $pendaftaran->refresh()->status);
        $this->assertSame($murid->id, $pendaftaran->murid_id);
        $this->assertSame(StatusMurid::Calon, $murid->refresh()->status);
        $berlaku = Tagihan::query()->where('pendaftaran_id', $pendaftaran->id)->where('status', '<>', StatusTagihan::Dibatalkan)->get();
        $this->assertCount(5, $berlaku);
        $this->assertContains('SPP Juli 2027', $berlaku->pluck('nama')->all());
        $this->assertSame(1, Murid::query()->count());
    }

    public function test_kebutuhan_khusus_dan_disabilitas_dari_formulir_tersalin_ke_murid_saat_diterima(): void
    {
        $pendaftaran = $this->terimaSemuaDokumen($this->siapPeriksa(['kebutuhan_khusus' => 'berbakat', 'disabilitas' => 'tuna_rungu']));
        $murid = $pendaftaran->murid;

        $this->assertNotNull($murid);
        $this->assertSame('berbakat', $murid->kebutuhan_khusus->value);
        $this->assertSame('tuna_rungu', $murid->disabilitas->value);
        $this->assertNull($murid->lintang, 'Data tambahan tidak ada di formulir PPDB.');
        $this->assertNull($murid->data_tambahan_lengkap_pada);
    }

    public function test_diterima_mengajak_wali_melengkapi_data_tambahan_sekali(): void
    {
        $pendaftaran = $this->siapPeriksa();
        Notification::assertNotSentTo($pendaftaran->akun, DataTambahanDiminta::class);

        $pendaftaran = $this->terimaSemuaDokumen($pendaftaran);

        Notification::assertSentToTimes($pendaftaran->akun, DataTambahanDiminta::class, 1);
        Notification::assertSentTo($pendaftaran->akun, DataTambahanDiminta::class, function (DataTambahanDiminta $n) use ($pendaftaran): bool {
            return $n->slugMurid === $pendaftaran->murid->slug
                && $n->punyaEmail()
                && $n->url() === route('portal.data-tambahan', ['murid' => $pendaftaran->murid->slug], absolute: false);
        });
    }

    public function test_ubah_tingkat_dicatat_dan_ditolak_setelah_ditolak(): void
    {
        $pendaftaran = $this->kirim();
        $b = Tingkat::query()->whereKeyNot($pendaftaran->tingkat_id)->firstOrFail();

        app(UbahTingkatTujuan::class)->handle($this->operator, $pendaftaran, $b->id);

        $this->assertSame($b->id, $pendaftaran->refresh()->tingkat_id);
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::PpdbUbahTingkat->value)->exists());

        app(TolakPendaftaran::class)->handle($this->operator, $pendaftaran, 'Salah.');
        $this->assertDitolak(fn () => app(UbahTingkatTujuan::class)->handle($this->operator, $pendaftaran, $b->id), 'tingkat_id');
    }

    public function test_hanya_pemegang_izin_periksa_yang_boleh_memutuskan(): void
    {
        $pendaftaran = $this->siapPeriksa();
        $dokumen = $pendaftaran->dokumen()->firstOrFail();

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            foreach ([
                fn () => app(PeriksaDokumen::class)->handle($akun, $dokumen, StatusDokumen::Diterima->value),
                fn () => app(MintaPerbaikan::class)->handle($akun, $pendaftaran, 'x'),
                fn () => app(TolakPendaftaran::class)->handle($akun, $pendaftaran, 'x'),
                fn () => app(BatalkanPendaftaran::class)->handle($akun, $pendaftaran, 'x'),
                fn () => app(TerimaPendaftaran::class)->handle($akun, $pendaftaran),
                fn () => app(UbahTingkatTujuan::class)->handle($akun, $pendaftaran, 1),
            ] as $aksi) {
                try {
                    $aksi();
                    $this->fail("{$peran->value} seharusnya ditolak.");
                } catch (AuthorizationException) {
                    $this->addToAssertionCount(1);
                }
            }
        }

        $this->expectException(AuthorizationException::class);
        app(PeriksaDokumen::class)->handle($pendaftaran->akun, $dokumen, StatusDokumen::Diterima->value);
    }

    /**
     * Kabar perubahan keputusan yang diterima wali.
     */
    private function assertKeputusanDikabari(Pendaftaran $pendaftaran, string ...$potongan): void
    {
        Notification::assertSentToTimes($pendaftaran->akun, StatusPendaftaranBerubah::class, $this->kabarKeputusan($pendaftaran)['semua']);
        $pesan = $this->kabarKeputusan($pendaftaran)['pesan'];
        $this->assertCount(1, $pesan, 'Wali seharusnya menerima satu kabar perubahan keputusan.');

        foreach ($potongan as $teks) {
            $this->assertStringContainsString($teks, $pesan[0]);
        }
    }

    /**
     * Jumlah semua kabar status dan isi kabar perubahan keputusan pada akun pendaftar.
     *
     * @return array{semua: int, pesan: list<string>}
     */
    private function kabarKeputusan(Pendaftaran $pendaftaran): array
    {
        $kabar = Notification::sent($pendaftaran->akun, StatusPendaftaranBerubah::class);

        return [
            'semua' => $kabar->count(),
            'pesan' => $kabar->filter(fn ($n): bool => $n->kejadian === StatusPendaftaranBerubah::KEPUTUSAN_DIUBAH && $n->punyaEmail())->map(fn ($n): string => $n->pesan())->values()->all(),
        ];
    }

    public function test_ubah_keputusan_penerimaan_mengabari_wali(): void
    {
        $pendaftaran = $this->terimaSemuaDokumen($this->siapPeriksa());

        app(BukaKembaliKeputusan::class)->handle($this->operator, $pendaftaran, 'Salah terima');

        $this->assertKeputusanDikabari($pendaftaran, 'Salah terima', 'Statusnya sekarang Dikirim.', 'Tagihan biaya penerimaan dibatalkan.');
    }

    public function test_ubah_keputusan_penolakan_mengabari_wali_sekali_beserta_tagihan_yang_dibuat_lagi(): void
    {
        $pendaftaran = $this->kirim();
        app(TolakPendaftaran::class)->handle($this->operator, $pendaftaran, 'Salah.');
        $tagihanBaru = Notification::sent($pendaftaran->akun, TagihanBaru::class)->count();

        app(BukaKembaliKeputusan::class)->handle($this->operator, $pendaftaran, 'Keliru menolak');

        $this->assertKeputusanDikabari($pendaftaran, 'Keliru menolak', 'setelah biaya pendaftaran lunas', 'Tagihan: Biaya Pendaftaran', 'Total Rp100.000');
        Notification::assertSentToTimes($pendaftaran->akun, TagihanBaru::class, $tagihanBaru);
    }

    public function test_ubah_keputusan_ditolak_selama_bukti_biaya_penerimaan_menunggu_verifikasi(): void
    {
        $pendaftaran = $this->terimaSemuaDokumen($this->siapPeriksa());
        $pangkal = Tagihan::query()->where('pendaftaran_id', $pendaftaran->id)->whereHas('jenis', fn ($q) => $q->where('kode', KodeJenisTagihan::UangPangkal))->firstOrFail();
        $bukti = app(UnggahBuktiPembayaran::class)->handle($pendaftaran->akun, [
            'tagihan' => [$pangkal->id], 'jumlah' => 100_000, 'tanggal_bayar' => '2026-10-05', 'bank_asal' => 'BRI', 'akun_kas_id' => $this->bank->id,
        ], UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg()));

        $this->assertDitolak(fn () => app(BukaKembaliKeputusan::class)->handle($this->operator, $pendaftaran, 'Salah terima.'), 'alasan');

        $this->assertSame(StatusPendaftaran::Diterima, $pendaftaran->refresh()->status);
        $this->assertSame(StatusMurid::Calon, $pendaftaran->murid?->status);
        $this->assertNotSame(StatusTagihan::Dibatalkan, $pangkal->refresh()->status);
        $this->assertSame([], $this->kabarKeputusan($pendaftaran)['pesan']);

        app(TolakPembayaran::class)->handle($this->bendahara, $bukti, 'Tidak ada di mutasi.');
        app(BukaKembaliKeputusan::class)->handle($this->operator, $pendaftaran, 'Salah terima.');
        $this->assertSame(StatusPendaftaran::Dikirim, $pendaftaran->refresh()->status);
    }

    public function test_dokumen_diterima_yang_diminta_ulang_dapat_diganti_wali(): void
    {
        $pendaftaran = $this->siapPeriksa();
        [$diterima, $menunggu] = $pendaftaran->dokumen()->with('jenisDokumen')->orderBy('id')->get()->all();
        app(PeriksaDokumen::class)->handle($this->operator, $diterima, StatusDokumen::Diterima->value);

        app(MintaPerbaikan::class)->handle($this->operator, $pendaftaran, 'Foto buram.', [(string) $diterima->id]);

        $this->assertSame(StatusDokumen::Ditolak, $diterima->refresh()->status);
        $this->assertSame($this->operator->id, $diterima->diperiksa_oleh_id);
        $this->assertSame(StatusDokumen::Menunggu, $menunggu->refresh()->status);
        Notification::assertSentTo($pendaftaran->akun, StatusPendaftaranBerubah::class, fn ($n): bool => str_contains($n->pesan(), 'Dokumen yang perlu diganti: '.$diterima->jenisDokumen->nama));

        // Belum dapat dikirim ulang sebelum dokumennya diganti.
        $this->assertDitolak(fn () => app(KirimPendaftaran::class)->handle($pendaftaran->akun, $pendaftaran->refresh()), 'dokumen');
        $this->gantiBerkas($pendaftaran, $diterima);
        app(KirimPendaftaran::class)->handle($pendaftaran->akun, $pendaftaran->refresh());

        $this->assertSame(StatusPendaftaran::Dikirim, $pendaftaran->refresh()->status);
        $this->assertSame(StatusDokumen::Menunggu, $diterima->refresh()->status);
    }

    public function test_minta_perbaikan_dapat_diulang_dan_centang_yang_dilepas_membatalkan_penolakan(): void
    {
        $pendaftaran = $this->siapPeriksa();
        [$satu, $dua] = $pendaftaran->dokumen()->orderBy('id')->get()->all();
        app(PeriksaDokumen::class)->handle($this->operator, $satu, StatusDokumen::Ditolak->value, 'Terpotong');
        app(MintaPerbaikan::class)->handle($this->operator, $pendaftaran, 'Ganti berkas.', [$satu->id]);
        $this->assertSame('Terpotong', $satu->refresh()->catatan);

        app(MintaPerbaikan::class)->handle($this->operator, $pendaftaran, 'Ganti berkas. Betulkan nama ibu.', [$dua->id]);

        $this->assertSame(StatusPendaftaran::PerluPerbaikan, $pendaftaran->refresh()->status);
        $this->assertSame('Ganti berkas. Betulkan nama ibu.', $pendaftaran->catatanPerbaikan());
        $this->assertSame(StatusDokumen::Menunggu, $satu->refresh()->status);
        $this->assertNull($satu->catatan);
        $this->assertNull($satu->diperiksa_oleh_id);
        $this->assertSame(StatusDokumen::Ditolak, $dua->refresh()->status);
        Notification::assertSentToTimes($pendaftaran->akun, StatusPendaftaranBerubah::class, 2);
    }

    public function test_dokumen_yang_diminta_ulang_diperiksa_batasnya(): void
    {
        $belumLunas = $this->kirim();
        $asing = $belumLunas->dokumen()->firstOrFail();
        $this->assertDitolak(fn () => app(MintaPerbaikan::class)->handle($this->operator, $belumLunas, 'Ganti.', [$asing->id]), 'dokumen');

        $pendaftaran = $this->siapPeriksa(['nik' => '3215010101220002']);
        $this->assertDitolak(fn () => app(MintaPerbaikan::class)->handle($this->operator, $pendaftaran, 'Ganti.', [$asing->id]), 'dokumen');
        $this->assertSame(StatusDokumen::Menunggu, $asing->refresh()->status);

        // Berkas yang diganti wali setelah jendela dibuka tidak boleh ikut tertolak.
        $dokumen = $pendaftaran->dokumen()->firstOrFail();
        $dilihat = [$dokumen->id => MintaPerbaikan::penandaBerkas($dokumen)];
        app(MintaPerbaikan::class)->handle($this->operator, $pendaftaran, 'Ganti.', [$dokumen->id], $dilihat);
        $this->gantiBerkas($pendaftaran, $dokumen);
        $this->assertDitolak(fn () => app(MintaPerbaikan::class)->handle($this->operator, $pendaftaran, 'Ganti lagi.', [$dokumen->id], $dilihat), 'dokumen');
        $this->assertSame(StatusDokumen::Menunggu, $dokumen->refresh()->status);
        $this->assertSame('Ganti.', $pendaftaran->refresh()->catatanPerbaikan());
    }

    public function test_catatan_perbaikan_tetap_tampil_setelah_penolakannya_diubah(): void
    {
        $pendaftaran = $this->siapPeriksa();
        app(MintaPerbaikan::class)->handle($this->operator, $pendaftaran, 'Betulkan nama ibu.');
        app(TolakPendaftaran::class)->handle($this->operator, $pendaftaran, 'Tidak diperbaiki.');
        $this->assertNull($pendaftaran->refresh()->catatanPerbaikan());

        app(BukaKembaliKeputusan::class)->handle($this->operator, $pendaftaran, 'Diberi waktu lagi.');

        $this->assertSame('Betulkan nama ibu.', $pendaftaran->refresh()->catatanPerbaikan());
        $this->assertKeputusanDikabari($pendaftaran, 'Diberi waktu lagi.', 'Perlu perbaikan', 'Catatan perbaikan: Betulkan nama ibu. Perbaiki lalu kirim ulang');
        $this->actingAs($pendaftaran->akun)->get(route('ppdb.formulir.ubah', $pendaftaran))->assertOk()->assertSee('Betulkan nama ibu.')->assertDontSee('Diberi waktu lagi.');
    }

    /**
     * Wali mengganti berkas satu dokumen.
     */
    private function gantiBerkas(Pendaftaran $pendaftaran, DokumenPendaftaran $dokumen): void
    {
        app(UnggahDokumenPendaftaran::class)->handle(
            $pendaftaran->akun,
            $pendaftaran->refresh(),
            $dokumen->jenisDokumen,
            UploadedFile::fake()->createWithContent('baru.jpg', $this->jpeg()),
        );
    }
}
