<?php

namespace Tests\Feature\Ppdb;

use App\Actions\Ppdb\BeriPengecualianTunggakan;
use App\Actions\Ppdb\KirimPendaftaran;
use App\Actions\Ppdb\SimpanFormulirPendaftaran;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Pegawai;
use App\Notifications\Ppdb\PengecualianTunggakanDiberikan;
use App\Support\Ppdb\TunggakanPendaftar;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Pemblokiran kiriman pertama formulir PPDB bagi wali yang menunggak dan pengecualiannya (spec 11.14 bagian C).
 */
class TunggakanPendaftarTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private PeriodePpdb $periode;

    private Akun $wali;

    private Murid $kakak;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-05 09:00:00');
        Storage::fake('local');
        Notification::fake();

        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->periode = $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);
        $this->buatWilayahUji();

        $this->wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->kakak = Murid::factory()->create(['nama_lengkap' => 'Kakak Rahasia']);
        $this->wali->anak()->attach($this->kakak->id);
    }

    /**
     * Formulir lengkap milik wali uji, siap dikirim.
     */
    private function formulir(?Akun $wali = null): Pendaftaran
    {
        $wali ??= $this->wali;
        $pendaftaran = app(SimpanFormulirPendaftaran::class)->handle($wali, $this->isianFormulirLengkap());
        $this->unggahSemuaDokumen($pendaftaran);

        return $pendaftaran->refresh();
    }

    /**
     * Tunggakan anak: tagihan Rp50.000 yang jatuh tempo bulan lalu.
     */
    private function menunggak(?Murid $murid = null, string $jatuhTempo = '2026-09-30'): void
    {
        $this->buatTagihanUji($murid ?? $this->kakak, KodeJenisTagihan::BiayaKegiatan, ['nominal' => 50_000, 'jatuh_tempo' => $jatuhTempo]);
    }

    /**
     * Mengirim formulir dan mengembalikan pesan galat `formulir`, atau null jika berhasil.
     */
    private function kirim(Pendaftaran $pendaftaran, ?Akun $pelaku = null): ?string
    {
        try {
            app(KirimPendaftaran::class)->handle($pelaku ?? $this->wali, $pendaftaran->refresh());

            return null;
        } catch (ValidationException $e) {
            return $e->errors()['formulir'][0] ?? implode(' ', array_merge(...array_values($e->errors())));
        }
    }

    public function test_wali_menunggak_ditolak_saat_kiriman_pertama_tanpa_nama_anak(): void
    {
        $this->menunggak();
        $pendaftaran = $this->formulir();

        $pesan = $this->kirim($pendaftaran);

        $this->assertSame('Formulir belum dapat dikirim karena masih ada tunggakan sebesar Rp50.000. Silakan hubungi Bendahara sekolah.', $pesan);
        $this->assertStringNotContainsString('Kakak Rahasia', (string) $pesan);
        $this->assertSame(StatusPendaftaran::Draf, $pendaftaran->fresh()->status);

        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->assertNotNull($this->kirim($pendaftaran, $operator), 'Operator atas nama wali juga diblokir.');
    }

    public function test_tagihan_yang_belum_jatuh_tempo_tidak_memblokir(): void
    {
        $this->menunggak(jatuhTempo: '2026-10-31');

        $this->assertNull($this->kirim($this->formulir()));
    }

    public function test_tunggakan_anak_lulus_ikut_dihitung_dan_tunggakan_anak_wali_lain_tidak(): void
    {
        $lulus = Murid::factory()->sudahKeluar(StatusMurid::Lulus, '2026-06-30')->create();
        $this->wali->anak()->attach($lulus->id);
        $this->menunggak($lulus);
        $this->menunggak();

        // Satu murid satu akun wali (Task 14.13): wali lain hanya menanggung anaknya sendiri.
        $waliLain = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $anakLain = Murid::factory()->create();
        $waliLain->anak()->attach($anakLain->id);
        $this->menunggak($anakLain);

        $this->assertSame(100_000, TunggakanPendaftar::jumlah($this->wali));
        $this->assertSame(50_000, TunggakanPendaftar::jumlah($waliLain));
    }

    public function test_akun_pegawai_tidak_diblokir(): void
    {
        $this->menunggak();
        Pegawai::query()->create(['nama' => 'Guru yang juga wali', 'akun_id' => $this->wali->id]);

        $this->assertNull($this->kirim($this->formulir()));
    }

    public function test_kirim_ulang_dan_peralihan_tidak_diperiksa(): void
    {
        $pendaftaran = $this->formulir();
        $this->assertNull($this->kirim($pendaftaran));

        $this->menunggak();
        $pendaftaran->update(['status' => StatusPendaftaran::PerluPerbaikan]);
        $this->assertNull($this->kirim($pendaftaran), 'Kirim ulang setelah perbaikan tidak diblokir.');

        $peralihan = $this->buatPendaftaran($this->periode, StatusPendaftaran::Draf, JenisPendaftaran::Peralihan, $this->wali);
        $this->assertNotNull(TunggakanPendaftar::pesan($this->wali, $this->periode), 'Wali uji masih menunggak.');
        $this->assertNotSame(
            'Formulir belum dapat dikirim karena masih ada tunggakan sebesar Rp50.000. Silakan hubungi Bendahara sekolah.',
            $this->kirim($peralihan),
            'Peralihan tidak diperiksa tunggakannya.',
        );
    }

    public function test_pengecualian_membuka_kiriman_hanya_untuk_pemegang_izin_dan_periode_dibuka(): void
    {
        $this->menunggak();
        $pendaftaran = $this->formulir();
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        foreach ([PeranBawaan::Guru, PeranBawaan::Wali] as $peran) {
            try {
                app(BeriPengecualianTunggakan::class)->handle(Akun::factory()->berperan($peran)->create(), $this->wali, 'Disetujui Kepala RA.');
                $this->fail("{$peran->nama()} seharusnya ditolak.");
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        try {
            app(BeriPengecualianTunggakan::class)->handle($operator, $this->wali, '');
            $this->fail('Alasan wajib.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // Task 12.16: Bendahara ikut boleh memberi izin.
        app(BeriPengecualianTunggakan::class)->handle(Akun::factory()->berperan(PeranBawaan::Bendahara)->create(), $this->wali, 'Disetujui Kepala RA.');

        Notification::assertSentTo($this->wali, PengecualianTunggakanDiberikan::class);
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::PpdbPengecualianTunggakan->value)->exists());
        $this->assertNull($this->kirim($pendaftaran));

        $this->periode->update(['status' => StatusPeriodePpdb::Ditutup]);
        $waliLain = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $anakLain = Murid::factory()->create();
        $waliLain->anak()->attach($anakLain->id);
        $this->menunggak($anakLain);

        try {
            app(BeriPengecualianTunggakan::class)->handle($operator, $waliLain, 'Periode sudah ditutup.');
            $this->fail('Tanpa periode Dibuka seharusnya ditolak.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
    }
}
