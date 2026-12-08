<?php

namespace Tests\Feature\Absensi;

use App\Actions\Absensi\AjukanKetidakhadiran;
use App\Actions\Absensi\ProsesPengajuanKetidakhadiran;
use App\Actions\Absensi\UbahPengajuanKetidakhadiran;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Absensi\PengajuanKetidakhadiran\Pages\ManagePengajuanKetidakhadiran;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Absensi\PengajuanKetidakhadiran;
use App\Models\Sistem\Akun;
use App\Notifications\Absensi\PengajuanKetidakhadiranBaru;
use App\Notifications\Absensi\PengajuanKetidakhadiranDiproses;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataPegawaiUji;
use Tests\TestCase;

/**
 * Pengajuan ketidakhadiran pegawai (spec 8.3, alur 10). Waktu uji: Jumat 20/08/2027 pukul 08.00.
 */
class PengajuanKetidakhadiranTest extends TestCase
{
    use DataPegawaiUji;
    use RefreshDatabase;

    private Akun $guru;

    private Akun $kepala;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-20 08:00:00');
        Storage::fake('local');
        Notification::fake();
        $this->guru = $this->buatPegawai('Bu Guru');
        $this->kepala = $this->buatPegawai('Kepala', PeranBawaan::KepalaRa);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function jenis(string $nama): int
    {
        return JenisKetidakhadiran::query()->where('nama', $nama)->firstOrFail()->id;
    }

    private function ajukan(string $mulai, string $selesai, string $jenis = 'Izin', ?Akun $akun = null, ?UploadedFile $bukti = null): PengajuanKetidakhadiran
    {
        return app(AjukanKetidakhadiran::class)->handle($akun ?? $this->guru, [
            'jenis_ketidakhadiran_id' => $this->jenis($jenis), 'tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai, 'keterangan' => 'keperluan keluarga',
        ], $bukti);
    }

