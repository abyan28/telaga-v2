<?php

namespace Tests\Feature\Kesiswaan;

use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\Kelas\Pages\ManageKelas;
use App\Filament\Resources\Kesiswaan\PenugasanGuru\Pages\ManagePenugasanGuru;
use App\Filament\Resources\Kesiswaan\TahunAjaran\Pages\ManageTahunAjaran;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\PenugasanGuru;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Sistem\Akun;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\TestCase;

/**
 * Halaman Tahun ajaran, Kelas, dan Penugasan guru di panel staf: akses, menu, dan tombol (spec 1.7).
 */
class AkademikHalamanTest extends TestCase
{
    use DataAkademikUji;
    use RefreshDatabase;

    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    /**
     * @return array<string, array{PeranBawaan, bool}>
     */
    public static function peranDanAkses(): array
    {
        return [
            'Admin' => [PeranBawaan::Admin, true],
            'Operator' => [PeranBawaan::Operator, true],
            'Kepala RA' => [PeranBawaan::KepalaRa, true],
            'Bendahara' => [PeranBawaan::Bendahara, false],
            'Guru' => [PeranBawaan::Guru, false],
            'Wali' => [PeranBawaan::Wali, false],
        ];
    }

    #[DataProvider('peranDanAkses')]
    public function test_tiga_halaman_hanya_untuk_pemegang_izin(PeranBawaan $peran, bool $boleh): void
    {
        $this->sebagai($peran);

        foreach (['tahun-ajaran', 'kelas', 'penugasan-guru'] as $halaman) {
            $respons = $this->get("/staf/tahun-ajaran-dan-kelas/{$halaman}");

            $boleh ? $respons->assertOk() : $respons->assertForbidden();
        }
    }

    #[DataProvider('peranDanAkses')]
    public function test_menu_hanya_tampil_untuk_pemegang_izin(PeranBawaan $peran, bool $boleh): void
    {
        $this->sebagai($peran);

        // Wali tidak dapat membuka panel staf sama sekali.
        if ($peran === PeranBawaan::Wali) {
            $this->get('/staf')->assertForbidden();

            return;
        }

        $respons = $this->get('/staf')->assertOk();

        $boleh
            ? $respons->assertSee('Tahun Ajaran dan Kelas')->assertSee('/staf/tahun-ajaran-dan-kelas', false)
            : $respons->assertDontSee('/staf/tahun-ajaran-dan-kelas', false);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/staf/tahun-ajaran-dan-kelas/tahun-ajaran')->assertRedirect('/login');
    }

    public function test_daftar_tahun_ajaran_menampilkan_status_dan_jumlah_kelas(): void
    {
        $aktif = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $this->buatKelas($aktif, 'A1');
        $siap = $this->buatTahun(2028);
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(ManageTahunAjaran::class)
            ->assertCanSeeTableRecords([$siap, $aktif], inOrder: true)
            ->assertSee('Aktif')
            ->assertSee('Disiapkan')
            ->assertSeeInOrder(['12/07/2027', 's.d. 19/06/2028']);
    }

    public function test_tambah_tahun_ajaran_dari_halaman(): void
    {
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(ManageTahunAjaran::class)
            ->callAction('create', $this->isianTahun(2027))
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame(StatusTahunAjaran::Disiapkan, TahunAjaran::query()->where('nama', '2027/2028')->firstOrFail()->status);
    }

    public function test_aturan_yang_ditolak_tampil_sebagai_pemberitahuan_dan_tidak_menyimpan(): void
    {
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(ManageTahunAjaran::class)
            ->callAction('create', $this->isianTahun(2027, ['genap_mulai' => '2027-12-18']))
            ->assertNotified('Tidak dapat diproses');

        $this->assertDatabaseCount('tahun_ajaran', 0);
    }

