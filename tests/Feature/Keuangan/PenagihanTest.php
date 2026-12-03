<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\BuatPenagihan;
use App\Actions\Keuangan\BuatTagihan;
use App\Enums\Kesiswaan\HasilKenaikan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\RencanaKenaikan;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Keuangan\Penagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Penagihan massal dan Daftar ulang (alur 6, spec 3.1).
 */
class PenagihanTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private Akun $bendahara;

    private TahunAjaran $tahun;

    private Kelas $a1;

    private Kelas $a2;

    private Kelas $b1;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-10 09:00:00');
        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $this->tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->a1 = $this->buatKelas($this->tahun, 'A1', 'A');
        $this->a2 = $this->buatKelas($this->tahun, 'A2', 'A');
        $this->b1 = $this->buatKelas($this->tahun, 'B1', 'B');
    }

    public function test_penagihan_per_kelas_hanya_menagih_murid_aktif_di_kelas_itu_hari_ini(): void
    {
        $ani = $this->muridDi($this->a1, 'Ani');
        $budi = $this->muridDi($this->a2, 'Budi');
        $this->muridDi($this->b1, 'Cici');
        $pindah = $this->muridDi($this->a1, 'Dodi', ['status' => StatusMurid::Pindah, 'tanggal_keluar' => '2027-04-01']);
        $sudahPindahKelas = $this->buatMurid(['nama_lengkap' => 'Eka']);
        $this->tempatkan($sudahPindahKelas, $this->a1, '2026-07-12', '2027-01-10');
        $this->tempatkan($sudahPindahKelas, $this->b1, '2027-01-11');

        $penagihan = app(BuatPenagihan::class)->handle($this->bendahara, $this->isian([
            'sasaran' => BuatPenagihan::SASARAN_KELAS,
            'kelas_id' => [$this->a1->id, $this->a2->id],
        ]));

        $this->assertEqualsCanonicalizing([$ani->id, $budi->id], $penagihan->tagihan()->pluck('murid_id')->all());
        $this->assertNotContains($pindah->id, $penagihan->tagihan()->pluck('murid_id')->all());
        $this->assertSame('Kelas A1, A2', $penagihan->labelSasaran());
        $this->assertSame([$this->a1->id, $this->a2->id], $penagihan->sasaran['kelas_id']);

        $tagihan = Tagihan::query()->where('murid_id', $ani->id)->firstOrFail();
        $this->assertSame('Outbound Ganjil', $tagihan->nama);
        $this->assertSame(75_000, $tagihan->nominal);
        $this->assertSame('2027-06-15', $tagihan->jatuh_tempo->toDateString());
        $this->assertSame($penagihan->id, $tagihan->penagihan_id);
        $this->assertSame(StatusTagihan::BelumDibayar, $tagihan->status);

        $log = LogAktivitas::query()->where('aksi', AksiLog::TagihanPenagihan->value)->firstOrFail();
        $this->assertSame([$ani->id => 'Ani', $budi->id => 'Budi'], $log->data_tambahan['murid']);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::TagihanPenagihan->value)->count());
    }

    public function test_penagihan_per_tingkat_dan_daftar_murid(): void
    {
        $ani = $this->muridDi($this->a1, 'Ani');
        $budi = $this->muridDi($this->a2, 'Budi');
        $cici = $this->muridDi($this->b1, 'Cici');

        $perTingkat = app(BuatPenagihan::class)->handle($this->bendahara, $this->isian([
            'sasaran' => BuatPenagihan::SASARAN_TINGKAT,
            'tingkat_id' => Tingkat::query()->where('kode', 'A')->value('id'),
        ]));
        $this->assertEqualsCanonicalizing([$ani->id, $budi->id], $perTingkat->tagihan()->pluck('murid_id')->all());
        $this->assertSame('Kelompok A (2026/2027)', $perTingkat->labelSasaran());

        $perMurid = app(BuatPenagihan::class)->handle($this->bendahara, $this->isian([
            'nama' => 'Buku',
            'sasaran' => BuatPenagihan::SASARAN_MURID,
            'murid_id' => [$cici->id, $ani->id],
        ]));
        $this->assertEqualsCanonicalizing([$cici->id, $ani->id], $perMurid->tagihan()->pluck('murid_id')->all());
        $this->assertSame('2 murid dipilih', $perMurid->labelSasaran());
    }

    public function test_daftar_murid_yang_berisi_murid_tidak_aktif_ditolak_seluruhnya(): void
    {
        $ani = $this->muridDi($this->a1, 'Ani');
        $keluar = $this->buatMurid(['nama_lengkap' => 'Dodi', 'status' => StatusMurid::Keluar, 'tanggal_keluar' => '2027-04-01']);

        $this->assertDitolak(fn () => app(BuatPenagihan::class)->handle($this->bendahara, $this->isian([
            'sasaran' => BuatPenagihan::SASARAN_MURID,
            'murid_id' => [$ani->id, $keluar->id],
        ])), 'murid_id');
        $this->assertSame(0, Penagihan::query()->count());
        $this->assertSame(0, Tagihan::query()->count());
    }

    public function test_kelas_tahun_lain_sasaran_kosong_dan_jenis_bulanan_ditolak(): void
    {
        $tahunLain = $this->buatTahun(2027);
        $kelasLain = $this->buatKelas($tahunLain, 'A1', 'A');

        $this->assertDitolak(fn () => app(BuatPenagihan::class)->handle($this->bendahara, $this->isian([
            'sasaran' => BuatPenagihan::SASARAN_KELAS, 'kelas_id' => [$kelasLain->id],
        ])), 'kelas_id');

        $this->assertDitolak(fn () => app(BuatPenagihan::class)->handle($this->bendahara, $this->isian([
            'sasaran' => BuatPenagihan::SASARAN_KELAS, 'kelas_id' => [$this->a1->id],
        ])), 'sasaran');

        $this->assertDitolak(fn () => app(BuatPenagihan::class)->handle($this->bendahara, $this->isian([
            'jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::Spp)->id, 'sasaran' => BuatPenagihan::SASARAN_KELAS, 'kelas_id' => [$this->a1->id],
        ])), 'jenis_tagihan_id');

        $this->assertSame(0, Penagihan::query()->count());
    }

    public function test_daftar_ulang_menagih_kelompok_a_dan_kelompok_b_tinggal_kelas(): void
    {
        $berikutnya = $this->buatTahun(2027);
        $b1Baru = $this->buatKelas($berikutnya, 'B1', 'B');
        $ani = $this->muridDi($this->a1, 'Ani');
        $budi = $this->muridDi($this->a2, 'Budi');
        $cici = $this->muridDi($this->b1, 'Cici');
        $dodi = $this->muridDi($this->b1, 'Dodi');
        RencanaKenaikan::query()->create(['murid_id' => $dodi->id, 'tahun_ajaran_id' => $berikutnya->id, 'hasil' => HasilKenaikan::TinggalKelas, 'kelas_tujuan_id' => $b1Baru->id]);
        RencanaKenaikan::query()->create(['murid_id' => $cici->id, 'tahun_ajaran_id' => $berikutnya->id, 'hasil' => HasilKenaikan::Lulus]);

        $penagihan = app(BuatPenagihan::class)->handle($this->bendahara, $this->isianDaftarUlang());

        $this->assertEqualsCanonicalizing([$ani->id, $budi->id, $dodi->id], $penagihan->tagihan()->pluck('murid_id')->all());
        $this->assertSame(800_000, $penagihan->nominal);
        $this->assertSame('daftar_ulang', $penagihan->sasaran['jenis']);
        $this->assertSame($berikutnya->id, $penagihan->sasaran['tahun_ajaran_id']);
    }

    public function test_daftar_ulang_ulang_hanya_menagih_yang_belum_ditagih(): void
    {
        $berikutnya = $this->buatTahun(2027);
        $b1Baru = $this->buatKelas($berikutnya, 'B1', 'B');
        $ani = $this->muridDi($this->a1, 'Ani');
        $cici = $this->muridDi($this->b1, 'Cici');
        app(BuatPenagihan::class)->handle($this->bendahara, $this->isianDaftarUlang());

        // Tidak ada yang baru, jadi ditolak.
        $this->assertDitolak(fn () => app(BuatPenagihan::class)->handle($this->bendahara, $this->isianDaftarUlang()), 'jenis_tagihan_id');

        // Cici kemudian ditetapkan tinggal kelas, dan tagihan Ani yang dibatalkan membuatnya ditagih lagi.
        RencanaKenaikan::query()->create(['murid_id' => $cici->id, 'tahun_ajaran_id' => $berikutnya->id, 'hasil' => HasilKenaikan::TinggalKelas, 'kelas_tujuan_id' => $b1Baru->id]);
        Tagihan::query()->where('murid_id', $ani->id)->update(['status' => StatusTagihan::Dibatalkan]);

        $kedua = app(BuatPenagihan::class)->handle($this->bendahara, $this->isianDaftarUlang());
        $this->assertEqualsCanonicalizing([$ani->id, $cici->id], $kedua->tagihan()->pluck('murid_id')->all());
    }

    public function test_daftar_ulang_ditolak_tanpa_tahun_berikutnya_atau_jatuh_tempo_setelah_tahun_baru_mulai(): void
    {
        $this->muridDi($this->a1, 'Ani');

        $this->assertDitolak(fn () => app(BuatPenagihan::class)->handle($this->bendahara, $this->isianDaftarUlang()), 'jenis_tagihan_id');

        $this->buatTahun(2027);
        $this->assertDitolak(fn () => app(BuatPenagihan::class)->handle($this->bendahara, $this->isianDaftarUlang(['jatuh_tempo' => '2027-07-12'])), 'jatuh_tempo');

        $this->assertSame(1, app(BuatPenagihan::class)->handle($this->bendahara, $this->isianDaftarUlang(['jatuh_tempo' => '2027-07-11']))->tagihan()->count());
    }

    public function test_daftar_ulang_satuan_menolak_murid_yang_sudah_ditagih(): void
    {
        $this->buatTahun(2027);
        $ani = $this->muridDi($this->a1, 'Ani');
        app(BuatPenagihan::class)->handle($this->bendahara, $this->isianDaftarUlang());

        $this->assertDitolak(fn () => app(BuatTagihan::class)->handle($this->bendahara, [
            'murid_id' => $ani->id,
            'jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::DaftarUlang)->id,
            'nama' => 'Daftar Ulang 2027/2028',
            'nominal' => 800000,
            'jatuh_tempo' => '2027-06-30',
        ]), 'murid_id');
    }

    public function test_hanya_pemegang_tagihan_kelola_yang_membuat_penagihan(): void
    {
        $this->muridDi($this->a1, 'Ani');

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Operator, PeranBawaan::Guru] as $peran) {
            try {
                app(BuatPenagihan::class)->handle(Akun::factory()->berperan($peran)->create(), $this->isian([
                    'sasaran' => BuatPenagihan::SASARAN_KELAS, 'kelas_id' => [$this->a1->id],
                ]));
                $this->fail("{$peran->nama()} seharusnya ditolak.");
            } catch (AuthorizationException) {
                // Ditolak sesuai izin.
            }
        }

        $this->assertSame(0, Penagihan::query()->count());
    }

    /**
     * Murid Aktif yang ditempatkan di kelas sejak awal tahun.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function muridDi(Kelas $kelas, string $nama, array $ubah = []): Murid
    {
        $murid = $this->buatMurid(['nama_lengkap' => $nama, ...$ubah]);
        $this->tempatkan($murid, $kelas, '2026-07-12');

        return $murid;
    }

    /**
     * Isian penagihan biaya kegiatan yang sah. `$ubah` menimpa sebagian isian.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isian(array $ubah = []): array
    {
        return array_merge([
            'jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::BiayaKegiatan)->id,
            'nama' => 'Outbound Ganjil',
            'nominal' => 75000,
            'jatuh_tempo' => '2027-06-15',
        ], $ubah);
    }

    /**
     * Isian penagihan Daftar ulang yang sah.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isianDaftarUlang(array $ubah = []): array
    {
        return array_merge([
            'jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::DaftarUlang)->id,
            'nama' => 'Daftar Ulang 2027/2028',
            'nominal' => 800000,
            'jatuh_tempo' => '2027-06-30',
        ], $ubah);
    }

    /**
     * Pekerjaan harus ditolak dengan pesan pada isian tertentu.
     */
    private function assertDitolak(callable $kerja, string $isian): void
    {
        try {
            $kerja();
            $this->fail("Seharusnya ditolak pada isian {$isian}.");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($isian, $e->errors());
        }
    }
}
