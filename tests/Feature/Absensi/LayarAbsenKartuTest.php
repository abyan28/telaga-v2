<?php

namespace Tests\Feature\Absensi;

use App\Actions\Absensi\MintaPendaftaranKartu;
use App\Actions\Absensi\SimpanPerangkatAbsen;
use App\Actions\Sistem\SimpanPeran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Absensi\LayarAbsenKartu;
use App\Filament\Pages\Beranda\Beranda;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Absensi\PerangkatAbsen;
use App\Models\Absensi\TitikAbsen;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Models\Sistem\Peran;
use App\Support\Absensi\PendaftaranKartu;
use App\Support\Absensi\RingkasanKehadiranHariIni;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\Support\DataPegawaiUji;
use Tests\TestCase;

/**
 * Layar Absen Kartu (Task 13.3): hak akses, tap lewat halaman, foto bertanda tangan, denyut, dan ringkasan.
 * Waktu uji: Rabu 18/08/2027 pukul 06.55.40.
 */
class LayarAbsenKartuTest extends TestCase
{
    use DataPegawaiUji;
    use RefreshDatabase;

    private Akun $admin;

    private Akun $guru;

    private Pegawai $pegawai;

    private PerangkatAbsen $perangkat;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-18 06:55:40');
        Storage::fake('local');
        $this->admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $titik = TitikAbsen::query()->create(['nama' => 'Gerbang', 'lintang' => -6.3629569, 'bujur' => 107.378227, 'radius' => 20]);
        $this->guru = $this->buatPegawai('Ani Lestari');
        $this->pegawai = Pegawai::query()->create(['akun_id' => $this->guru->id, 'jenis_kelamin' => 'P', 'jabatan' => 'Guru Kelas']);
        $this->pegawai->forceFill(['kartu_nfc' => '04A2B3C4D5E6F7'])->save();

