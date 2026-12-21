<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\SimpanPegawai;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Sistem\AkunStaf\Pages\ManageAkunStaf;
use App\Filament\Resources\Sistem\Pegawai\Pages\DaftarPegawai;
use App\Filament\Resources\Sistem\Pegawai\Pages\LihatPegawai;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Models\Sistem\Peran;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\IsianPegawaiUji;
use Tests\TestCase;

/**
 * Halaman Pegawai di panel staf (daftar, jendela tambah dan ubah, hubungkan dan buat akun, halaman rincian), aksi
 * Lengkapi Profil di Manajemen Akun, dan data kepegawaian di halaman Profil (Task 11.12, spec 4A.5).
 */
class PegawaiHalamanTest extends TestCase
{
    use RefreshDatabase;

    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    public function test_daftar_memuat_pegawai_berakun_dan_tanpa_akun_tetapi_bukan_akun_wali(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Siti']);
        Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Pak Budi']);
        $berakun = app(SimpanPegawai::class)->handle($operator, $guru, IsianPegawaiUji::lengkap(['jabatan' => 'Guru Kelompok A']));
        $penjaga = app(SimpanPegawai::class)->handle($operator, null, IsianPegawaiUji::lengkap(['fungsi' => 'tendik', 'nama' => 'Pak Penjaga', 'jabatan' => 'Penjaga Sekolah']));

        Livewire::test(DaftarPegawai::class)
            ->assertCanSeeTableRecords([$berakun, $penjaga])
            ->assertSee('Guru Kelompok A')
            ->assertSee('Tanpa akun')
            ->assertDontSee('Pak Budi');
    }

    public function test_saringan_akun_memisahkan_pegawai_tanpa_akun(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);
        $berakun = app(SimpanPegawai::class)->handle($operator, Akun::factory()->berperan(PeranBawaan::Guru)->create(), IsianPegawaiUji::lengkap(['jabatan' => 'Guru']));
        $penjaga = app(SimpanPegawai::class)->handle($operator, null, IsianPegawaiUji::lengkap(['nama' => 'Pak Penjaga', 'fungsi' => 'tendik']));

