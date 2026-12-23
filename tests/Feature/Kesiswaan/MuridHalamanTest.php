<?php

namespace Tests\Feature\Kesiswaan;

use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\Murid\Pages\BuatMurid;
use App\Filament\Resources\Kesiswaan\Murid\Pages\DaftarMurid;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Filament\Resources\Kesiswaan\Murid\Pages\UbahMurid;
use App\Filament\Resources\Kesiswaan\Murid\RelationManagers\PenempatanRelationManager;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Halaman Murid di panel staf: daftar, tab status, pencarian, tambah, ubah, lihat, dan tombol per izin (spec 2.2).
 */
class MuridHalamanTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-03 10:00:00');
    }

    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    public function test_daftar_menampilkan_kelas_hari_ini_dan_tab_status(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif), 'Kelas Melati');
        $aktif = $this->buatMurid(['nama_lengkap' => 'Budi Aktif']);
        $this->tempatkan($aktif, $kelas, '2026-07-12');
        $calon = $this->buatMurid(['nama_lengkap' => 'Cici Calon', 'status' => StatusMurid::Calon]);
        $lulus = Murid::factory()->sudahKeluar(StatusMurid::Lulus)->create(['nama_lengkap' => 'Dedi Lulus']);
        $this->sebagai(PeranBawaan::Operator);

        // Tab awal adalah Aktif.
        Livewire::test(DaftarMurid::class)
            ->assertCanSeeTableRecords([$aktif])
            ->assertCanNotSeeTableRecords([$calon, $lulus])
            ->assertSee('Kelas Melati')
            ->set('activeTab', 'calon')
            ->assertCanSeeTableRecords([$calon])
            ->assertCanNotSeeTableRecords([$aktif])
            ->set('activeTab', 'semua')
            ->assertCanSeeTableRecords([$aktif, $calon, $lulus]);
    }

    public function test_tab_menghitung_murid_per_status(): void
    {
        $this->buatMurid();
        $this->buatMurid();
        $this->buatMurid(['status' => StatusMurid::Calon]);
        Murid::factory()->sudahKeluar(StatusMurid::Pindah)->create();
        $this->sebagai(PeranBawaan::Operator);

        $tab = (new DaftarMurid)->getTabs();

        $this->assertSame(['semua', 'calon', 'aktif', 'lulus', 'pindah', 'keluar'], array_keys($tab));
        $this->assertEquals([4, 1, 2, 0, 1, 0], array_map(fn ($t) => $t->getBadge(), array_values($tab)));
    }

    public function test_pencarian_nama_nis_nisn_dan_nik(): void
    {
        $budi = $this->buatMurid(['nama_lengkap' => 'Budi Santoso', 'nis' => '1012330001', 'nisn' => '0011223344', 'nik' => '3215010101200001']);
        $siti = $this->buatMurid(['nama_lengkap' => 'Siti Aminah', 'nis' => '1012330002', 'nisn' => '0055667788', 'nik' => '3215010101200002']);
        $this->sebagai(PeranBawaan::Operator);

        foreach (['Budi', '1012330001', '0011223344', '3215010101200001'] as $kata) {
            Livewire::test(DaftarMurid::class)
                ->searchTable($kata)
                ->assertCanSeeTableRecords([$budi])
                ->assertCanNotSeeTableRecords([$siti]);
        }
    }

    public function test_saringan_belum_punya_nisn_dan_tanda_menunggu_emis_di_profil(): void
    {
        $ada = $this->buatMurid(['nama_lengkap' => 'Sudah Ber Nisn', 'nisn' => '0011223344']);
        $belum = $this->buatMurid(['nama_lengkap' => 'Belum Ber Nisn', 'nisn' => null]);
        $kosong = $this->buatMurid(['nama_lengkap' => 'Nisn Kosong Teks', 'nisn' => '']);
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(DaftarMurid::class)
            ->filterTable('belum_nisn')
            ->assertCanSeeTableRecords([$belum, $kosong])
            ->assertCanNotSeeTableRecords([$ada]);

        // NISN kosong bukan "Belum diisi" merah, melainkan "Menunggu EMIS" (Task 14.15).
        $this->get("/staf/murid/{$belum->id}")->assertOk()->assertSee('Menunggu EMIS');
        $this->get("/staf/murid/{$ada->id}")->assertOk()->assertDontSee('Menunggu EMIS');
    }

    public function test_saringan_kelas_hanya_menampilkan_murid_kelas_itu(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $a = $this->buatKelas($tahun, 'A1');
        $b = $this->buatKelas($tahun, 'A2');
        $muridA = $this->buatMurid();
        $muridB = $this->buatMurid();
        $this->tempatkan($muridA, $a, '2026-07-12');
        $this->tempatkan($muridB, $b, '2026-07-12');
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(DaftarMurid::class)
            ->filterTable('kelas', $a->id)
            ->assertCanSeeTableRecords([$muridA])
            ->assertCanNotSeeTableRecords([$muridB]);
    }

    public function test_guru_hanya_melihat_murid_kelasnya_di_daftar_dan_halaman_lihat(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $kelasSaya = $this->buatKelas($tahun, 'A1');
        $kelasLain = $this->buatKelas($tahun, 'A2');
        $muridSaya = $this->buatMurid(['nama_lengkap' => 'Murid Saya']);
        $muridLain = $this->buatMurid(['nama_lengkap' => 'Murid Lain']);
        $this->tempatkan($muridSaya, $kelasSaya, '2026-07-12');
        $this->tempatkan($muridLain, $kelasLain, '2026-07-12');
        $guru = $this->sebagai(PeranBawaan::Guru);
        $this->buatPenugasan($kelasSaya, $guru, JenisPenugasan::WaliKelas, '2026-07-12');

        Livewire::test(DaftarMurid::class)
            ->assertCanSeeTableRecords([$muridSaya])
            ->assertCanNotSeeTableRecords([$muridLain]);

        $this->get("/staf/murid/{$muridSaya->id}")->assertOk()->assertSee('Murid Saya');
        $this->get("/staf/murid/{$muridLain->id}")->assertNotFound();
        $this->get('/staf/murid/tambah')->assertForbidden();
        // Wali kelas boleh mengubah biodata murid kelasnya (Task 14.23); murid kelas lain tetap tidak ditemukan.
        $this->get("/staf/murid/{$muridSaya->id}/ubah")->assertOk();
        $this->get("/staf/murid/{$muridLain->id}/ubah")->assertNotFound();
    }

    public function test_guru_dan_peran_lihat_saja_tidak_melihat_tombol_tambah_dan_ubah(): void
    {
        $murid = $this->buatMurid();
        $this->sebagai(PeranBawaan::KepalaRa);

        Livewire::test(DaftarMurid::class)->assertActionHidden('create');
        Livewire::test(LihatMurid::class, ['record' => $murid->id])
            ->assertActionHidden('edit')
            ->assertActionHidden('tempatkan')
            ->assertActionHidden('ubahStatus');
    }

    public function test_tambah_murid_dari_halaman(): void
    {
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(BuatMurid::class)
            ->fillForm($this->isianMurid(['nik' => '3215010101200001', 'ayah_pekerjaan' => 'guru_dosen']))
            ->call('create')
            ->assertHasNoFormErrors();

        $murid = Murid::query()->where('nama_lengkap', 'Budi Santoso')->sole();
        $this->assertSame(StatusMurid::Aktif, $murid->status);
        $this->assertSame('3215010101200001', $murid->nik);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'tambah')->count());
    }

    public function test_formulir_murid_memuat_peta_koordinat_rumah_terbatas_indonesia(): void
    {
        $this->sebagai(PeranBawaan::Operator);

        $this->get('/staf/murid/tambah')->assertOk()
            ->assertSee('Peta untuk memilih lokasi rumah anak')
            ->assertSee('Pakai Lokasi Saya')
            ->assertSee('data.lintang');
    }

    public function test_tambah_murid_dengan_isian_minimum_dan_anak_ke_melebihi_batas_ditolak(): void
    {
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(BuatMurid::class)
            ->fillForm(['nama_lengkap' => 'Rani Minimal', 'jenis_kelamin' => 'P', 'tanggal_aktif' => '2026-07-12'])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertSame(1, Murid::query()->where('nama_lengkap', 'Rani Minimal')->count());

        Livewire::test(BuatMurid::class)
            ->fillForm(['nama_lengkap' => 'Rani Ganda', 'jenis_kelamin' => 'P', 'tanggal_aktif' => '2026-07-12', 'anak_ke' => 5, 'jumlah_saudara' => 1])
            ->call('create')
            ->assertNotified();
        $this->assertSame(0, Murid::query()->where('nama_lengkap', 'Rani Ganda')->count());
    }

    public function test_tambah_murid_dengan_nik_ganda_ditolak_dengan_pemberitahuan(): void
    {
        $this->buatMurid(['nama_lengkap' => 'Sudah Ada', 'nik' => '3215010101200001']);
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(BuatMurid::class)
            ->fillForm($this->isianMurid(['nama_lengkap' => 'Anak Baru', 'nik' => '3215010101200001']))
            ->call('create')
            ->assertNotified('Tidak dapat diproses');

        $this->assertSame(1, Murid::query()->count());
    }

    public function test_ubah_biodata_dari_halaman_memuat_isian_lama_dan_menyimpan_perubahan(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Budi', 'tempat_lahir' => 'Bekasi', 'agama' => 'islam', 'ayah_pendidikan' => 'd4_s1']);
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(UbahMurid::class, ['record' => $murid->id])
            ->assertFormSet(['nama_lengkap' => 'Budi', 'agama' => 'islam', 'ayah_pendidikan' => 'd4_s1'])
            ->fillForm(['tempat_lahir' => 'Karawang'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Karawang', $murid->fresh()->tempat_lahir);
        $this->assertSame(['tempat_lahir' => 'Karawang'], LogAktivitas::query()->where('aksi', 'ubah')->sole()->nilai_baru);
    }

    public function test_halaman_lihat_menampilkan_biodata_dan_riwayat_kelas(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif), 'Kelas Melati');
        $murid = $this->buatMurid(['nama_lengkap' => 'Siti Aminah', 'nik' => '3215010101200001', 'ayah_nama' => 'Ahmad']);
        $this->tempatkan($murid, $kelas, '2026-07-12');
        $this->sebagai(PeranBawaan::Bendahara);

        $this->get("/staf/murid/{$murid->id}")
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('3215010101200001')
            ->assertSee('Ahmad')
            ->assertSee('Kelas Melati');

        Livewire::test(PenempatanRelationManager::class, ['ownerRecord' => $murid, 'pageClass' => LihatMurid::class])
            ->assertCanSeeTableRecords($murid->penempatan);
    }

    public function test_ubah_status_dan_batalkan_dari_halaman_lihat(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Budi']);
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(LihatMurid::class, ['record' => $murid->id])
            ->assertActionVisible('ubahStatus')
            ->assertActionHidden('batalkanStatus')
            ->callAction('ubahStatus', ['status' => 'pindah', 'tanggal_keluar' => '2026-12-01', 'sekolah_tujuan' => 'SDN 1', 'alasan_keluar' => 'ikut_pindah_orang_tua', 'keterangan_keluar' => 'Pindah rumah'])
            ->assertNotified('Status murid diubah.')
            ->assertActionHidden('ubahStatus')
            ->assertActionVisible('batalkanStatus');

        $this->assertSame(StatusMurid::Pindah, $murid->fresh()->status);

        Livewire::test(LihatMurid::class, ['record' => $murid->id])
            ->callAction('batalkanStatus')
            ->assertNotified('Status dibatalkan. Murid kembali Aktif.');

        $this->assertSame(StatusMurid::Aktif, $murid->fresh()->status);
    }

    public function test_ubah_status_yang_ditolak_aturan_tampil_sebagai_pemberitahuan(): void
    {
        $murid = $this->buatMurid();
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(LihatMurid::class, ['record' => $murid->id])
            ->callAction('ubahStatus', ['status' => 'lulus'])
            ->assertNotified('Tidak dapat diproses');

        $this->assertSame(StatusMurid::Aktif, $murid->fresh()->status);
    }

    public function test_tempatkan_murid_dari_halaman_lihat_dan_hapus_dari_riwayat(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif), 'A1');
        $murid = $this->buatMurid();
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(LihatMurid::class, ['record' => $murid->id])
            ->callAction('tempatkan', ['kelas_id' => $kelas->id, 'tanggal_mulai' => '2026-08-03'])
            ->assertNotified('Murid ditempatkan di kelas.');

        $penempatan = $murid->penempatan()->sole();
        $this->assertSame('2026-08-03', $penempatan->tanggal_mulai->toDateString());

        Livewire::test(PenempatanRelationManager::class, ['ownerRecord' => $murid, 'pageClass' => LihatMurid::class])
            ->callAction(TestAction::make('delete')->table($penempatan));

        $this->assertSame(0, $murid->penempatan()->count());
    }

    /**
     * Tombol hapus riwayat kelas dinilai per baris tanpa memuat relasi murid dan kelas satu per satu (T17 uji akhir).
     */
    public function test_riwayat_kelas_menampilkan_tombol_hapus_tanpa_lazy_loading(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif), 'A1');
        $murid = $this->buatMurid(['nama_lengkap' => 'Budi']);
        $this->sebagai(PeranBawaan::Admin);

        Livewire::test(LihatMurid::class, ['record' => $murid->id])
            ->callAction('tempatkan', ['kelas_id' => $kelas->id, 'tanggal_mulai' => '2026-08-03']);
        $penempatan = $murid->penempatan()->sole();

        Livewire::test(PenempatanRelationManager::class, ['ownerRecord' => $murid->fresh(), 'pageClass' => LihatMurid::class])
            ->assertTableActionVisible('delete', $penempatan)
            ->tap(function ($tes): void {
                foreach ($tes->instance()->getTableRecords() as $baris) {
                    $this->assertTrue($baris->relationLoaded('murid') && $baris->kelas->relationLoaded('tahunAjaran'), 'Baris riwayat harus memuat murid dan kelas.tahunAjaran sekaligus.');
                }
            });
    }
}
