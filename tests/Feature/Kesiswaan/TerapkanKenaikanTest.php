<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\AktifkanTahunAjaran;
use App\Actions\Kesiswaan\PeringatanAktivasi;
use App\Actions\Kesiswaan\TerapkanRencanaKenaikan;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Penerapan rencana kenaikan kelas saat tahun ajaran tujuan diaktifkan, dan peringatan sebelumnya (spec 2.6, alur 4).
 */
class TerapkanKenaikanTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private TahunAjaran $lama;

    private TahunAjaran $tujuan;

    private Kelas $a1;

    private Kelas $b1;

    private Kelas $b1Baru;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-07-12 08:00:00');

        $this->lama = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->tujuan = $this->buatTahun(2027);
        $this->a1 = $this->buatKelas($this->lama, 'A1', 'A');
        $this->b1 = $this->buatKelas($this->lama, 'B1', 'B');
        $this->b1Baru = $this->buatKelas($this->tujuan, 'B1', 'B');
    }

    private function operator(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    /**
     * Murid Aktif di kelas tahun lama sejak awal tahun.
     */
    private function muridDi(Kelas $kelas, string $nama): Murid
    {
        $murid = $this->buatMurid(['nama_lengkap' => $nama]);
        $this->tempatkan($murid, $kelas, '2026-07-12');

        return $murid;
    }

    /**
     * Rencana langsung ke database.
     */
    private function rencana(Murid $murid, HasilKenaikan $hasil, ?Kelas $kelasTujuan = null): RencanaKenaikan
    {
        return RencanaKenaikan::query()->create([
            'murid_id' => $murid->id,
            'tahun_ajaran_id' => $this->tujuan->id,
            'hasil' => $hasil,
            'kelas_tujuan_id' => $kelasTujuan?->id,
        ]);
    }

    private function aktifkan(): void
    {
        app(AktifkanTahunAjaran::class)->handle($this->operator(), $this->tujuan);
    }

    public function test_naik_membuka_penempatan_baru_dan_menutup_yang_lama(): void
    {
        $murid = $this->muridDi($this->a1, 'Ani');
        $this->rencana($murid, HasilKenaikan::Naik, $this->b1Baru);

        $this->aktifkan();

        $penempatan = $murid->penempatan()->orderBy('tanggal_mulai')->get();
        $this->assertCount(2, $penempatan);
        $this->assertSame('2027-06-19', $penempatan[0]->tanggal_selesai?->toDateString());
        $this->assertSame($this->b1Baru->id, $penempatan[1]->kelas_id);
        $this->assertSame('2027-07-12', $penempatan[1]->tanggal_mulai->toDateString());
        $this->assertNull($penempatan[1]->tanggal_selesai);
        $this->assertSame(StatusMurid::Aktif, $this->statusDari($murid));
        $this->assertSame($this->b1Baru->id, $murid->fresh()->kelasSaatIni()?->id);
        $this->assertSame($this->a1->id, $murid->fresh()->kelasSaatIni(Carbon::parse('2027-06-19'))?->id);
        $this->assertNull($murid->fresh()->kelasSaatIni(Carbon::parse('2027-06-25')));
    }

    public function test_tinggal_kelas_membuka_penempatan_di_kelompok_b_tahun_baru(): void
    {
        $murid = $this->muridDi($this->b1, 'Budi');
        $this->rencana($murid, HasilKenaikan::TinggalKelas, $this->b1Baru);

        $this->aktifkan();

        $this->assertSame($this->b1Baru->id, $murid->fresh()->kelasSaatIni()?->id);
        $this->assertSame(StatusMurid::Aktif, $this->statusDari($murid));
    }

    public function test_lulus_mengubah_status_dengan_tanggal_keluar_tanggal_selesai_tahun_lama(): void
    {
        $murid = $this->muridDi($this->b1, 'Cici');
        $this->rencana($murid, HasilKenaikan::Lulus);

        $this->aktifkan();

        $murid = $murid->fresh();
        $this->assertSame(StatusMurid::Lulus, $murid->status);
        $this->assertSame('2027-06-19', $murid->tanggal_keluar?->toDateString());
        $this->assertSame('2027-06-19', $murid->penempatan()->sole()->tanggal_selesai?->toDateString());
        $this->assertNull($murid->kelasSaatIni());
    }

    public function test_tanggal_selesai_tahun_lama_yang_melewati_awal_tahun_baru_dipotong(): void
    {
        $this->lama->update(['tanggal_selesai' => '2027-07-20']);
        $murid = $this->muridDi($this->b1, 'Cici');
        $this->rencana($murid, HasilKenaikan::Lulus);

        $this->aktifkan();

        $this->assertSame('2027-07-11', $murid->fresh()->tanggal_keluar?->toDateString());
    }

    public function test_rencana_ditandai_diterapkan_dan_tidak_diterapkan_dua_kali(): void
    {
        $murid = $this->muridDi($this->a1, 'Ani');
        $rencana = $this->rencana($murid, HasilKenaikan::Naik, $this->b1Baru);

        $this->aktifkan();

        $this->assertNotNull($rencana->fresh()->diterapkan_pada);
        $hasil = app(TerapkanRencanaKenaikan::class)->handle($this->operator(), null, $this->tujuan, 'uji');
        $this->assertSame(0, $hasil['naik']);
        $this->assertSame(2, $murid->penempatan()->count());
    }

    public function test_rencana_murid_yang_sudah_tidak_aktif_atau_sudah_ditempatkan_dilewati(): void
    {
        $pindah = $this->muridDi($this->a1, 'Dodi Pindah');
        $this->rencana($pindah, HasilKenaikan::Naik, $this->b1Baru);
        $pindah->update(['status' => StatusMurid::Pindah, 'tanggal_keluar' => '2027-03-01']);
        $manual = $this->muridDi($this->a1, 'Eka Manual');
        $this->rencana($manual, HasilKenaikan::Naik, $this->b1Baru);
        $this->tempatkan($manual, $this->b1Baru, '2027-07-12');

        $this->aktifkan();

        $this->assertSame(StatusMurid::Pindah, $this->statusDari($pindah));
        $this->assertSame(0, $pindah->penempatan()->where('kelas_id', $this->b1Baru->id)->count());
        $this->assertSame(1, $manual->penempatan()->where('kelas_id', $this->b1Baru->id)->count());
        $this->assertSame(0, RencanaKenaikan::query()->whereNotNull('diterapkan_pada')->count());

        $log = LogAktivitas::query()->where('aksi', AksiLog::TahunAjaranAktifkan->value)->sole();
        $dilewati = array_column($log->data_tambahan['kenaikan']['dilewati'], 'alasan', 'murid');
        $this->assertSame(['Dodi Pindah' => 'berstatus Pindah', 'Eka Manual' => 'sudah ditempatkan di kelas B1'], $dilewati);
    }

    public function test_murid_tanpa_rencana_tetap_aktif_dan_penempatan_lamanya_ditutup(): void
    {
        $murid = $this->muridDi($this->a1, 'Fani');

        $this->aktifkan();

        $this->assertSame(StatusMurid::Aktif, $this->statusDari($murid));
        $this->assertSame('2027-06-19', $murid->penempatan()->sole()->tanggal_selesai?->toDateString());
        $this->assertNull($murid->fresh()->kelasSaatIni());
        $this->assertSame(StatusTahunAjaran::Selesai, $this->lama->fresh()?->status);
    }

    public function test_penempatan_tahun_lama_yang_sudah_ditutup_tidak_berubah(): void
    {
        $murid = $this->muridDi($this->a1, 'Gita');
        $murid->penempatan()->update(['tanggal_selesai' => '2027-02-28']);
        $murid->update(['status' => StatusMurid::Keluar, 'tanggal_keluar' => '2027-02-28']);

        $this->aktifkan();

        $this->assertSame('2027-02-28', $murid->penempatan()->sole()->tanggal_selesai?->toDateString());
    }

    public function test_aktivasi_pertama_tanpa_tahun_lama_tetap_berjalan(): void
    {
        $this->lama->update(['status' => StatusTahunAjaran::Disiapkan]);
        $pertama = $this->buatTahun(2025);

        app(AktifkanTahunAjaran::class)->handle($this->operator(), $pertama);

        $this->assertSame(StatusTahunAjaran::Aktif, $pertama->fresh()?->status);
    }

    public function test_log_penerapan_per_murid_berkode_kelompok_sama_dengan_log_aktivasi(): void
    {
        $naik = $this->muridDi($this->a1, 'Ani');
        $this->rencana($naik, HasilKenaikan::Naik, $this->b1Baru);
        $lulus = $this->muridDi($this->b1, 'Budi');
        $this->rencana($lulus, HasilKenaikan::Lulus);

        $this->aktifkan();

        $aktivasi = LogAktivitas::query()->where('aksi', AksiLog::TahunAjaranAktifkan->value)->sole();
        $this->assertNotNull($aktivasi->kode_kelompok);
        $this->assertSame(1, $aktivasi->data_tambahan['kenaikan']['naik']);
        $this->assertSame(1, $aktivasi->data_tambahan['kenaikan']['lulus']);
        $this->assertSame(2, $aktivasi->data_tambahan['kenaikan']['penempatan_ditutup']);

        $sekelompok = LogAktivitas::query()->where('kode_kelompok', $aktivasi->kode_kelompok)->where('subjek_tipe', $naik->getTable())->pluck('aksi', 'subjek_id');
        $this->assertSame(AksiLog::MuridTempatkan->value, $sekelompok[$naik->id]);
        $this->assertSame(AksiLog::MuridStatus->value, $sekelompok[$lulus->id]);
    }

    public function test_peringatan_tidak_menghitung_murid_berencana_dan_menyebut_rencana_yang_dilewati(): void
    {
        $berencana = $this->muridDi($this->a1, 'Ani Berencana');
        $this->rencana($berencana, HasilKenaikan::Naik, $this->b1Baru);
        $this->muridDi($this->a1, 'Bela Tanpa Rencana');
        $keluar = $this->muridDi($this->b1, 'Cici Keluar');
        $this->rencana($keluar, HasilKenaikan::Lulus);
        $keluar->update(['status' => StatusMurid::Keluar]);

        $peringatan = implode(' ', app(PeringatanAktivasi::class)->untuk($this->tujuan));

        $this->assertStringContainsString('1 murid Aktif belum ditempatkan dan belum punya rencana kenaikan', $peringatan);
        $this->assertStringContainsString('Bela Tanpa Rencana', $peringatan);
        $this->assertStringNotContainsString('Ani Berencana', $peringatan);
        $this->assertStringContainsString('1 rencana kenaikan akan dilewati: Cici Keluar (berstatus Keluar)', $peringatan);
    }

    public function test_peringatan_aktivasi_sebelum_tanggal_mulai_menyebut_penguncian_tahun_lama(): void
    {
        Carbon::setTestNow('2026-12-03 10:00:00');

        $peringatan = app(PeringatanAktivasi::class)->untuk($this->tujuan);

        $this->assertStringContainsString(
            'Tahun ajaran 2027/2028 baru mulai 12/07/2027. Jika diaktifkan sekarang, murid yang naik atau tinggal kelas baru pindah ke kelas barunya pada tanggal itu, sedangkan murid yang lulus langsung berstatus Lulus, dan tahun ajaran 2026/2027 dikunci sebelum selesai (19/06/2027).',
            implode(' ', $peringatan),
        );
    }

    public function test_peringatan_aktivasi_awal_tanpa_penguncian_jika_tahun_lama_sudah_lewat(): void
    {
        Carbon::setTestNow('2027-07-01 10:00:00');

        $teks = implode(' ', app(PeringatanAktivasi::class)->untuk($this->tujuan));

        $this->assertStringContainsString('baru mulai 12/07/2027', $teks);
        $this->assertStringNotContainsString('dikunci sebelum selesai', $teks);
    }

    public function test_tidak_ada_peringatan_tanggal_pada_atau_setelah_tanggal_mulai(): void
    {
        foreach (['2027-07-12 00:00:00', '2027-08-01 10:00:00'] as $waktu) {
            Carbon::setTestNow($waktu);

            $this->assertStringNotContainsString('baru mulai', implode(' ', app(PeringatanAktivasi::class)->untuk($this->tujuan)));
        }
    }

    public function test_ringkasan_menghitung_rencana_yang_akan_diterapkan_per_hasil(): void
    {
        $this->rencana($this->muridDi($this->a1, 'Ani'), HasilKenaikan::Naik, $this->b1Baru);
        $this->rencana($this->muridDi($this->a1, 'Bela'), HasilKenaikan::Naik, $this->b1Baru);
        $this->rencana($this->muridDi($this->b1, 'Cici'), HasilKenaikan::TinggalKelas, $this->b1Baru);
        $this->rencana($this->muridDi($this->b1, 'Dodi'), HasilKenaikan::Lulus);
        $keluar = $this->muridDi($this->b1, 'Eka');
        $this->rencana($keluar, HasilKenaikan::Lulus);
        $keluar->update(['status' => StatusMurid::Pindah]);

        $this->assertSame(['naik' => 2, 'tinggal_kelas' => 1, 'lulus' => 1], app(TerapkanRencanaKenaikan::class)->ringkasan($this->tujuan));
    }
}