        Livewire::test(DaftarPegawai::class)
            ->filterTable('akun_ada', false)
            ->assertCanSeeTableRecords([$penjaga])
            ->assertCanNotSeeTableRecords([$berakun])
            ->filterTable('akun_ada', true)
            ->assertCanSeeTableRecords([$berakun])
            ->assertCanNotSeeTableRecords([$penjaga]);
    }

    public function test_tambah_pegawai_tanpa_akun_dari_tombol_di_daftar(): void
    {
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(DaftarPegawai::class)
            ->assertActionVisible('create')
            ->callAction('create', IsianPegawaiUji::lengkap(['fungsi' => 'tendik', 'nama' => 'Pak Penjaga', 'jabatan' => 'Penjaga Sekolah', 'nik' => '3215010101800001']))
            ->assertHasNoFormErrors();

        $pegawai = Pegawai::query()->sole();
        $this->assertNull($pegawai->akun_id);
        $this->assertSame('Pak Penjaga', $pegawai->nama);
        $this->assertSame('081234567890', $pegawai->no_hp);
    }

    public function test_tambah_pegawai_gagal_bila_nik_bukan_16_angka_atau_sudah_dipakai(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);
        app(SimpanPegawai::class)->handle($operator, null, IsianPegawaiUji::lengkap(['fungsi' => 'tendik', 'nama' => 'Sudah Ada', 'nik' => '3215010101800001']));

        foreach (['123', '3215010101800001'] as $nik) {
            Livewire::test(DaftarPegawai::class)
                ->callAction('create', IsianPegawaiUji::lengkap(['fungsi' => 'tendik', 'nama' => 'Orang Baru', 'nik' => $nik]))
                ->assertNotified('Tidak dapat diproses');
        }

        $this->assertSame(1, Pegawai::query()->count());
    }

    public function test_tambah_pegawai_tanpa_nama_ditolak_di_formulir(): void
    {
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(DaftarPegawai::class)
            ->callAction('create', ['jabatan' => 'Penjaga'])
            ->assertHasFormErrors(['nama' => 'required']);

        $this->assertSame(0, Pegawai::query()->count());
    }

    public function test_ubah_pegawai_mengisi_formulir_dan_menyimpan_nama_baru_ke_akun(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Siti']);
        $pegawai = app(SimpanPegawai::class)->handle($operator, $guru, IsianPegawaiUji::lengkap(['jabatan' => 'Guru', 'gelar' => 'S.Pd']));

        Livewire::test(DaftarPegawai::class)
            ->mountAction(TestAction::make('edit')->table($pegawai))
            ->assertSchemaStateSet(['nama' => 'Bu Siti', 'jabatan' => 'Guru', 'gelar' => 'S.Pd', 'fungsi' => 'guru', 'wajib_absen' => true])
            ->assertFormFieldDisabled('fungsi');

        Livewire::test(DaftarPegawai::class)
            ->callAction(TestAction::make('edit')->table($pegawai), ['nama' => 'Bu Siti Rahma', 'jabatan' => 'Wali Kelas'])
            ->assertHasNoFormErrors();

        $this->assertSame('Bu Siti Rahma', $pegawai->fresh()->nama);
        $this->assertSame('Wali Kelas', $pegawai->fresh()->jabatan);
        $this->assertSame('Bu Siti Rahma', $guru->fresh()->nama);
    }

    public function test_hubungkan_akun_dari_baris_pegawai_menolak_akun_yang_sudah_terhubung_ke_pegawai_lain(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);
        $penjaga = app(SimpanPegawai::class)->handle($operator, null, IsianPegawaiUji::lengkap(['nama' => 'Pak Penjaga', 'fungsi' => 'tendik']));
        $bebas = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Akun Bebas']);
        $terpakai = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        app(SimpanPegawai::class)->handle($operator, $terpakai, IsianPegawaiUji::lengkap(['jabatan' => 'Guru']));

        Livewire::test(DaftarPegawai::class)
            ->assertActionVisible(TestAction::make('hubungkan')->table($penjaga))
            ->callAction(TestAction::make('hubungkan')->table($penjaga), ['akun_id' => $terpakai->id])
            ->assertNotified('Tidak dapat diproses');

        $this->assertNull($penjaga->fresh()->akun_id);

        Livewire::test(DaftarPegawai::class)
            ->callAction(TestAction::make('hubungkan')->table($penjaga), ['akun_id' => $bebas->id])
            ->assertHasNoFormErrors();

        $this->assertSame($bebas->id, $penjaga->fresh()->akun_id);
        $this->assertSame('Pak Penjaga', $bebas->fresh()->nama);
    }

    public function test_hubungkan_dan_buat_akun_tidak_tampil_pada_pegawai_yang_sudah_berakun(): void
    {
        $admin = $this->sebagai(PeranBawaan::Admin);
        $berakun = app(SimpanPegawai::class)->handle($admin, Akun::factory()->berperan(PeranBawaan::Guru)->create(), IsianPegawaiUji::lengkap(['jabatan' => 'Guru']));

        Livewire::test(DaftarPegawai::class)
            ->assertActionHidden(TestAction::make('hubungkan')->table($berakun))
            ->assertActionHidden(TestAction::make('buatAkun')->table($berakun));
    }

    public function test_admin_membuat_akun_dari_baris_pegawai_tetapi_operator_tidak_melihat_tombolnya(): void
    {
        $admin = $this->sebagai(PeranBawaan::Admin);
        $penjaga = app(SimpanPegawai::class)->handle($admin, null, IsianPegawaiUji::lengkap(['nama' => 'Pak Penjaga', 'fungsi' => 'tendik']));

        Livewire::test(DaftarPegawai::class)
            ->assertActionVisible(TestAction::make('buatAkun')->table($penjaga))
            ->callAction(TestAction::make('buatAkun')->table($penjaga), ['email' => 'penjaga@contoh.test', 'peran' => [Peran::bawaan(PeranBawaan::Operator)->id]])
            ->assertHasNoFormErrors();

        $akun = Akun::query()->where('email', 'penjaga@contoh.test')->sole();
        $this->assertSame('Pak Penjaga', $akun->nama);
        $this->assertSame($akun->id, $penjaga->fresh()->akun_id);

        $this->sebagai(PeranBawaan::Operator);
        $lain = app(SimpanPegawai::class)->handle($admin, null, IsianPegawaiUji::lengkap(['nama' => 'Pak Lain', 'fungsi' => 'tendik']));

        Livewire::test(DaftarPegawai::class)
            ->assertActionHidden(TestAction::make('buatAkun')->table($lain))
            ->assertActionVisible(TestAction::make('hubungkan')->table($lain));
    }

    public function test_halaman_rincian_menampilkan_kepala_dan_tab_untuk_pegawai_berakun(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Siti', 'email' => 'siti@contoh.test', 'status' => Akun::STATUS_BELUM_AKTIF]);
        $pegawai = app(SimpanPegawai::class)->handle($operator, $guru, IsianPegawaiUji::lengkap([
            'jabatan' => 'Guru Kelompok B', 'gelar' => 'S.Pd', 'nik' => '3215010101800001', 'status_kepegawaian' => 'gty',
        ]));

        $this->get("/staf/pegawai/{$pegawai->id}")
            ->assertOk()
            ->assertSee('Bu Siti, S.Pd')
            ->assertSee('Guru Kelompok B')
            ->assertDontSee('NIP ')
            ->assertSee('Ringkasan')
            ->assertSee('Identitas')
            ->assertSee('Akun dan Absensi')
            ->assertSee('3215010101800001')
            ->assertSee('siti@contoh.test')
            ->assertSee('Belum aktif');
    }

    public function test_halaman_rincian_pegawai_tanpa_akun_menawarkan_hubungkan_akun(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);
        $penjaga = app(SimpanPegawai::class)->handle($operator, null, IsianPegawaiUji::lengkap(['fungsi' => 'tendik', 'nama' => 'Pak Penjaga', 'jabatan' => 'Penjaga Sekolah']));
        $bebas = Akun::factory()->berperan(PeranBawaan::Guru)->create();

        $this->get("/staf/pegawai/{$penjaga->id}")
            ->assertOk()
            ->assertSee('Tanpa akun')
            ->assertSee('Pegawai ini belum punya akun masuk');

        Livewire::test(LihatPegawai::class, ['record' => $penjaga->id])
            ->assertActionVisible('hubungkan')
            ->assertActionHidden('buatAkun')
            ->callAction('hubungkan', ['akun_id' => $bebas->id])
            ->assertHasNoFormErrors();

        $this->assertSame($bebas->id, $penjaga->fresh()->akun_id);
    }

    public function test_ubah_dari_halaman_rincian_menyimpan_data(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);
        $pegawai = app(SimpanPegawai::class)->handle($operator, null, IsianPegawaiUji::lengkap(['nama' => 'Pak Penjaga', 'fungsi' => 'tendik']));

        Livewire::test(LihatPegawai::class, ['record' => $pegawai->id])
            ->callAction('edit', ['nama' => 'Pak Penjaga Utama', 'jabatan' => 'Kepala Penjaga'])
            ->assertHasNoFormErrors();

        $this->assertSame('Pak Penjaga Utama', $pegawai->fresh()->nama);
        $this->assertSame('Kepala Penjaga', $pegawai->fresh()->jabatan);
    }

    public function test_halaman_pegawai_ditolak_bagi_peran_tanpa_izin(): void
    {
        $pegawai = Pegawai::query()->create(['nama' => 'Pak Penjaga', 'fungsi' => 'tendik']);

        // Kepala RA memegang pegawai.kelola sejak Task 13.2, jadi tidak lagi ditolak.
        foreach ([PeranBawaan::Bendahara, PeranBawaan::Guru] as $peran) {
            $this->actingAs(Akun::factory()->berperan($peran)->create());

            $this->get('/staf/pegawai')->assertForbidden();
            $this->get("/staf/pegawai/{$pegawai->id}")->assertForbidden();
        }
    }

    public function test_lengkapi_profil_di_manajemen_akun_membuat_pegawai_dari_akun(): void
    {
        $this->sebagai(PeranBawaan::Admin);
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Siti']);

        Livewire::test(ManageAkunStaf::class)
            ->assertActionVisible(TestAction::make('profil')->table($guru))
            ->callAction(TestAction::make('profil')->table($guru), IsianPegawaiUji::lengkap(['nama' => 'Bu Siti', 'jabatan' => 'Kepala RA', 'nik' => '3215010101800001']))
            ->assertHasNoFormErrors();

        $pegawai = $guru->fresh()->pegawai;
        $this->assertSame('Kepala RA', $pegawai->jabatan);
        $this->assertSame('Bu Siti', $pegawai->nama);
    }

    public function test_pegawai_hanya_melihat_data_kepegawaiannya_di_halaman_profil(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        app(SimpanPegawai::class)->handle($operator, $guru, IsianPegawaiUji::lengkap(['jabatan' => 'Guru Kelompok B', 'nik' => '3215010101800001', 'nuptk' => '1234567890123456']));

        $this->actingAs($guru)->get('/staf/profil')
            ->assertOk()
            ->assertSee('Status Kepegawaian')
            ->assertSee('Guru Kelompok B')
            ->assertDontSee('3215010101800001')
            ->assertDontSee('1234567890123456');
    }

    public function test_halaman_profil_tanpa_data_pegawai_tidak_menampilkan_bagian_kepegawaian(): void
    {
        $this->sebagai(PeranBawaan::Guru);

        $this->get('/staf/profil')->assertOk()->assertDontSee('Status Kepegawaian')->assertDontSee('Identitas Dasar');
    }
}
