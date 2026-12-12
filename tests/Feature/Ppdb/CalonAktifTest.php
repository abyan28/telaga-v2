<?php

namespace Tests\Feature\Ppdb;

use App\Actions\Kesiswaan\AktifkanTahunAjaran;
use App\Actions\Kesiswaan\PeringatanAktivasi;
use App\Actions\Keuangan\AjukanKeringananMurid;
use App\Actions\Keuangan\BatalkanPengembalian;
use App\Actions\Keuangan\BeriKeringanan;
use App\Actions\Keuangan\BuatSppBulanan;
use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Keuangan\CatatPengembalian;
use App\Actions\Keuangan\UnggahBuktiPembayaran;
use App\Actions\Ppdb\BeriPengecualian;
use App\Actions\Ppdb\BuatNisMassal;
use App\Actions\Ppdb\CabutPengecualian;
use App\Actions\Ppdb\CatatPengunduranDiri;
use App\Actions\Ppdb\JadikanAktif;
use App\Actions\Ppdb\KembalikanKelebihanPengunduran;
use App\Actions\Ppdb\KirimPendaftaran;
use App\Actions\Ppdb\PeriksaDokumen;
use App\Actions\Ppdb\SimpanFormulirPendaftaran;
use App\Actions\Ppdb\TerapkanCalonPpdb;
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
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Pengembalian;
use App\Models\Keuangan\Tagihan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Notifications\Keuangan\TagihanBaru;
use App\Notifications\Ppdb\StatusPendaftaranBerubah;
use App\Support\Pengaturan;
use App\Support\Ppdb\BiayaPenerimaan;
use App\Support\Rupiah;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Biaya penerimaan, pengecualian, pengunduran diri, kelebihan bayar, NIS, dan Calon menjadi Aktif (spec 4.5).
 */
class CalonAktifTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use GambarUji;
    use RefreshDatabase;

    private TahunAjaran $tahun;

    private PeriodePpdb $periode;

    private Akun $admin;

    private Akun $operator;

    private Akun $bendahara;

    private AkunKas $tunai;

    private int $urut = 0;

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
        $this->admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();

        $this->tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'tanggal_saldo_awal' => '2026-01-01']);
        app(SimpanPengaturan::class)->handle($this->admin, ['akun_kas_tunai_bawaan_id' => $this->tunai->id, 'nsm' => '101232150027']);
    }

    /**
     * Pendaftaran yang sudah Diterima: dikirim, biaya pendaftaran dibayar, lalu semua dokumen diterima.
     */
    private function diterima(string $nama = 'Budi Santoso'): Pendaftaran
    {
        $this->urut++;
        $wali = Akun::factory()->create();
        $pendaftaran = app(SimpanFormulirPendaftaran::class)->handle($wali, $this->isianFormulirLengkap([
            'nama_lengkap' => $nama,
            'nik' => '32150101012200'.sprintf('%02d', $this->urut),
        ]));
        $this->unggahSemuaDokumen($pendaftaran);
        $pendaftaran = app(KirimPendaftaran::class)->handle($wali, $pendaftaran->refresh())->refresh();
        $this->bayar([$this->tagihan($pendaftaran, KodeJenisTagihan::BiayaPendaftaran)], 100_000);

        foreach ($pendaftaran->dokumen()->get() as $dokumen) {
            app(PeriksaDokumen::class)->handle($this->operator, $dokumen, StatusDokumen::Diterima->value);
        }

        $pendaftaran->refresh();
        $this->assertSame(StatusPendaftaran::Diterima, $pendaftaran->status);

        return $pendaftaran;
    }

    /**
     * Tagihan berlaku pendaftaran menurut jenis.
     */
    private function tagihan(Pendaftaran $pendaftaran, KodeJenisTagihan $kode): Tagihan
    {
        return Tagihan::query()
            ->where('pendaftaran_id', $pendaftaran->id)
            ->whereHas('jenis', fn ($q) => $q->where('kode', $kode))
            ->latest('id')
            ->firstOrFail();
    }

    /**
     * Pembayaran tunai Sah oleh Bendahara.
     *
     * @param  list<Tagihan>  $tagihan
     */
    private function bayar(array $tagihan, int $jumlah): Pembayaran
    {
        return app(CatatPembayaran::class)->handle($this->bendahara, [
            'tagihan' => array_map(fn (Tagihan $t): int => $t->id, $tagihan),
            'jumlah' => $jumlah,
            'metode' => 'tunai',
            'tanggal_bayar' => today()->toDateString(),
        ]);
    }

    /**
     * Keempat tagihan biaya penerimaan: uang pangkal, baju seragam, mutu pendidikan, SPP.
     *
     * @return list<Tagihan>
     */
    private function empat(Pendaftaran $pendaftaran): array
    {
        return array_map(fn (KodeJenisTagihan $k): Tagihan => $this->tagihan($pendaftaran, $k), BiayaPenerimaan::URUTAN);
    }

    public function test_hitungan_dasar_terbayar_dan_syarat_tiga_puluh_persen(): void
    {
        $pendaftaran = $this->diterima();
        [$up, $bs] = $this->empat($pendaftaran);

        app(BeriKeringanan::class)->handle($this->bendahara, $bs, 600_000, 'Keringanan uji.');
        $this->bayar([$up], 874_999);
        $biaya = BiayaPenerimaan::untuk($pendaftaran->refresh());

        $this->assertSame(3_250_000, $biaya->dasar(), 'Keringanan tidak mengubah dasar hitung.');
        $this->assertSame(974_999, $biaya->terbayar());
        $this->assertSame(975_000, $biaya->minimal());
        $this->assertFalse($biaya->memenuhiSyarat());
        $this->assertSame(BiayaPenerimaan::SEBAGIAN, $biaya->kelompok());

        $this->bayar([$up], 1);
        $this->assertTrue(BiayaPenerimaan::untuk($pendaftaran)->memenuhiSyarat());

        // Pengembalian mengurangi terbayar.
        app(CatatPengembalian::class)->handle($this->bendahara, [
            'tagihan_id' => $up->id, 'jumlah' => 1, 'tanggal' => today()->toDateString(), 'akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu', 'alasan' => 'Salah hitung.',
        ]);
        $biaya = BiayaPenerimaan::untuk($pendaftaran);
        $this->assertSame(974_999, $biaya->terbayar());
        $this->assertFalse($biaya->memenuhiSyarat());
    }

    public function test_keringanan_biaya_masuk_menurunkan_keempat_tagihan_dan_dasar_hitung(): void
    {
        $pendaftaran = $this->diterima();
        $empat = $this->empat($pendaftaran);
        $penuh = array_sum(array_map(fn (Tagihan $t): int => $t->nominal, $empat));
        $this->assertSame(3_150_000, $penuh);
        $kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create();

        app(AjukanKeringananMurid::class)->handle($kepala, $pendaftaran->murid()->firstOrFail(), [
            'sasaran' => 'biaya_masuk', 'persen' => 50, 'kategori' => 'anak_pegawai', 'keterangan' => 'Anak guru.',
        ]);

        $biaya = BiayaPenerimaan::untuk($pendaftaran->refresh());
        // Dasar hitung memuat biaya pendaftaran Rp100.000 yang tidak ikut diringankan.
        $this->assertSame(1_675_000, $biaya->dasar());
        $this->assertSame(502_500, $biaya->minimal());
        $this->assertSame(1_575_000, array_sum(array_map(fn (Tagihan $t): int => $t->fresh()->nominal, $empat)));
        $this->assertSame(1_575_000, array_sum(array_map(fn (Tagihan $t): int => $t->fresh()->potongan_keringanan, $empat)));

        $this->bayar([$empat[0]], 402_499);
        $this->assertFalse(BiayaPenerimaan::untuk($pendaftaran)->memenuhiSyarat());
        $this->bayar([$empat[0]], 1);
        $this->assertTrue(BiayaPenerimaan::untuk($pendaftaran)->memenuhiSyarat());
    }

    public function test_kelompok_mengabaikan_biaya_pendaftaran_dan_kueri_sama_dengan_hitungan(): void
    {
        $belum = $this->diterima('Andi');
        $sebagian = $this->diterima('Bayu');
        $memenuhi = $this->diterima('Cici');
        $dikecualikan = $this->diterima('Dodi');
        $this->bayar([$this->empat($sebagian)[3]], 10_000);
        $this->bayar([$this->empat($memenuhi)[0]], 900_000);
        app(BeriPengecualian::class)->handle($this->operator, $dikecualikan, 'Janji bayar.');

        $harapan = [
            $belum->id => BiayaPenerimaan::BELUM_MEMBAYAR,
            $sebagian->id => BiayaPenerimaan::SEBAGIAN,
            $memenuhi->id => BiayaPenerimaan::MEMENUHI,
            $dikecualikan->id => BiayaPenerimaan::DIKECUALIKAN,
        ];

        foreach ($harapan as $id => $kelompok) {
            $this->assertSame($kelompok, BiayaPenerimaan::untuk(Pendaftaran::query()->findOrFail($id))->kelompok());
            $this->assertSame([$id], BiayaPenerimaan::saring(Pendaftaran::query(), $kelompok)->pluck('id')->all(), $kelompok);
        }

        $this->assertEqualsCanonicalizing([$memenuhi->id, $dikecualikan->id], BiayaPenerimaan::saring(Pendaftaran::query()->where('status', StatusPendaftaran::Diterima), BiayaPenerimaan::MEMENUHI, denganDikecualikan: true)->pluck('id')->all());
    }

    public function test_pindahan_harus_lunas(): void
    {
        $pendaftaran = $this->diterima();
        $pendaftaran->forceFill(['jenis' => JenisPendaftaran::Pindahan])->save();
        $empat = $this->empat($pendaftaran);

        $this->bayar([$empat[0]], 1_300_000);
        $this->assertFalse(BiayaPenerimaan::untuk($pendaftaran)->memenuhiSyarat(), '43% belum cukup untuk pindahan.');
        $this->assertSame([], BiayaPenerimaan::saring(Pendaftaran::query(), BiayaPenerimaan::MEMENUHI)->pluck('id')->all());

        $this->bayar(array_slice($empat, 1), 1_850_000);
        $this->assertTrue(BiayaPenerimaan::untuk($pendaftaran)->memenuhiSyarat());
        $this->assertSame([$pendaftaran->id], BiayaPenerimaan::saring(Pendaftaran::query(), BiayaPenerimaan::MEMENUHI)->pluck('id')->all());
    }

    public function test_pengecualian_alasan_wajib_massal_hanya_sebagian_dan_dapat_dicabut(): void
    {
        $belum = $this->diterima('Andi');
        $sebagian = $this->diterima('Bayu');
        $this->bayar([$this->empat($sebagian)[0]], 50_000);

        try {
            app(BeriPengecualian::class)->handle($this->operator, $belum, ' ');
            $this->fail('Alasan seharusnya wajib.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('alasan', $e->errors());
        }

        $jumlah = app(BeriPengecualian::class)->massal($this->operator, [$belum->id, $sebagian->id], 'Sudah mencicil.');

        $this->assertSame(1, $jumlah);
        $this->assertNotNull($sebagian->refresh()->dikecualikan_pada);
        $this->assertNull($belum->refresh()->dikecualikan_pada);
        $this->assertSame($this->operator->id, $sebagian->dikecualikan_oleh_id);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::PpdbPengecualian->value)->whereNotNull('kode_kelompok')->count());

        app(CabutPengecualian::class)->handle($this->operator, $sebagian, 'Tidak jadi.');
        $this->assertNull($sebagian->refresh()->dikecualikan_pada);
        $this->assertNull($sebagian->alasan_pengecualian);
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::PpdbCabutPengecualian->value)->exists());
    }

    public function test_pengunduran_diri_hanya_membayar_biaya_pendaftaran(): void
    {
        $pendaftaran = $this->diterima();
        [$up, $bs, $mp, $spp] = $this->empat($pendaftaran);

        app(CatatPengunduranDiri::class)->handle($this->operator, $pendaftaran, 'Pindah kota.');

        $pendaftaran->refresh();
        $this->assertSame(StatusPendaftaran::Dibatalkan, $pendaftaran->status);
        $this->assertSame(30, $pendaftaran->persen_potongan);
        $this->assertSame(975_000, $pendaftaran->nominal_potongan);
        $this->assertSame(StatusMurid::Keluar, $pendaftaran->murid?->status);
        $this->assertSame('2026-10-05', $pendaftaran->murid->tanggal_keluar?->toDateString());

        $this->assertSame([875_000, StatusTagihan::BelumDibayar, 'potongan pengunduran diri 30%'], [$up->refresh()->nominal, $up->status, $up->keterangan]);
        $this->actingAs($this->operator)->get(route('filament.staf.ppdb.resources.pendaftaran.periksa', ['record' => $pendaftaran->id]))
            ->assertOk()->assertSee('potongan pengunduran diri 30%');
        $this->actingAs($pendaftaran->akun)->get(route('portal.pendaftaran.rincian', $pendaftaran))
            ->assertOk()->assertSee('Potongan pengunduran diri 30%');

        foreach ([$bs, $mp, $spp] as $tagihan) {
            $this->assertSame(StatusTagihan::Dibatalkan, $tagihan->refresh()->status);
            $this->assertSame(CatatPengunduranDiri::ALASAN_BATAL, $tagihan->alasan_batal);
        }

        $this->assertSame(100_000, $this->tagihan($pendaftaran, KodeJenisTagihan::BiayaPendaftaran)->nominal);
        $this->assertSame(975_000, (int) Tagihan::query()->where('pendaftaran_id', $pendaftaran->id)->where('status', '<>', StatusTagihan::Dibatalkan)->sum('nominal'));

        Notification::assertSentTo($pendaftaran->akun, StatusPendaftaranBerubah::class, function (StatusPendaftaranBerubah $n): bool {
            return $n->kejadian === StatusPendaftaranBerubah::DIBATALKAN
                && str_contains($n->pesan(), 'Pindah kota.')
                && str_contains($n->pesan(), Rupiah::format(975_000))
                && str_contains($n->pesan(), 'Kekurangan yang masih ditagih '.Rupiah::format(875_000));
        });
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::PpdbPengunduranDiri->value)->exists());

        // Persen yang tersimpan tidak berubah walau pengaturan diubah.
        app(SimpanPengaturan::class)->handle($this->admin, ['persen_potongan_pengunduran_diri' => 40]);
        $this->assertSame(30, $pendaftaran->refresh()->persen_potongan);
    }

    public function test_pengunduran_diri_setelah_membayar_sebagian_uang_pangkal(): void
    {
        $pendaftaran = $this->diterima();
        [$up, $bs, $mp, $spp] = $this->empat($pendaftaran);
        $this->bayar([$up], 500_000);

        app(CatatPengunduranDiri::class)->handle($this->operator, $pendaftaran, 'Tidak jadi.');

        $up->refresh();
        $this->assertSame([875_000, 500_000, StatusTagihan::Sebagian], [$up->nominal, $up->terbayar, $up->status]);
        $this->assertSame(375_000, $up->sisa());

        foreach ([$bs, $mp, $spp] as $tagihan) {
            $this->assertSame(StatusTagihan::Dibatalkan, $tagihan->refresh()->status);
        }

        $this->assertSame(0, BiayaPenerimaan::untuk($pendaftaran->refresh())->kelebihan());
    }

    public function test_pengunduran_diri_setelah_lunas_lalu_kelebihan_dikembalikan_dan_pembatalannya(): void
    {
        $pendaftaran = $this->diterima();
        $empat = $this->empat($pendaftaran);
        [$up, $bs, $mp, $spp] = $empat;
        $this->bayar($empat, 3_150_000);

        app(CatatPengunduranDiri::class)->handle($this->operator, $pendaftaran, 'Sakit.');

        foreach ($empat as $tagihan) {
            $this->assertSame(StatusTagihan::Lunas, $tagihan->refresh()->status);
        }

        $this->assertSame(2_275_000, BiayaPenerimaan::untuk($pendaftaran->refresh())->kelebihan());
        Notification::assertSentTo($pendaftaran->akun, StatusPendaftaranBerubah::class, fn (StatusPendaftaranBerubah $n): bool => str_contains($n->pesan(), 'Kelebihan bayar '.Rupiah::format(2_275_000)));
        $this->assertArrayHasKey($pendaftaran->id, KembalikanKelebihanPengunduran::pilihan());

        // Jalur pengembalian biasa ditolak, agar nominal tagihan tidak tertinggal.
        try {
            app(CatatPengembalian::class)->handle($this->bendahara, [
                'tagihan_id' => $spp->id, 'jumlah' => 160_000, 'tanggal' => today()->toDateString(), 'akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu', 'alasan' => 'Mundur.',
            ]);
            $this->fail('Pengembalian biasa seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tagihan_id', $e->errors());
        }

        $this->assertDitolakIzin(fn () => app(KembalikanKelebihanPengunduran::class)->handle($this->operator, $pendaftaran, ['tanggal' => '2026-10-05', 'akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu']));

        $kasSebelum = TransaksiKas::query()->count();
        $dibuat = app(KembalikanKelebihanPengunduran::class)->handle($this->bendahara, $pendaftaran, ['tanggal' => '2026-10-05', 'akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu Siti']);

        $this->assertSame([160_000, 840_000, 850_000, 425_000], $dibuat->pluck('jumlah')->all(), 'Diambil dari SPP, mutu, seragam, lalu uang pangkal.');
        $this->assertSame(4, TransaksiKas::query()->count() - $kasSebelum);
        $this->assertSame(4, Pengembalian::query()->where('kelebihan_pengunduran', true)->count());

        foreach ([$spp, $mp, $bs] as $tagihan) {
            $this->assertSame([StatusTagihan::Dibatalkan, KembalikanKelebihanPengunduran::ALASAN], [$tagihan->refresh()->status, $tagihan->alasan_batal]);
        }

        $this->assertSame([875_000, 875_000, StatusTagihan::Lunas], [$up->refresh()->nominal, $up->terbayar, $up->status]);
        $this->assertSame(0, BiayaPenerimaan::untuk($pendaftaran)->kelebihan());
        $this->assertSame(975_000, BiayaPenerimaan::untuk($pendaftaran)->terbayar());
        $this->assertArrayNotHasKey($pendaftaran->id, KembalikanKelebihanPengunduran::pilihan());

        // Pembatalan pengembalian memulihkan nominal dan status.
        $admin = $this->admin;
        app(BatalkanPengembalian::class)->handle($admin, $dibuat[0], 'Salah catat.');
        app(BatalkanPengembalian::class)->handle($admin, $dibuat[3], 'Salah catat.');

        $this->assertSame([160_000, 160_000, StatusTagihan::Lunas], [$spp->refresh()->nominal, $spp->terbayar, $spp->status]);
        $this->assertNull($spp->alasan_batal);
        $this->assertSame([1_300_000, 1_300_000, StatusTagihan::Lunas], [$up->refresh()->nominal, $up->terbayar, $up->status]);
        $this->assertSame(585_000, BiayaPenerimaan::untuk($pendaftaran)->kelebihan());
    }

    public function test_pengunduran_diri_ditolak_saat_bukti_menunggu_dan_bukan_calon(): void
    {
        $pendaftaran = $this->diterima();
        $up = $this->empat($pendaftaran)[0];

        app(UnggahBuktiPembayaran::class)->handle($pendaftaran->akun, [
            'tagihan' => [$up->id], 'jumlah' => 200_000, 'tanggal_bayar' => '2026-10-05', 'bank_asal' => 'BRI',
            'akun_kas_id' => AkunKas::factory()->bank()->create(['tanggal_saldo_awal' => '2026-01-01'])->id,
        ], UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg()));

        $this->assertDitolak(fn () => app(CatatPengunduranDiri::class)->handle($this->operator, $pendaftaran, 'Mundur.'), 'Menunggu verifikasi');
        $this->assertSame(StatusPendaftaran::Diterima, $pendaftaran->refresh()->status);

        $lain = $this->diterima('Lain');
        app(CatatPengunduranDiri::class)->handle($this->operator, $lain, 'Mundur.');
        $this->assertDitolak(fn () => app(CatatPengunduranDiri::class)->handle($this->operator, $lain, 'Lagi.'), 'masih berstatus Calon');
    }

    public function test_nis_massal_format_urutan_dan_lanjutan(): void
    {
        $budi = $this->diterima('Budi');
        $ani = $this->diterima('Ani');
        $citra = $this->diterima('Citra');
        $belum = $this->diterima('Dedi');
        $lama = $this->diterima('Eko');

        foreach ([$budi, $ani, $citra, $lama] as $p) {
            app(BeriPengecualian::class)->handle($this->operator, $p, 'Uji.');
        }

        $lama->murid->forceFill(['nis' => '1012321200007'])->save();

        $this->assertDitolak(fn () => app(BuatNisMassal::class)->handle($this->operator, $this->periode), 'Ditutup');

        $this->periode->update(['status' => StatusPeriodePpdb::Ditutup]);
        // NSM yang belum pernah diisi: pengaturannya tidak dapat dikosongkan, jadi barisnya dihapus.
        BarisPengaturan::query()->where('kunci', 'nsm')->delete();
        app(Pengaturan::class)->lupakan();
        $this->assertDitolak(fn () => app(BuatNisMassal::class)->handle($this->operator, $this->periode), 'NSM');

        app(SimpanPengaturan::class)->handle($this->admin, ['nsm' => '101232150027']);
        $this->assertSame(['jumlah' => 3, 'contoh' => '10123215002727001'], app(BuatNisMassal::class)->pratinjau($this->periode));
        $this->assertSame(3, app(BuatNisMassal::class)->handle($this->operator, $this->periode));

        $this->assertSame('10123215002727001', $ani->murid->refresh()->nis);
        $this->assertSame('10123215002727002', $budi->murid->refresh()->nis);
        $this->assertSame('10123215002727003', $citra->murid->refresh()->nis);
        $this->assertNull($belum->murid->refresh()->nis);
        $this->assertSame('1012321200007', $lama->murid->refresh()->nis, 'NIS lama tetap.');
        $this->assertSame(3, LogAktivitas::query()->where('aksi', AksiLog::PpdbNis->value)->count());
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::PpdbNis->value)->distinct()->count('kode_kelompok'));

        // Yang memenuhi syarat belakangan mendapat nomor lanjutan, NIS lama tidak berubah.
        app(BeriPengecualian::class)->handle($this->operator, $belum, 'Uji.');
        $this->assertSame(1, app(BuatNisMassal::class)->handle($this->operator, $this->periode));
        $this->assertSame('10123215002727004', $belum->murid->refresh()->nis);
        $this->assertSame('10123215002727001', $ani->murid->refresh()->nis);
    }

    public function test_aktivasi_tahun_ajaran_menerapkan_calon_dan_peringatannya(): void
    {
        $memenuhi = $this->diterima('Ani');
        $sebagian = $this->diterima('Budi');
        $belum = $this->diterima('Citra');
        $this->bayar([$this->empat($memenuhi)[0]], 900_000);
        $this->bayar([$this->empat($sebagian)[1]], 100_000);
        Murid::factory()->create(['tanggal_aktif' => '2026-07-13']);

        Carbon::setTestNow('2027-08-20 09:00:00');
        app(BuatSppBulanan::class)->handle(null, '2027-07');
        app(BuatSppBulanan::class)->handle(null, '2027-08');

        $peringatan = implode("\n", app(PeringatanAktivasi::class)->untuk($this->tahun));
        $this->assertStringContainsString('1 Calon yang memenuhi syarat atau mendapat dispensasi akan menjadi Aktif: Ani', $peringatan);
        $this->assertStringContainsString('1 Calon akan dibatalkan karena belum membayar biaya penerimaan', $peringatan);
        $this->assertStringContainsString('1 Calon tetap Calon karena baru membayar sebagian', $peringatan);

        app(AktifkanTahunAjaran::class)->handle($this->admin, $this->tahun);

        $murid = $memenuhi->murid->refresh();
        $this->assertSame([StatusMurid::Aktif, '2027-07-12', '10123215002727001'], [$murid->status, $murid->tanggal_aktif?->toDateString(), $murid->nis]);
        $spp = Tagihan::query()->where('murid_id', $murid->id)->whereHas('jenis', fn ($q) => $q->where('kode', KodeJenisTagihan::Spp))->orderBy('id')->get();
        $this->assertSame(['SPP Juli 2027', 'SPP Agustus 2027'], $spp->pluck('nama')->all(), 'SPP Juli penerimaan tidak dibuat ulang, Agustus disusulkan.');
        Notification::assertSentTo($memenuhi->akun, TagihanBaru::class);

        $this->assertSame(StatusMurid::Calon, $sebagian->murid->refresh()->status);
        $this->assertSame(StatusPendaftaran::Diterima, $sebagian->refresh()->status);

        $this->assertSame(StatusPendaftaran::Dibatalkan, $belum->refresh()->status);
        $this->assertSame(StatusMurid::Keluar, $belum->murid?->status);
        $this->assertSame(975_000, $belum->nominal_potongan);
        $this->assertSame(TerapkanCalonPpdb::ALASAN_BATAL, $belum->riwayatTerakhir()?->catatan);
        $this->assertSame(875_000, $this->tagihan($belum, KodeJenisTagihan::UangPangkal)->nominal);

        $kode = LogAktivitas::query()->where('aksi', AksiLog::TahunAjaranAktifkan->value)->value('kode_kelompok');
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::PpdbJadikanAktif->value)->where('kode_kelompok', $kode)->count());
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::PpdbPengunduranDiri->value)->where('kode_kelompok', $kode)->count());
    }

    public function test_jadikan_aktif_sesudah_aktivasi_memberi_nis_dan_spp_susulan(): void
    {
        $pendaftaran = $this->diterima();
        $this->bayar([$this->empat($pendaftaran)[1]], 100_000);
        Murid::factory()->create(['tanggal_aktif' => '2026-07-13']);

        $this->assertDitolak(fn () => app(JadikanAktif::class)->handle($this->operator, $pendaftaran), 'belum Aktif');

        Carbon::setTestNow('2027-07-15 09:00:00');
        app(AktifkanTahunAjaran::class)->handle($this->admin, $this->tahun);
        $this->assertSame(StatusMurid::Calon, $pendaftaran->murid->refresh()->status);
        $this->assertDitolak(fn () => app(JadikanAktif::class)->handle($this->operator, $pendaftaran), 'belum memenuhi syarat');

        Carbon::setTestNow('2027-10-20 09:00:00');
        foreach (['2027-07', '2027-08', '2027-09'] as $bulan) {
            app(BuatSppBulanan::class)->handle(null, $bulan);
        }

        app(BeriPengecualian::class)->handle($this->operator, $pendaftaran, 'Mencicil.');
        $murid = app(JadikanAktif::class)->handle($this->operator, $pendaftaran);

        $this->assertSame([StatusMurid::Aktif, '2027-10-20', '10123215002727001'], [$murid->status, $murid->tanggal_aktif?->toDateString(), $murid->nis]);
        $this->assertSame(
            ['SPP Juli 2027', 'SPP Agustus 2027', 'SPP September 2027'],
            Tagihan::query()->where('murid_id', $murid->id)->whereHas('jenis', fn ($q) => $q->where('kode', KodeJenisTagihan::Spp))->orderBy('bulan')->orderBy('id')->pluck('nama')->all(),
        );

        // SPP Oktober dibuat SPP otomatis biasa, tanpa ganda.
        app(BuatSppBulanan::class)->handle(null, '2027-10');
        $this->assertSame(1, Tagihan::query()->where('murid_id', $murid->id)->whereDate('bulan', '2027-10-01')->count());
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::PpdbJadikanAktif->value)->exists());
    }

    public function test_izin(): void
    {
        $pendaftaran = $this->diterima();

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();
            $this->assertDitolakIzin(fn () => app(BeriPengecualian::class)->handle($akun, $pendaftaran, 'Uji.'));
            $this->assertDitolakIzin(fn () => app(CatatPengunduranDiri::class)->handle($akun, $pendaftaran, 'Uji.'));
            $this->assertDitolakIzin(fn () => app(JadikanAktif::class)->handle($akun, $pendaftaran));
            $this->assertDitolakIzin(fn () => app(BuatNisMassal::class)->handle($akun, $this->periode));
        }

        $this->assertDitolakIzin(fn () => app(BeriPengecualian::class)->handle($pendaftaran->akun, $pendaftaran, 'Uji.'));
        $this->assertDitolakIzin(fn () => app(CatatPengunduranDiri::class)->handle($pendaftaran->akun, $pendaftaran, 'Uji.'));

        app(BeriPengecualian::class)->handle($this->admin, $pendaftaran, 'Admin boleh.');
        $this->assertNotNull($pendaftaran->refresh()->dikecualikan_pada);
    }

    /**
     * Memastikan `$kerja` ditolak karena izin.
     */
    private function assertDitolakIzin(\Closure $kerja): void
    {
        try {
            $kerja();
            $this->fail('Seharusnya ditolak karena izin.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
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
}
