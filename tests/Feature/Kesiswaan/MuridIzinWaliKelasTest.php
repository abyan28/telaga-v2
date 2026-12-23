<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\GantiFotoMurid;
use App\Actions\Kesiswaan\SimpanMurid;
use App\Actions\Kesiswaan\TempatkanMurid;
use App\Actions\Kesiswaan\UbahStatusMurid;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\Murid\Pages\DaftarMurid;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Filament\Resources\Kesiswaan\Murid\Pages\UbahMurid;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Peran;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Izin `murid.ubah_kelas` (Task 14.23): wali kelas mengubah biodata murid kelasnya sendiri, dibatasi di server. Ubah
 * status, NIS, penempatan, foto, dan dokumen tetap hanya pemegang `murid.ubah`.
 */
class MuridIzinWaliKelasTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private Kelas $a1;

    private Kelas $b1;

    private Akun $wali;

    private Murid $muridA1;

    private Murid $muridB1;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-03-10 09:00:00');

        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->a1 = $this->buatKelas($tahun, 'A1');
        $this->b1 = $this->buatKelas($tahun, 'B1', 'B');
        $this->wali = $this->buatGuru('Wali A1');
        $this->buatPenugasan($this->a1, $this->wali, JenisPenugasan::WaliKelas, '2026-07-12');

        $this->muridA1 = $this->buatMurid(['nama_lengkap' => 'Murid Satu', 'tempat_lahir' => 'Bekasi']);
        $this->muridB1 = $this->buatMurid(['nama_lengkap' => 'Murid Dua', 'tempat_lahir' => 'Bekasi']);
        $this->tempatkan($this->muridA1, $this->a1, '2026-07-12');
        $this->tempatkan($this->muridB1, $this->b1, '2026-07-12');
    }

    public function test_izin_lingkup_kelas_khusus_wali_kelas_dan_bawaan_guru(): void
    {
        $this->assertTrue(Izin::MuridUbahKelas->lingkupKelas());
        $this->assertTrue(Izin::MuridUbahKelas->khususWaliKelas());
        $this->assertSame(Izin::MuridUbah, Izin::MuridUbahKelas->izinSemuaKelas());
        $this->assertContains(Izin::MuridUbahKelas, PeranBawaan::Guru->izinBawaan());
        $this->assertNotContains(Izin::MuridUbahKelas, PeranBawaan::Operator->izinBawaan());
    }

    public function test_wali_kelas_mengubah_biodata_murid_kelasnya_lewat_halaman_ubah(): void
    {
        $this->actingAs($this->wali);

        $this->get("/staf/murid/{$this->muridA1->id}/ubah")->assertOk();

        Livewire::test(UbahMurid::class, ['record' => $this->muridA1->id])
            ->fillForm(['tempat_lahir' => 'Karawang'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Karawang', $this->muridA1->fresh()->tempat_lahir);
        $this->assertSame($this->wali->id, LogAktivitas::query()->where('aksi', 'ubah')->sole()->akun_id);
    }

    public function test_wali_kelas_ditolak_untuk_murid_kelas_lain(): void
    {
        // Murid kelas lain bahkan tidak dapat dilihat, jadi halamannya tidak ditemukan.
        $this->actingAs($this->wali)->get("/staf/murid/{$this->muridB1->id}/ubah")->assertNotFound();

        $this->expectException(AuthorizationException::class);
        app(SimpanMurid::class)->handle($this->wali, ['tempat_lahir' => 'Karawang'], $this->muridB1);
    }

    public function test_guru_pendamping_dan_wali_kelas_yang_tugasnya_selesai_tidak_boleh_mengubah(): void
    {
        $pendamping = $this->buatGuru('Pendamping A1');
        $this->buatPenugasan($this->a1, $pendamping, JenisPenugasan::GuruPendamping, '2026-07-12');
        $lama = $this->buatGuru('Wali Lama');
        $this->buatPenugasan($this->b1, $lama, JenisPenugasan::WaliKelas, '2026-07-12', '2027-01-31');

        $this->actingAs($pendamping)->get("/staf/murid/{$this->muridA1->id}/ubah")->assertForbidden();
        $this->actingAs($lama)->get("/staf/murid/{$this->muridB1->id}/ubah")->assertForbidden();
        // Tetap boleh melihat murid kelasnya (murid.lihat_kelas).
        $this->actingAs($pendamping)->get("/staf/murid/{$this->muridA1->id}")->assertOk();
    }

    public function test_murid_yang_sudah_pindah_kelas_tidak_lagi_dapat_diubah_wali_kelas_lama(): void
    {
        DB::table('penempatan_kelas')->where('murid_id', $this->muridA1->id)->update(['tanggal_selesai' => '2027-02-28']);
        $this->tempatkan($this->muridA1, $this->b1, '2027-03-01');

        $this->actingAs($this->wali)->get("/staf/murid/{$this->muridA1->id}/ubah")->assertForbidden();
    }

    public function test_wali_kelas_tidak_dapat_mengisi_atau_mengganti_nis(): void
    {
        $this->actingAs($this->wali);

        Livewire::test(UbahMurid::class, ['record' => $this->muridA1->id])
            ->assertFormFieldDisabled('nis');

        try {
            app(SimpanMurid::class)->handle($this->wali, ['nis' => '2026999'], $this->muridA1);
            $this->fail('NIS dari wali kelas seharusnya ditolak.');
        } catch (ValidationException $galat) {
            $this->assertSame('NIS hanya dapat diisi oleh petugas yang mengelola data murid.', $galat->errors()['nis'][0]);
        }

        $this->assertNull($this->muridA1->fresh()->nis);
    }

    public function test_tombol_status_tempatkan_dan_foto_tidak_tampil_bagi_wali_kelas_dan_action_menolak(): void
    {
        $this->actingAs($this->wali);

        Livewire::test(LihatMurid::class, ['record' => $this->muridA1->id])
            ->assertActionVisible('edit')
            ->assertActionHidden('ubahStatus')
            ->assertActionHidden('tempatkan')
            ->assertActionHidden('gantiFoto');

        $this->assertFalse($this->wali->can('unggahDokumen', $this->muridA1));

        $tolak = [
            fn () => app(UbahStatusMurid::class)->handle($this->wali, $this->muridA1, StatusMurid::Keluar, ['tanggal' => '2027-03-10', 'alasan' => 'pindah']),
            fn () => app(TempatkanMurid::class)->handle($this->wali, $this->muridA1, $this->b1, now()),
            fn () => app(GantiFotoMurid::class)->handle($this->wali, $this->muridA1, UploadedFile::fake()->image('foto.jpg')),
        ];

        foreach ($tolak as $i => $aksi) {
            try {
                $aksi();
                $this->fail("Aksi ke-{$i} seharusnya ditolak.");
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(StatusMurid::Aktif, $this->muridA1->fresh()->status);
    }

    public function test_tabel_murid_menampilkan_tombol_ubah_hanya_untuk_murid_kelasnya(): void
    {
        $pendamping = $this->buatGuru('Pendamping B1');
        $this->buatPenugasan($this->b1, $pendamping, JenisPenugasan::GuruPendamping, '2026-07-12');
        $this->buatPenugasan($this->b1, $this->wali, JenisPenugasan::GuruPendamping, '2026-07-12');
        $this->actingAs($this->wali);

        Livewire::test(DaftarMurid::class)
            ->assertCanSeeTableRecords([$this->muridA1, $this->muridB1])
            ->assertTableActionVisible('edit', $this->muridA1)
            ->assertTableActionHidden('edit', $this->muridB1);
    }

    public function test_operator_tetap_mengubah_semua_murid_dan_mengelola_status(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->actingAs($operator);

        Livewire::test(LihatMurid::class, ['record' => $this->muridB1->id])
            ->assertActionVisible('edit')
            ->assertActionVisible('ubahStatus')
            ->assertActionVisible('tempatkan');

        app(SimpanMurid::class)->handle($operator, ['nis' => '2026100'], $this->muridB1);
        $this->assertSame('2026100', $this->muridB1->fresh()->nis);
    }

    public function test_migrasi_memberi_izin_ke_peran_guru_yang_sudah_ada(): void
    {
        $guru = Peran::query()->where('kode', PeranBawaan::Guru->value)->sole();
        DB::table('peran_izin')->where('izin', 'murid.ubah_kelas')->delete();

        $migrasi = require database_path('migrations/2026_12_23_000005_beri_izin_ubah_biodata_kelas_ke_guru.php');
        $migrasi->up();
        $migrasi->up();

        $this->assertSame(1, DB::table('peran_izin')->where('izin', 'murid.ubah_kelas')->where('peran_id', $guru->id)->count());
        $this->assertSame(1, DB::table('peran_izin')->where('izin', 'murid.ubah_kelas')->count());

        $migrasi->down();
        $this->assertSame(0, DB::table('peran_izin')->where('izin', 'murid.ubah_kelas')->count());
    }
}