    public function test_buat_tahun_ajaran_berikutnya_terisi_usulan_dan_menyalin_kelas(): void
    {
        $lama = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $this->buatKelas($lama, 'A1');
        $this->buatKelas($lama, 'B1', 'B');
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(ManageTahunAjaran::class)
            ->mountAction('berikutnya')
            ->assertSchemaStateSet(['nama' => '2028/2029', 'tanggal_mulai' => '2028-07-12', 'salin_kelas' => true])
            ->callMountedAction()
            ->assertNotified('Tahun ajaran dibuat dengan status Disiapkan.');

        $baru = TahunAjaran::query()->where('nama', '2028/2029')->firstOrFail();
        $this->assertSame(StatusTahunAjaran::Disiapkan, $baru->status);
        $this->assertSame(['A1', 'B1'], Kelas::query()->where('tahun_ajaran_id', $baru->id)->orderBy('nama')->pluck('nama')->all());
    }

    public function test_buat_berikutnya_tanpa_salin_kelas_dan_tombolnya_tersembunyi_tanpa_tahun_sebelumnya(): void
    {
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(ManageTahunAjaran::class)->assertActionHidden('berikutnya');

        $lama = $this->buatTahun(2027);
        $this->buatKelas($lama, 'A1');

        Livewire::test(ManageTahunAjaran::class)
            ->callAction('berikutnya', ['salin_kelas' => false] + $this->isianTahun(2028));

        $this->assertSame(0, Kelas::query()->whereHas('tahunAjaran', fn ($q) => $q->where('nama', '2028/2029'))->count());
    }

    public function test_aktifkan_dari_halaman_menyelesaikan_tahun_lama(): void
    {
        $lama = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $baru = $this->buatTahun(2027);
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(ManageTahunAjaran::class)
            ->assertActionVisible(TestAction::make('aktifkan')->table($baru))
            ->assertActionHidden(TestAction::make('aktifkan')->table($lama))
            ->mountAction(TestAction::make('aktifkan')->table($baru))
            ->tap(function ($halaman): void {
                // Tombol kirim jendela adalah tombol `submit` berwarna utama, bukan salinan tombol Aktifkan.
                $laman = $halaman->instance();
                $this->assertInstanceOf(ManageTahunAjaran::class, $laman);
                $kirim = $laman->getMountedAction()?->getModalSubmitAction();
                $this->assertNotNull($kirim);
                $this->assertSame('submit', $kirim->getName());
                $this->assertSame('primary', $kirim->getColor());
            })
            ->callMountedAction()
            ->assertNotified('Tahun ajaran 2027/2028 sekarang Aktif.');

        $this->assertSame(StatusTahunAjaran::Selesai, $lama->fresh()?->status);
        $this->assertSame(StatusTahunAjaran::Aktif, $baru->fresh()?->status);
    }

    public function test_tombol_ubah_dan_hapus_mengikuti_status_tahun(): void
    {
        $selesai = $this->buatTahun(2025, StatusTahunAjaran::Selesai);
        $aktif = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $siap = $this->buatTahun(2027);
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(ManageTahunAjaran::class)
            ->assertActionHidden(TestAction::make('edit')->table($selesai))
            ->assertActionVisible(TestAction::make('edit')->table($aktif))
            ->assertActionHidden(TestAction::make('delete')->table($aktif))
            ->assertActionVisible(TestAction::make('delete')->table($siap));
    }

    public function test_hapus_dari_halaman_hanya_menghapus_tahun_disiapkan(): void
    {
        $siap = $this->buatTahun(2027);
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(ManageTahunAjaran::class)
            ->callAction(TestAction::make('delete')->table($siap));

        $this->assertNull(TahunAjaran::query()->find($siap->id));
    }

