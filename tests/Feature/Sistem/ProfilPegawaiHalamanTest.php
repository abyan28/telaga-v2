<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\SimpanProfilPegawai;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Sistem\AkunStaf\Pages\ManageAkunStaf;
use App\Filament\Resources\Sistem\ProfilPegawai\Pages\ManageProfilPegawai;
use App\Models\Sistem\Akun;
use App\Models\Sistem\ProfilPegawai;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Halaman Profil Pegawai di panel staf, aksi Lengkapi Profil di Manajemen Akun, dan data kepegawaian di halaman Profil (spec 4A.5).
 */
class ProfilPegawaiHalamanTest extends TestCase
{
    use RefreshDatabase;

    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    public function test_daftar_memuat_akun_staf_dengan_jabatan_dan_tanpa_akun_wali(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Siti']);
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Pak Budi']);
        app(SimpanProfilPegawai::class)->handle($operator, $guru, ['jabatan' => 'Guru Kelompok A']);

        Livewire::test(ManageProfilPegawai::class)
            ->assertCanSeeTableRecords([$guru, $operator])
            ->assertCanNotSeeTableRecords([$wali])
            ->assertSee('Guru Kelompok A');
    }

    public function test_saringan_profil_belum_diisi(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);
        $sudah = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $belum = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        app(SimpanProfilPegawai::class)->handle($operator, $sudah, ['jabatan' => 'Guru']);

        Livewire::test(ManageProfilPegawai::class)
            ->filterTable('profil_ada', false)
            ->assertCanSeeTableRecords([$belum])
            ->assertCanNotSeeTableRecords([$sudah]);
    }

    public function test_lengkapi_profil_membuat_profil_dari_baris_akun(): void
    {
        $this->sebagai(PeranBawaan::Operator);
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Siti']);

        Livewire::test(ManageProfilPegawai::class)
            ->assertActionVisible(TestAction::make('profil')->table($guru))
            ->callAction(TestAction::make('profil')->table($guru), ['jabatan' => 'Guru Kelompok B', 'nik' => '3215010101800001', 'status_kepegawaian' => 'gty'])
            ->assertHasNoFormErrors();

        $profil = ProfilPegawai::query()->where('akun_id', $guru->id)->sole();
        $this->assertSame('Guru Kelompok B', $profil->jabatan);
        $this->assertSame('3215010101800001', $profil->nik);
    }

    public function test_aksi_profil_mengisi_formulir_dari_profil_yang_ada(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        app(SimpanProfilPegawai::class)->handle($operator, $guru, ['jabatan' => 'Guru', 'nip' => '12345']);

        Livewire::test(ManageProfilPegawai::class)
            ->mountAction(TestAction::make('profil')->table($guru))
            ->assertSchemaStateSet(['jabatan' => 'Guru', 'nip' => '12345']);
    }

    public function test_nik_salah_menampilkan_pesan_dan_profil_tidak_tersimpan(): void
    {
        $this->sebagai(PeranBawaan::Operator);
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();

        Livewire::test(ManageProfilPegawai::class)
            ->callAction(TestAction::make('profil')->table($guru), ['nik' => '123'])
            ->assertNotified('Tidak dapat diproses');

        $this->assertSame(0, ProfilPegawai::query()->count());
    }

    public function test_lengkapi_profil_juga_ada_di_manajemen_akun_untuk_admin(): void
    {
        $this->sebagai(PeranBawaan::Admin);
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();

        Livewire::test(ManageAkunStaf::class)
            ->assertActionVisible(TestAction::make('profil')->table($guru))
            ->callAction(TestAction::make('profil')->table($guru), ['jabatan' => 'Kepala RA']);

        $this->assertSame('Kepala RA', $guru->fresh()->profilPegawai->jabatan);
    }

    public function test_pegawai_hanya_melihat_data_kepegawaiannya_di_halaman_profil(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        app(SimpanProfilPegawai::class)->handle($operator, $guru, ['jabatan' => 'Guru Kelompok B', 'nip' => '198001012005012001', 'nik' => '3215010101800001', 'nuptk' => '1234567890123456']);

        $this->actingAs($guru)->get('/staf/profil')
            ->assertOk()
            ->assertSee('Data Kepegawaian')
            ->assertSee('Guru Kelompok B')
            ->assertSee('198001012005012001')
            ->assertDontSee('3215010101800001')
            ->assertDontSee('1234567890123456');
    }

    public function test_halaman_profil_tanpa_profil_pegawai_tidak_menampilkan_bagian_kepegawaian(): void
    {
        $this->sebagai(PeranBawaan::Guru);

        $this->get('/staf/profil')->assertOk()->assertDontSee('Data Kepegawaian');
    }
}
