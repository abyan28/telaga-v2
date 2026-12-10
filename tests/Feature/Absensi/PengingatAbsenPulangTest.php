<?php

namespace Tests\Feature\Absensi;

use App\Actions\Absensi\IngatkanAbsenPulang;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Sistem\Akun;
use App\Notifications\Absensi\LupaAbsenPulang;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Tests\Support\DataPegawaiUji;
use Tests\TestCase;

/**
 * Pengingat absen pulang pegawai (spec 11.9, alur 10 Koreksi dan alur 12). Jam pulang resmi uji 12.00.
 */
class PengingatAbsenPulangTest extends TestCase
{
    use DataPegawaiUji;
    use RefreshDatabase;

    private Akun $guru;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = $this->buatPegawai('Bu Guru');
    }

    /**
     * Membuat catatan absensi hari uji (Jumat 20/08/2027) dengan jam pulang resmi 12.00.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function catatan(Akun $akun, array $ubah = []): AbsensiPegawai
    {
        return AbsensiPegawai::query()->create($ubah + [
            'akun_id' => $akun->id,
            'tanggal' => '2027-08-20',
            'jam_masuk' => '06:55:00',
            'jam_masuk_resmi' => '07:00:00',
            'jam_pulang_resmi' => '12:00:00',
        ]);
    }

    private function ingatkan(string $jam): int
    {
        Carbon::setTestNow("2027-08-20 {$jam}");

        return app(IngatkanAbsenPulang::class)->handle();
    }

    private function jumlah(Akun $akun): int
    {
        return $akun->notifications()->where('type', LupaAbsenPulang::class)->count();
    }

    public function test_pegawai_yang_belum_pulang_diingatkan_satu_jam_setelah_jam_pulang(): void
    {
        $this->catatan($this->guru);

        $this->assertSame(0, $this->ingatkan('12:59:00'));
        $this->assertSame(1, $this->ingatkan('13:00:00'));

        $isi = DatabaseNotification::query()->sole()->data;
        $this->assertSame('Anda belum absen pulang', $isi['title']);
        $this->assertStringContainsString('pukul 12.00', $isi['body']);
        $this->assertStringEndsWith('/staf/absen-saya', (string) $isi['url']);
    }

    public function test_tidak_terkirim_dua_kali_di_hari_yang_sama(): void
    {
        $this->catatan($this->guru);

        $this->ingatkan('13:00:00');
        $this->assertSame(0, $this->ingatkan('13:15:00'));
        $this->assertSame(0, $this->ingatkan('18:00:00'));

        $this->assertSame(1, $this->jumlah($this->guru));
    }

    public function test_pegawai_yang_sudah_pulang_tidak_diingatkan(): void
    {
        $this->catatan($this->guru, ['jam_pulang' => '12:05:00']);

        $this->assertSame(0, $this->ingatkan('14:00:00'));
        $this->assertSame(0, $this->jumlah($this->guru));
    }

    public function test_pegawai_yang_belum_absen_masuk_atau_tercatat_tidak_hadir_tidak_diingatkan(): void
    {
        $tanpaCatatan = $this->buatPegawai('Tanpa Catatan');
        $izin = $this->buatPegawai('Sedang Izin');
        $this->catatan($izin, ['jam_masuk' => null, 'jam_masuk_resmi' => null, 'jam_pulang_resmi' => null, 'jenis_ketidakhadiran_id' => JenisKetidakhadiran::query()->where('nama', 'Izin')->firstOrFail()->id]);

        $this->assertSame(0, $this->ingatkan('14:00:00'));
        $this->assertSame(0, $this->jumlah($tanpaCatatan));
        $this->assertSame(0, $this->jumlah($izin));
    }

    public function test_catatan_hari_lain_tidak_diingatkan(): void
    {
        $this->catatan($this->guru, ['tanggal' => '2027-08-19']);

        $this->assertSame(0, $this->ingatkan('14:00:00'));
    }

    public function test_akun_nonaktif_tidak_diingatkan(): void
    {
        $this->catatan($this->guru);
        $this->guru->forceFill(['status' => Akun::STATUS_NONAKTIF])->save();

        $this->assertSame(0, $this->ingatkan('14:00:00'));
    }

    public function test_mengikuti_jam_pulang_resmi_masing_masing_catatan(): void
    {
        $sore = $this->buatPegawai('Pegawai Sore');
        $this->catatan($this->guru);
        $this->catatan($sore, ['jam_pulang_resmi' => '15:00:00']);

        $this->assertSame(1, $this->ingatkan('13:30:00'));
        $this->assertSame(1, $this->ingatkan('16:00:00'));
        $this->assertSame(1, $this->jumlah($this->guru));
        $this->assertSame(1, $this->jumlah($sore));
    }

    public function test_pengingat_tidak_mengubah_absensi(): void
    {
        $catatan = $this->catatan($this->guru);

        $this->ingatkan('13:00:00');

        $this->assertNull($catatan->fresh()->jam_pulang);
    }

    public function test_perintah_terjadwal_setiap_15_menit(): void
    {
        $perintah = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'telaga:ingatkan-absen-pulang'));

        $this->assertNotNull($perintah);
        $this->assertSame('*/15 * * * *', $perintah->expression);

        $this->catatan($this->guru);
        Carbon::setTestNow('2027-08-20 13:00:00');
        $this->artisan('telaga:ingatkan-absen-pulang')->expectsOutput('Pengingat absen pulang terkirim ke 1 pegawai.')->assertExitCode(0);
    }
}
