<?php

namespace Tests\Feature\Absensi;

use App\Actions\Absensi\CatatAbsenKartu;
use App\Actions\Absensi\SimpanPerangkatAbsen;
use App\Actions\Sistem\SimpanPeran;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Absensi\AbsenSaya;
use App\Filament\Pages\Sistem\Pengaturan as HalamanPengaturan;
use App\Filament\Resources\Absensi\PerangkatAbsen\Pages\ManagePerangkatAbsen;
use App\Filament\Resources\Sistem\Pegawai\Pages\DaftarPegawai;
use App\Livewire\Absensi\DaftarkanKartu;
use App\Models\Absensi\PerangkatAbsen;
use App\Models\Absensi\TitikAbsen;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Models\Sistem\Peran;
use App\Support\Absensi\PendaftaranKartu;
use App\Support\Pengaturan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\DataPegawaiUji;
use Tests\Support\DataPengaturanUji;
use Tests\Support\DataWilayahUji;
use Tests\TestCase;

/**
 * Tampilan absensi kartu NFC di panel staf (Task 13.2): tab Perangkat Absensi, jendela Daftarkan Kartu, kartu di daftar
 * Pegawai, pengaturan, dan halaman Absen Saya saat absen ponsel dimatikan.
 */
class AbsenKartuTampilanTest extends TestCase
{
    use DataPegawaiUji;
    use DataPengaturanUji;
    use DataWilayahUji;
    use RefreshDatabase;

    private Akun $admin;

    private TitikAbsen $titik;

    private Pegawai $pegawai;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-18 06:55:40');
        $this->admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->titik = TitikAbsen::query()->create(['nama' => 'Gerbang', 'lintang' => -6.3629569, 'bujur' => 107.378227, 'radius' => 20]);
        $guru = $this->buatPegawai('Ani Lestari');
        $this->pegawai = Pegawai::query()->create(['akun_id' => $guru->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Membuat akun perangkat beserta perangkatnya.
     */
    private function buatPerangkat(string $nama = 'HP Pintu Depan'): PerangkatAbsen
    {
        $peran = Peran::query()->where('nama', 'Layar Kartu')->first() ?? app(SimpanPeran::class)->handle($this->admin, null, 'Layar Kartu', ['absensi_pegawai.layar_kartu']);
        $akun = Akun::factory()->create(['nama' => $nama, 'wajib_absen' => false]);
        $akun->peran()->attach($peran->id);

        return app(SimpanPerangkatAbsen::class)->handle($this->admin, ['nama' => $nama, 'akun_id' => $akun->id, 'titik_absen_id' => $this->titik->id, 'aktif' => true]);
    }

    public function test_tab_perangkat_absensi_hanya_untuk_pemegang_izin_atur_dan_dapat_menambah(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());
        Livewire::test(ManagePerangkatAbsen::class)->assertForbidden();

        $peran = app(SimpanPeran::class)->handle($this->admin, null, 'Layar Kartu', ['absensi_pegawai.layar_kartu']);
        $akun = Akun::factory()->create(['nama' => 'HP Kelas', 'wajib_absen' => false]);
        $akun->peran()->attach($peran->id);

        $this->actingAs($this->admin);
        Livewire::test(ManagePerangkatAbsen::class)
            ->assertOk()
            ->callAction('create', ['nama' => 'HP Kelas A', 'akun_id' => $akun->id, 'titik_absen_id' => $this->titik->id, 'aktif' => true])
            ->assertHasNoFormErrors()
            ->assertSee('HP Kelas A');

        $this->assertSame(1, PerangkatAbsen::query()->count());
    }

    public function test_jendela_daftarkan_kartu_secara_manual_menyimpan_dan_menghapus_kartu(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());

        Livewire::test(DaftarkanKartu::class, ['pegawaiId' => $this->pegawai->id])
            ->set('manual', true)
            ->set('nomor', '04:A2:B3:C4:D5:E6')
            ->call('simpanManual')
            ->assertSet('keadaan', 'berhasil')
            ->assertSet('akhiran', 'D5E6')
            ->assertSee('Kartu terdaftar');

        $this->assertSame('04A2B3C4D5E6', $this->pegawai->fresh()->kartu_nfc);

        Livewire::test(DaftarkanKartu::class, ['pegawaiId' => $this->pegawai->id])
            ->call('hapusKartu')
            ->assertSee('Kartu dihapus');

        $this->assertNull($this->pegawai->fresh()->kartu_nfc);
    }