    public function test_kepala_ra_hanya_melihat_tanpa_tombol_apa_pun(): void
    {
        $tahun = $this->buatTahun(2027);
        $kelas = $this->buatKelas($tahun);
        $penugasan = $this->buatPenugasan($kelas, $this->buatGuru(), JenisPenugasan::WaliKelas, '2027-07-12');
        $this->sebagai(PeranBawaan::KepalaRa);

        Livewire::test(ManageTahunAjaran::class)
            ->assertCanSeeTableRecords([$tahun])
            ->assertActionHidden('create')
            ->assertActionHidden('berikutnya')
            ->assertActionHidden(TestAction::make('edit')->table($tahun))
            ->assertActionHidden(TestAction::make('delete')->table($tahun))
            ->assertActionHidden(TestAction::make('aktifkan')->table($tahun));

        Livewire::test(ManageKelas::class)
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('edit')->table($kelas))
            ->assertActionHidden(TestAction::make('delete')->table($kelas));

        Livewire::test(ManagePenugasanGuru::class)
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('edit')->table($penugasan))
            ->assertActionHidden(TestAction::make('delete')->table($penugasan));
    }

    public function test_tambah_kelas_dari_halaman_dan_nama_kembar_ditolak(): void
    {
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $tingkat = Tingkat::query()->where('kode', 'A')->firstOrFail();
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(ManageKelas::class)
            ->callAction('create', ['tahun_ajaran_id' => $tahun->id, 'tingkat_id' => $tingkat->id, 'nama' => 'A1'])
            ->assertNotified('Kelas ditambahkan.');

        Livewire::test(ManageKelas::class)
            ->callAction('create', ['tahun_ajaran_id' => $tahun->id, 'tingkat_id' => $tingkat->id, 'nama' => 'A1'])
            ->assertNotified('Tidak dapat diproses');

        $this->assertSame(1, Kelas::query()->count());
    }

    public function test_daftar_kelas_bawaannya_tahun_aktif_dan_menampilkan_wali_kelas(): void
    {
        $aktif = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $lama = $this->buatTahun(2026, StatusTahunAjaran::Selesai);
        $kelasAktif = $this->buatKelas($aktif, 'A1');
        $kelasLama = $this->buatKelas($lama, 'A1');
        // Tanggal mulai di masa lalu, karena kolom Wali kelas memakai penugasan yang berlaku hari ini.
        $this->buatPenugasan($kelasAktif, $this->buatGuru('Bu Siti'), JenisPenugasan::WaliKelas, '2020-07-12');
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(ManageKelas::class)
            ->assertCanSeeTableRecords([$kelasAktif])
            ->assertCanNotSeeTableRecords([$kelasLama])
            ->assertSee('Bu Siti')
            ->filterTable('tahun_ajaran_id', $lama->id)
            ->assertCanSeeTableRecords([$kelasLama]);
    }

    public function test_tambah_penugasan_dari_halaman_dan_wali_bertumpuk_ditolak(): void
    {
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $kelas = $this->buatKelas($tahun);
        $this->sebagai(PeranBawaan::Operator);
        $isian = fn (Akun $guru): array => [
            'kelas_id' => $kelas->id,
            'akun_id' => $guru->id,
            'jenis' => JenisPenugasan::WaliKelas->value,
            'tanggal_mulai' => '2027-07-12',
        ];

        Livewire::test(ManagePenugasanGuru::class)
            ->callAction('create', $isian($this->buatGuru()))
            ->assertNotified('Penugasan ditambahkan.');

        Livewire::test(ManagePenugasanGuru::class)
            ->callAction('create', $isian($this->buatGuru()))
            ->assertNotified('Tidak dapat diproses');

        $this->assertSame(1, PenugasanGuru::query()->count());
    }

    public function test_daftar_penugasan_menampilkan_guru_jenis_dan_keadaan(): void
    {
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $kelas = $this->buatKelas($tahun, 'A1');
        $penugasan = $this->buatPenugasan($kelas, $this->buatGuru('Bu Siti'), JenisPenugasan::WaliKelas, '2027-07-12', '2027-08-01');
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(ManagePenugasanGuru::class)
            ->assertCanSeeTableRecords([$penugasan])
            ->assertSee('Bu Siti')
            ->assertSee('Wali kelas')
            ->assertSee('Selesai');
    }
}
