<?php

namespace Tests\Feature\Ppdb;

use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Ppdb\CatatPengunduranDiri;
use App\Actions\Ppdb\KirimPendaftaran;
use App\Actions\Ppdb\PeriksaDokumen;
use App\Actions\Ppdb\SimpanFormulirPendaftaran;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Keuangan\Pengembalian\Pages\ManagePengembalian;
use App\Filament\Resources\Ppdb\CalonMurid\Pages\ManageCalonMurid;
use App\Filament\Resources\Ppdb\Pendaftaran\Pages\PeriksaPendaftaran;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Halaman Calon Murid, tombol Pengunduran Diri di Periksa Pendaftaran, dan Kembalikan Kelebihan di Pengembalian
 * (spec 4.5).
 */
class CalonMuridHalamanTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private TahunAjaran $tahun;

    private PeriodePpdb $periode;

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
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();

        $this->tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'tanggal_saldo_awal' => '2026-01-01']);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['akun_kas_tunai_bawaan_id' => $this->tunai->id, 'nsm' => '101232150027']);
    }

    /**
     * Pendaftaran Diterima, lalu dibayar `$jumlah` pada tagihan biaya penerimaan jenis `$kode`.
     */
    private function diterima(string $nama, int $jumlah = 0, KodeJenisTagihan $kode = KodeJenisTagihan::UangPangkal): Pendaftaran
    {
        $this->urut++;
        $wali = Akun::factory()->create();
        $pendaftaran = app(SimpanFormulirPendaftaran::class)->handle($wali, $this->isianFormulirLengkap(['nama_lengkap' => $nama, 'nik' => '32150101012200'.sprintf('%02d', $this->urut)]));
        $this->unggahSemuaDokumen($pendaftaran);
        $pendaftaran = app(KirimPendaftaran::class)->handle($wali, $pendaftaran->refresh())->refresh();
        $this->bayar($this->tagihan($pendaftaran, KodeJenisTagihan::BiayaPendaftaran), 100_000);

        foreach ($pendaftaran->dokumen()->get() as $dokumen) {
            app(PeriksaDokumen::class)->handle($this->operator, $dokumen, StatusDokumen::Diterima->value);
        }

        if ($jumlah > 0) {
            $this->bayar($this->tagihan($pendaftaran, $kode), $jumlah);
        }

        return $pendaftaran->refresh();
    }

    /**
     * Tagihan pendaftaran menurut jenis.
     */
    private function tagihan(Pendaftaran $pendaftaran, KodeJenisTagihan $kode): Tagihan
    {
        return Tagihan::query()->where('pendaftaran_id', $pendaftaran->id)->whereHas('jenis', fn ($q) => $q->where('kode', $kode))->latest('id')->firstOrFail();
    }

    /**
     * Pembayaran tunai Sah oleh Bendahara.
     */
    private function bayar(Tagihan $tagihan, int $jumlah): void
    {
        app(CatatPembayaran::class)->handle($this->bendahara, ['tagihan' => [$tagihan->id], 'jumlah' => $jumlah, 'metode' => 'tunai', 'tanggal_bayar' => today()->toDateString()]);
    }

    public function test_tab_dan_pengecualian_massal_di_tab_sebagian(): void
    {
        $memenuhi = $this->diterima('Ani', 900_000);
        $sebagian = $this->diterima('Budi', 50_000);
        $belum = $this->diterima('Citra');
        $this->actingAs($this->operator);

        $halaman = Livewire::test(ManageCalonMurid::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$memenuhi, $sebagian, $belum])
            ->assertSee('Memenuhi')
            ->set('activeTab', 'memenuhi')
            ->assertCanSeeTableRecords([$memenuhi])
            ->assertCanNotSeeTableRecords([$sebagian, $belum])
            ->set('activeTab', 'belum')
            ->assertCanSeeTableRecords([$belum])
            ->assertCanNotSeeTableRecords([$memenuhi, $sebagian])
            ->assertActionHidden(TestAction::make('pengecualianMassal')->table()->bulk())
            ->set('activeTab', 'sebagian')
            ->assertCanSeeTableRecords([$sebagian])
            ->assertCanNotSeeTableRecords([$memenuhi, $belum])
            ->selectTableRecords([$sebagian->id])
            ->callAction(TestAction::make('pengecualianMassal')->table()->bulk(), ['alasan' => 'Sudah mencicil.'])
            ->assertNotified('1 Calon diberi dispensasi.');

        $this->assertSame('Sudah mencicil.', $sebagian->refresh()->alasan_pengecualian);
        $halaman->set('activeTab', 'memenuhi')->assertCanSeeTableRecords([$memenuhi, $sebagian]);
    }

    public function test_buat_nis_pengecualian_dan_pengunduran_diri_dari_baris(): void
    {
        $ani = $this->diterima('Ani', 900_000);
        $budi = $this->diterima('Budi');
        $this->actingAs($this->operator);
        $this->periode->update(['status' => StatusPeriodePpdb::Ditutup]);

        $this->assertSame([$this->periode->id => "{$this->periode->nama()} · 1 anak, mulai 10123215002727001"], ManageCalonMurid::pilihanPeriode());

        Livewire::test(ManageCalonMurid::class)
            ->assertActionHidden(TestAction::make('jadikanAktif')->table($ani))
            ->assertActionHidden(TestAction::make('beriPengecualian')->table($ani))
            ->assertActionVisible(TestAction::make('beriPengecualian')->table($budi))
            ->callAction('buatNis', ['periode' => $this->periode->id])
            ->assertNotified('NIS dibuat untuk 1 anak.')
            ->callAction(TestAction::make('beriPengecualian')->table($budi), ['alasan' => 'Janji bayar.'])
            ->assertNotified('Budi diberi dispensasi.')
            ->callAction(TestAction::make('pengunduranDiri')->table($budi), ['alasan' => 'Pindah kota.'])
            ->assertNotified('Pengunduran diri dicatat dan tagihan disesuaikan. Wali dikabari lewat email dan notifikasi portal.');

        $this->assertSame('10123215002727001', $ani->murid?->refresh()->nis);
        $this->assertSame(StatusPendaftaran::Dibatalkan, $budi->refresh()->status);
        $this->assertSame(StatusMurid::Keluar, $budi->murid?->status);
    }

    public function test_jadikan_aktif_setelah_tahun_ajaran_aktif(): void
    {
        $budi = $this->diterima('Budi', 10_000);
        Carbon::setTestNow('2027-07-15 09:00:00');
        $this->tahun->update(['status' => StatusTahunAjaran::Aktif]);
        TahunAjaran::query()->whereKeyNot($this->tahun->id)->update(['status' => StatusTahunAjaran::Selesai]);
        $this->actingAs($this->operator);

        Livewire::test(ManageCalonMurid::class)
            ->assertActionHidden(TestAction::make('jadikanAktif')->table($budi))
            ->callAction(TestAction::make('beriPengecualian')->table($budi), ['alasan' => 'Mencicil.'])
            ->assertActionVisible(TestAction::make('jadikanAktif')->table($budi))
            ->callAction(TestAction::make('jadikanAktif')->table($budi))
            ->assertNotified('Budi menjadi murid Aktif.')
            ->set('activeTab', 'aktif')
            ->assertCanSeeTableRecords([$budi]);

        $this->assertSame(StatusMurid::Aktif, $budi->murid?->refresh()->status);
    }

    public function test_periksa_pendaftaran_menampilkan_biaya_dan_tombol_pengunduran_diri(): void
    {
        $budi = $this->diterima('Budi', 500_000);
        $this->actingAs($this->operator);

        Livewire::test(PeriksaPendaftaran::class, ['record' => $budi->id])
            ->assertSee('Biaya Penerimaan')
            ->assertSee('Minimal Rp975.000')
            ->assertActionVisible('pengunduranDiri')
            ->callAction('pengunduranDiri', ['alasan' => 'Mundur.'])
            ->assertNotified('Pengunduran diri dicatat dan tagihan disesuaikan. Wali dikabari lewat email dan notifikasi portal.')
            ->assertActionHidden('pengunduranDiri')
            ->assertSee('Rp975.000 (30%)');
    }

    public function test_kepala_ra_hanya_melihat_dan_guru_ditolak(): void
    {
        $budi = $this->diterima('Budi');
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());

        Livewire::test(ManageCalonMurid::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$budi])
            ->assertActionHidden('buatNis')
            ->assertActionHidden(TestAction::make('beriPengecualian')->table($budi))
            ->assertActionHidden(TestAction::make('pengunduranDiri')->table($budi));

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create());
        $this->get(ManageCalonMurid::getUrl())->assertForbidden();
    }

    public function test_bendahara_mengembalikan_kelebihan_dari_halaman_pengembalian(): void
    {
        $budi = $this->diterima('Budi', 1_300_000);
        app(CatatPengunduranDiri::class)->handle($this->operator, $budi, 'Mundur.');
        $this->actingAs($this->bendahara);

        Livewire::test(ManagePengembalian::class)
            ->assertActionVisible('kembalikanKelebihan')
            ->callAction('kembalikanKelebihan', ['pendaftaran' => $budi->id, 'tanggal' => '2026-10-05', 'akun_kas_id' => $this->tunai->id, 'penerima' => 'Ibu Budi'])
            ->assertNotified('Kelebihan Rp425.000 dikembalikan.');

        $this->assertSame(875_000, $this->tagihan($budi, KodeJenisTagihan::UangPangkal)->nominal);
    }
}