    private function ditolak(callable $aksi): void
    {
        try {
            $aksi();
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException|AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }

    private function bukti(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\nsurat dokter\n%%EOF");
    }

    public function test_batas_tanggal_hari_kerja_dan_bertumpuk(): void
    {
        $this->ditolak(fn () => $this->ajukan('2027-08-12', '2027-08-12'));
        $this->ditolak(fn () => $this->ajukan('2027-08-23', '2027-08-20'));
        $this->ditolak(fn () => $this->ajukan('2027-08-21', '2027-08-22'));
        $this->ditolak(fn () => $this->ajukan('2027-08-23', '2029-08-23'));
        $this->assertSame(0, PengajuanKetidakhadiran::query()->count());

        $this->ajukan('2027-08-13', '2027-08-13');
        $this->ajukan('2027-08-23', '2027-08-27');
        $this->ditolak(fn () => $this->ajukan('2027-08-27', '2027-08-30'));
        $this->assertSame(2, PengajuanKetidakhadiran::query()->count());
        Notification::assertSentTo($this->kepala, PengajuanKetidakhadiranBaru::class);
        $this->assertSame(0, AbsensiPegawai::query()->count());

        $this->ditolak(fn () => $this->ajukan('2027-08-23', '2027-08-23', akun: Akun::factory()->berperan(PeranBawaan::Operator)->create()));
    }

    public function test_terima_mencatat_hari_kerja_dan_menimpa_absen(): void
    {
        AbsensiPegawai::query()->create(['akun_id' => $this->guru->id, 'tanggal' => '2027-08-19', 'jam_masuk' => '06:50:00', 'jam_masuk_resmi' => '07:00:00', 'jam_pulang_resmi' => '12:00:00']);
        $pengajuan = $this->ajukan('2027-08-19', '2027-08-23');

        $lama = app(ProsesPengajuanKetidakhadiran::class)->statusLama($pengajuan);
        $this->assertSame(['2027-08-19', '2027-08-20', '2027-08-23'], array_map(fn (array $h): string => $h['tanggal']->toDateString(), $lama));
        $this->assertStringContainsString('Hadir 06.50', (string) $lama[0]['status']);

        $this->ditolak(fn () => app(ProsesPengajuanKetidakhadiran::class)->terima($this->guru, $pengajuan));
        app(ProsesPengajuanKetidakhadiran::class)->terima($this->kepala, $pengajuan);

        $this->assertSame(StatusPengajuanIzin::Diterima, $pengajuan->fresh()->status);
        $this->assertSame(3, AbsensiPegawai::query()->where('pengajuan_ketidakhadiran_id', $pengajuan->id)->whereNull('jam_masuk')->count());
        Notification::assertSentTo($this->guru, PengajuanKetidakhadiranDiproses::class);
        $this->ditolak(fn () => app(ProsesPengajuanKetidakhadiran::class)->tolak($this->kepala, $pengajuan, 'x'));
    }

    public function test_sakit_panjang_wajib_bukti_sebelum_diterima(): void
    {
        $pendek = $this->ajukan('2027-08-20', '2027-08-24', 'Sakit');
        $this->assertFalse($pendek->wajibBukti(), 'Tiga hari kerja belum wajib.');

        $panjang = $this->ajukan('2027-08-25', '2027-08-30', 'Sakit');
        $this->assertTrue($panjang->wajibBukti());
        $this->ditolak(fn () => app(ProsesPengajuanKetidakhadiran::class)->terima($this->kepala, $panjang));

        $this->ditolak(fn () => app(UbahPengajuanKetidakhadiran::class)->unggahBukti($this->kepala, $panjang, $this->bukti()));
        app(UbahPengajuanKetidakhadiran::class)->unggahBukti($this->guru, $panjang, $this->bukti());
        Storage::disk('local')->assertExists((string) $panjang->fresh()->lampiran);

        app(ProsesPengajuanKetidakhadiran::class)->terima($this->kepala, $panjang);
        $this->assertSame(StatusPengajuanIzin::Diterima, $panjang->fresh()->status);

        $url = route('berkas', ['jenis' => 'lampiran-ketidakhadiran', 'id' => $panjang->id]);
        $this->actingAs($this->guru)->get($url)->assertOk();
        $this->actingAs($this->kepala)->get($url)->assertOk();
        $this->actingAs($this->buatPegawai('Guru Lain'))->get($url)->assertForbidden();
    }

    public function test_tolak_wajib_alasan_dan_batal_oleh_pemilik(): void
    {
        $pertama = $this->ajukan('2027-08-23', '2027-08-23');
        $this->ditolak(fn () => app(ProsesPengajuanKetidakhadiran::class)->tolak($this->kepala, $pertama, ' '));
        app(ProsesPengajuanKetidakhadiran::class)->tolak($this->kepala, $pertama, 'ada kegiatan');
        $this->assertSame('ada kegiatan', $pertama->fresh()->alasan_tolak);

        $kedua = $this->ajukan('2027-08-23', '2027-08-23');
        $this->ditolak(fn () => app(UbahPengajuanKetidakhadiran::class)->batalkan($this->kepala, $kedua));
        app(UbahPengajuanKetidakhadiran::class)->batalkan($this->guru, $kedua);
        $this->assertSame(StatusPengajuanIzin::Dibatalkan, $kedua->fresh()->status);
        $this->ditolak(fn () => app(ProsesPengajuanKetidakhadiran::class)->terima($this->kepala, $kedua));
    }

    public function test_pengajuan_pemroses_langsung_diterima(): void
    {
        $this->ditolak(fn () => $this->ajukan('2027-08-23', '2027-08-30', 'Sakit', $this->kepala));
        $this->assertSame(0, PengajuanKetidakhadiran::query()->count(), 'Tanpa bukti tidak tersimpan.');

        $pengajuan = $this->ajukan('2027-08-23', '2027-08-30', 'Sakit', $this->kepala, $this->bukti());

        $this->assertSame(StatusPengajuanIzin::Diterima, $pengajuan->status);
        $this->assertSame($this->kepala->id, $pengajuan->diproses_oleh_id);
        $this->assertSame(6, AbsensiPegawai::query()->where('akun_id', $this->kepala->id)->count());
        Notification::assertNothingSent();
    }

    public function test_halaman_membatasi_data_dan_aksi(): void
    {
        $lain = $this->buatPegawai('Guru Lain');
        $milik = $this->ajukan('2027-08-23', '2027-08-23');
        $punyaLain = $this->ajukan('2027-08-24', '2027-08-24', akun: $lain);

        $this->actingAs($this->guru);
        Livewire::test(ManagePengajuanKetidakhadiran::class)
            ->assertCanSeeTableRecords([$milik])->assertCanNotSeeTableRecords([$punyaLain])
            ->assertActionHidden(TestAction::make('terima')->table($milik))
            ->assertActionVisible(TestAction::make('batalkan')->table($milik))
            ->callAction('ajukan', ['jenis_ketidakhadiran_id' => $this->jenis('Izin'), 'tanggal_mulai' => '2027-08-25', 'tanggal_selesai' => '2027-08-25', 'keterangan' => 'acara'])
            ->assertHasNoActionErrors();
        $this->assertSame(2, PengajuanKetidakhadiran::query()->where('akun_id', $this->guru->id)->count());

        $this->actingAs($this->kepala);
        Livewire::test(ManagePengajuanKetidakhadiran::class)
            ->assertCanSeeTableRecords([$milik, $punyaLain])
            ->assertActionHidden(TestAction::make('batalkan')->table($milik))
            ->callAction(TestAction::make('terima')->table($punyaLain));
        $this->assertSame(StatusPengajuanIzin::Diterima, $punyaLain->fresh()->status);

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());
        Livewire::test(ManagePengajuanKetidakhadiran::class)->assertForbidden();
    }
}
