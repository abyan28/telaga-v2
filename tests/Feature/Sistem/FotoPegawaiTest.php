<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\GantiFotoPegawai;
use App\Actions\Sistem\SimpanPegawai;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Sistem\Profil;
use App\Filament\Resources\Sistem\AkunStaf\Pages\ManageAkunStaf;
use App\Filament\Resources\Sistem\Pegawai\Pages\DaftarPegawai;
use App\Filament\Resources\Sistem\Pegawai\Pages\LihatPegawai;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\IsianPegawaiUji;
use Tests\TestCase;

/**
 * Foto pegawai yang privat dan username yang terkunci di Ubah akun (Task 12.9).
 */
class FotoPegawaiTest extends TestCase
{
    use RefreshDatabase;

    private Akun $operator;

    private Akun $guru;

    private Pegawai $pegawai;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $this->pegawai = app(SimpanPegawai::class)->handle($this->operator, $this->guru, IsianPegawaiUji::lengkap());
    }

    /**
     * Gambar tiruan untuk diunggah.
     */
    private function gambar(): UploadedFile
    {
        return UploadedFile::fake()->image('foto.jpg', 1200, 900);
    }

    public function test_pengelola_dan_pegawai_sendiri_dapat_mengganti_foto_dan_berkas_lama_dihapus(): void
    {
        $pertama = app(GantiFotoPegawai::class)->handle($this->operator, $this->pegawai, $this->gambar())->foto;
        Storage::disk('local')->assertExists($pertama);

        $kedua = app(GantiFotoPegawai::class)->handle($this->guru, $this->pegawai->fresh(), $this->gambar())->foto;
        Storage::disk('local')->assertExists($kedua);
        Storage::disk('local')->assertMissing($pertama);

        app(GantiFotoPegawai::class)->hapus($this->guru, $this->pegawai->fresh());
        $this->assertNull($this->pegawai->fresh()->foto);
        Storage::disk('local')->assertMissing($kedua);
    }

    public function test_akun_lain_tidak_dapat_mengganti_atau_membuka_foto_pegawai(): void
    {
        app(GantiFotoPegawai::class)->handle($this->operator, $this->pegawai, $this->gambar());
        $alamat = $this->pegawai->fresh()->urlFoto();
        $lain = Akun::factory()->berperan(PeranBawaan::Guru)->create();

        $this->actingAs($this->operator)->get($alamat)->assertOk();
        $this->actingAs($this->guru)->get($alamat)->assertOk();
        $this->actingAs($lain)->get($alamat)->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(GantiFotoPegawai::class)->handle($lain, $this->pegawai->fresh(), $this->gambar());
    }

    public function test_foto_dipasang_dari_halaman_pegawai_dan_dari_profil_sendiri(): void
    {
        $this->actingAs($this->operator);
        Livewire::test(LihatPegawai::class, ['record' => $this->pegawai->id])
            ->callAction('gantiFoto', ['foto' => $this->gambar()])
            ->assertHasNoFormErrors();
        $pertama = $this->pegawai->fresh()->foto;
        $this->assertNotNull($pertama);
        $this->get('/staf/pegawai/'.$this->pegawai->id)->assertOk()->assertSee('berkas/foto-pegawai', false);
        // Kolom Foto di tabel Pegawai tersembunyi secara bawaan (Task 14.22), jadi daftarnya tidak memuat fotonya.
        $this->get('/staf/pegawai')->assertOk()->assertDontSee('berkas/foto-pegawai', false);

        $this->actingAs($this->guru->fresh());
        Livewire::test(Profil::class)->callAction('gantiFoto', ['foto' => $this->gambar()])->assertHasNoFormErrors();
        $this->assertNotSame($pertama, $this->pegawai->fresh()->foto);
        $this->get('/staf/profil')->assertOk()->assertSee('berkas/foto-pegawai', false);
    }

    public function test_akun_tanpa_data_pegawai_tidak_melihat_aksi_foto(): void
    {
        $this->actingAs($this->operator);

        Livewire::test(Profil::class)->assertActionHidden('gantiFoto')->assertActionHidden('hapusFoto');
    }

    public function test_unduhan_daftar_pegawai_tidak_memuat_kolom_foto(): void
    {
        $this->actingAs($this->operator);

        $halaman = Livewire::test(DaftarPegawai::class)->callAction(TestAction::make('unduh')->table());

        $berkas = tempnam(sys_get_temp_dir(), 'unduh').'.xlsx';
        // @phpstan-ignore property.notFound (isi unduhan hanya tersedia lewat effects)
        file_put_contents($berkas, base64_decode($halaman->effects['download']['content']));
        $judul = IOFactory::load($berkas)->getActiveSheet()->toArray()[0];
        unlink($berkas);

        $this->assertContains('Nama', $judul);
        $this->assertNotContains('Foto', $judul);
    }

    public function test_username_tampil_terkunci_saat_admin_mengubah_akun_dan_tidak_ikut_tersimpan(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $username = $this->guru->username;
        $this->actingAs($admin);

        Livewire::test(ManageAkunStaf::class)
            ->mountAction(TestAction::make('edit')->table($this->guru))
            ->assertSchemaStateSet(['username' => $username])
            ->assertFormFieldIsDisabled('username')
            ->setActionData(['username' => 'diganti.admin'])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $this->assertSame($username, $this->guru->fresh()->username);
    }
}