    public function test_jendela_daftarkan_kartu_menolak_nomor_tidak_sah_dan_peran_tanpa_izin(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());
        Livewire::test(DaftarkanKartu::class, ['pegawaiId' => $this->pegawai->id])
            ->set('manual', true)
            ->set('nomor', 'xyz')
            ->call('simpanManual')
            ->assertSet('keadaan', 'pilih')
            ->assertSee('Nomor kartu berisi 8 sampai 32 karakter');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());
        Livewire::test(DaftarkanKartu::class, ['pegawaiId' => $this->pegawai->id])->assertForbidden();
    }

    public function test_jendela_daftarkan_kartu_lewat_perangkat_menunggu_lalu_berhasil(): void
    {
        $perangkat = $this->buatPerangkat();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());

        Livewire::test(DaftarkanKartu::class, ['pegawaiId' => $this->pegawai->id])
            ->assertSee('Tidak ada HP absensi dengan layar terbuka');

        app(PendaftaranKartu::class)->denyut($perangkat);

        $komponen = Livewire::test(DaftarkanKartu::class, ['pegawaiId' => $this->pegawai->id])
            ->assertSee('Layar siap')
            ->assertSet('perangkatId', (string) $perangkat->id)
            ->call('mulai')
            ->assertSet('keadaan', 'menunggu')
            ->call('periksa')
            ->assertSet('keadaan', 'menunggu');

        $this->assertNotNull(app(PendaftaranKartu::class)->aktifUntuk($perangkat));

        app(CatatAbsenKartu::class)->handle($perangkat->akun->fresh(), '04:11:22:33:44:55:66');

        $komponen->call('periksa')->assertSet('keadaan', 'berhasil')->assertSee('Kartu terdaftar');
        $this->assertSame('04112233445566', $this->pegawai->fresh()->kartu_nfc);
    }

    public function test_jendela_daftarkan_kartu_dapat_dibatalkan(): void
    {
        $perangkat = $this->buatPerangkat();
        app(PendaftaranKartu::class)->denyut($perangkat);
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());

        Livewire::test(DaftarkanKartu::class, ['pegawaiId' => $this->pegawai->id])
            ->call('mulai')
            ->call('batalkan')
            ->assertSet('keadaan', 'pilih');

        $this->assertNull(app(PendaftaranKartu::class)->aktifUntuk($perangkat));
    }

    public function test_daftar_pegawai_menampilkan_kartu_ringkas_tanpa_nomor_utuh(): void
    {
        $this->pegawai->forceFill(['kartu_nfc' => '04A2B3C4D5E6F7'])->save();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());

        Livewire::test(DaftarPegawai::class)
            ->assertOk()
            ->assertSee('Terdaftar (…E6F7)')
            ->assertDontSee('04A2B3C4D5E6F7');
    }

    public function test_pengaturan_absensi_kartu_tersimpan(): void
    {
        $this->isiIdentitas();
        $this->actingAs($this->admin);

        Livewire::test(HalamanPengaturan::class)
            ->assertSee('Absen dari Ponsel Pribadi')
            ->fillForm([
                KunciPengaturan::AbsenPonselAktif->value => true,
                KunciPengaturan::JedaTapKartu->value => 45,
                KunciPengaturan::LamaProfilTap->value => 8,
            ])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $pembaca = app(Pengaturan::class);
        $this->assertTrue((bool) $pembaca->ambil(KunciPengaturan::AbsenPonselAktif));
        $this->assertSame(45, (int) $pembaca->ambil(KunciPengaturan::JedaTapKartu));
        $this->assertSame(8, (int) $pembaca->ambil(KunciPengaturan::LamaProfilTap));
    }

    public function test_pengaturan_menolak_jeda_dan_lama_profil_di_luar_batas(): void
    {
        $this->isiIdentitas();
        $this->actingAs($this->admin);

        Livewire::test(HalamanPengaturan::class)
            ->fillForm([KunciPengaturan::JedaTapKartu->value => 0, KunciPengaturan::LamaProfilTap->value => 31])
            ->call('simpan')
            ->assertHasFormErrors([KunciPengaturan::JedaTapKartu->value, KunciPengaturan::LamaProfilTap->value]);
    }

    public function test_absen_saya_menyembunyikan_tombol_saat_absen_ponsel_mati(): void
    {
        $this->actingAs(Akun::query()->findOrFail($this->pegawai->akun_id));

        $this->get(AbsenSaya::getUrl())
            ->assertOk()
            ->assertSee('Absen memakai kartu di HP absensi sekolah')
            ->assertDontSee("absen('masuk')", false);
    }
}