        $peran = app(SimpanPeran::class)->handle($this->admin, null, 'Layar Kartu', ['absensi_pegawai.layar_kartu']);
        $akun = Akun::factory()->create(['nama' => 'HP Pintu Depan', 'wajib_absen' => false]);
        $akun->peran()->attach($peran->id);
        $this->perangkat = app(SimpanPerangkatAbsen::class)->handle($this->admin, ['nama' => 'HP Pintu Depan', 'akun_id' => $akun->id, 'titik_absen_id' => $titik->id, 'aktif' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_hanya_akun_perangkat_aktif_yang_dapat_membuka_layar(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(LayarAbsenKartu::class)->assertForbidden();

        $this->actingAs($this->guru);
        Livewire::test(LayarAbsenKartu::class)->assertForbidden();

        $this->actingAs($this->perangkat->akun);
        Livewire::test(LayarAbsenKartu::class)->assertOk()->assertSee('Mulai Membaca Kartu');

        $this->perangkat->update(['aktif' => false]);
        $this->actingAs($this->perangkat->akun->fresh());
        Livewire::test(LayarAbsenKartu::class)->assertForbidden();
    }

    public function test_beranda_mengalihkan_akun_perangkat_ke_layar_kartu(): void
    {
        $this->actingAs($this->perangkat->akun);

        Livewire::test(Beranda::class)->assertRedirect(LayarAbsenKartu::getUrl());

        $this->actingAs($this->admin);
        Livewire::test(Beranda::class)->assertOk()->assertNoRedirect();
    }

    public function test_tap_lewat_halaman_mengembalikan_hasil_dengan_foto_bertanda_tangan(): void
    {
        Storage::disk('local')->put('foto/pegawai/ani.jpg', 'isi-foto');
        $this->pegawai->forceFill(['foto' => 'foto/pegawai/ani.jpg'])->save();
        $this->actingAs($this->perangkat->akun);

        $hasil = (new LayarAbsenKartu)->catatKartu('04:A2:B3:C4:D5:E6:F7');

        $this->assertSame('masuk', $hasil['hasil']);
        $this->assertSame('Ani Lestari', $hasil['nama']);
        $this->assertSame('06.55', $hasil['jam']);
        $this->assertStringContainsString('signature=', $hasil['fotoUrl']);
        $this->assertSame(1, AbsensiPegawai::query()->count());

        $tolak = (new LayarAbsenKartu)->catatKartu('04:00:00:00:00:00:00');
        $this->assertSame('ditolak', $tolak['hasil']);
        $this->assertNull($tolak['nama']);
        $this->assertNull($tolak['fotoUrl']);
    }

    public function test_foto_hanya_untuk_akun_perangkat_lewat_alamat_bertanda_tangan(): void
    {
        Storage::disk('local')->put('foto/pegawai/ani.jpg', 'isi-foto');
        $this->pegawai->forceFill(['foto' => 'foto/pegawai/ani.jpg'])->save();
        $alamat = fn () => URL::temporarySignedRoute('absen-kartu.foto', now()->addSeconds(60), ['pegawai' => $this->pegawai->id]);

        $this->actingAs($this->perangkat->akun)->get($alamat())
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('Content-Disposition', 'inline; filename=foto-pegawai-'.$this->pegawai->id.'.jpg');
        $this->assertStringContainsString('no-store', (string) $this->get($alamat())->headers->get('Cache-Control'));

        // Tanpa tanda tangan, tanda tangan kedaluwarsa, atau akun biasa ditolak.
        $this->get(route('absen-kartu.foto', ['pegawai' => $this->pegawai->id]))->assertForbidden();
        $lama = $alamat();
        Carbon::setTestNow(now()->addSeconds(61));
        $this->get($lama)->assertForbidden();
        Carbon::setTestNow('2027-08-18 06:55:40');
        $this->actingAs($this->admin)->get($alamat())->assertForbidden();
        $this->actingAs($this->guru)->get($alamat())->assertForbidden();

        // Pegawai tanpa foto: 404.
        $tanpaFoto = Pegawai::query()->create(['nama' => 'Tanpa Foto']);
        $this->actingAs($this->perangkat->akun)->get(URL::temporarySignedRoute('absen-kartu.foto', now()->addSeconds(60), ['pegawai' => $tanpaFoto->id]))->assertNotFound();
    }

    public function test_status_mencatat_denyut_dan_menyampaikan_permintaan_pendaftaran(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $rekan = $this->buatPegawai('Budi Santoso');
        $pegawaiRekan = Pegawai::query()->create(['akun_id' => $rekan->id, 'jenis_kelamin' => 'L']);
        $this->actingAs($this->perangkat->akun);

        $this->assertFalse(app(PendaftaranKartu::class)->siap($this->perangkat));
        $status = (new LayarAbsenKartu)->status();
        $this->assertTrue(app(PendaftaranKartu::class)->siap($this->perangkat));
        $this->assertNull($status['pendaftaran']);
        $this->assertSame(5, $status['lamaProfil']);

        app(MintaPendaftaranKartu::class)->handle($operator, $pegawaiRekan, $this->perangkat);
        $status = (new LayarAbsenKartu)->status();

        $this->assertSame('Pak Budi', $status['pendaftaran']['nama']);
        $this->assertSame(90, $status['pendaftaran']['sisa']);
        $this->assertStringContainsString('Mode pendaftaran kartu', $status['pendaftaran']['suara']);
    }

    public function test_ringkasan_menghitung_yang_sudah_masuk_dan_mengecualikan_yang_berketerangan(): void
    {
        $this->assertSame(['sudah' => 0, 'dari' => 1], app(RingkasanKehadiranHariIni::class)->handle());

        $rekan = $this->buatPegawai('Budi Santoso');
        Pegawai::query()->create(['akun_id' => $rekan->id]);
        $sakit = JenisKetidakhadiran::query()->firstOrCreate(['nama' => 'Sakit'], ['urutan' => 1]);
        AbsensiPegawai::query()->create(['akun_id' => $rekan->id, 'tanggal' => '2027-08-18', 'jenis_ketidakhadiran_id' => $sakit->id]);
        AbsensiPegawai::query()->create(['akun_id' => $this->guru->id, 'tanggal' => '2027-08-18', 'jam_masuk' => '06:50:00']);

        $this->assertSame(['sudah' => 1, 'dari' => 1], app(RingkasanKehadiranHariIni::class)->handle());

        // Akun perangkat, akun tanpa pegawai, dan akun tidak wajib absen tidak dihitung.
        $this->buatPegawai('Tanpa Profil');
        $this->assertSame(1, app(RingkasanKehadiranHariIni::class)->handle()['dari']);

        $this->actingAs($this->perangkat->akun);
        $this->assertSame(['sudah' => 1, 'dari' => 1], (new LayarAbsenKartu)->ringkasan());
    }

    public function test_akun_perangkat_dapat_keluar_dari_layar_kartu(): void
    {
        $this->actingAs($this->perangkat->akun);

        $this->get(LayarAbsenKartu::getUrl())->assertOk()->assertSee('data-keluar', false)->assertSee('Ya, keluar');

        $this->post(route('logout'))->assertRedirect();
        $this->assertGuest();
    }

    public function test_menu_layar_kartu_tidak_tampil_untuk_peran_biasa(): void
    {
        foreach ([PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Guru] as $peran) {
            $this->actingAs(Akun::factory()->berperan($peran)->create());
            $this->get(LayarAbsenKartu::getUrl())->assertForbidden();
        }

        $this->actingAs($this->perangkat->akun)->get(LayarAbsenKartu::getUrl())->assertOk()->assertSee('data-layar-kartu', false)->assertSee('lak-logo', false);
        $this->assertTrue(Peran::query()->where('nama', 'Layar Kartu')->exists());
    }
}
