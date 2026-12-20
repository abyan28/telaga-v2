<?php

namespace Tests\Feature\Filament;

use App\Actions\Sistem\SimpanPegawai;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Keuangan\LaporanKas;
use App\Filament\Pages\Sistem\TandaTanganStempel;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Filament\Resources\Kesiswaan\Murid\RelationManagers\KeringananRelationManager;
use App\Filament\Resources\Sistem\Pegawai\Pages\LihatPegawai;
use App\Filament\Support\AksiKartu;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\DataMuridUji;
use Tests\Support\IsianPegawaiUji;
use Tests\TestCase;

/**
 * Kartu judul panel staf hanya berisi judul dan rute, tombol aksi ada di kartu yang dikenai (Task 14.5; docs/ui-ux.md
 * bagian 2): kepala profil menaruh tombol utama, satu tombol kedua, dan menu ⋯ dengan aksi berbahaya paling bawah, foto
 * diganti dengan mengeklik foto, dan halaman laporan, impor, serta tanda tangan menaruh tombolnya di kepala kartu.
 */
class KartuJudulTanpaTombolTest extends TestCase
{
    use DataMuridUji;
    use RefreshDatabase;

    private function buatPegawaiBaru(string $nama = 'Ibu Rahma'): Pegawai
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        return app(SimpanPegawai::class)->handle($operator, null, IsianPegawaiUji::lengkap(['nama' => $nama, 'fungsi' => 'tendik']));
    }

    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    public function test_kartu_judul_profil_murid_berisi_judul_dan_rute_tanpa_tombol(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Siti Aminah']);
        $this->sebagai(PeranBawaan::Operator);

        $this->get("/staf/murid/{$murid->id}")
            ->assertOk()
            ->assertSee('fi-header-heading', false)
            ->assertSee('Profil Murid')
            ->assertDontSee('fi-header-actions-ctn', false)
            // Tombol ada di kartu profil, dan rute diakhiri nama murid tanpa kata Lihat.
            ->assertSeeInOrder(['telaga-profil-kepala', 'telaga-aksi-kartu', 'Ubah Biodata'], false)
            ->assertDontSee('>Lihat<', false);

        $halaman = Livewire::test(LihatMurid::class, ['record' => $murid->id])->instance();
        $this->assertInstanceOf(LihatMurid::class, $halaman);
        $this->assertSame('Siti Aminah', $halaman->getBreadcrumb());
    }

    public function test_breadcrumb_profil_murid_memuat_tab_asal_menurut_petunjuk_atau_status(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Siti Aminah']);
        $this->sebagai(PeranBawaan::Operator);

        // Tanpa petunjuk: tab dari status murid (Aktif); dengan petunjuk: tab daftar tempat baris diklik.
        $this->get("/staf/murid/{$murid->id}")->assertOk()->assertSeeInOrder(['Murid', 'Aktif', 'Siti Aminah']);
        $this->get("/staf/murid/{$murid->id}?dari=".rawurlencode('tab=semua&page=3'))
            ->assertOk()
            ->assertSeeInOrder(['Murid', 'Semua', 'Siti Aminah'])
            ->assertSee('/staf/murid?tab=semua&amp;page=3', false);
    }

    public function test_kartu_judul_profil_pegawai_berjudul_profil_pegawai_dan_berrute_nama_pegawai(): void
    {
        $pegawai = $this->buatPegawaiBaru('Ibu Rahma');
        $this->sebagai(PeranBawaan::Admin);

        $halaman = Livewire::test(LihatPegawai::class, ['record' => $pegawai->id]);
        $halaman->assertSee('Profil Pegawai')->assertSee('telaga-aksi-kartu', false);

        $instans = $halaman->instance();
        $this->assertInstanceOf(LihatPegawai::class, $instans);
        $this->assertSame('Ibu Rahma', $instans->getBreadcrumb());
    }

    public function test_paling_banyak_dua_tombol_terlihat_dan_sisanya_di_menu_titik_tiga_bahaya_paling_bawah(): void
    {
        $aksi = [
            Action::make('utama')->extraAttributes([AksiKartu::UTAMA => 'true']),
            Action::make('kedua'),
            Action::make('ketiga'),
            Action::make('hapus')->color('danger'),
            Action::make('keempat'),
        ];
        // Tombol utama paling depan walau ditulis di tengah.
        $diacak = [$aksi[1], $aksi[0], $aksi[3], $aksi[2], $aksi[4]];
        $pegawai = $this->buatPegawaiBaru();
        $this->sebagai(PeranBawaan::Admin);
        $halaman = Livewire::test(LihatPegawai::class, ['record' => $pegawai->id])->instance();
        $this->assertInstanceOf(LihatPegawai::class, $halaman);

        $susunan = AksiKartu::susun($diacak, $halaman);

        $this->assertCount(3, $susunan);
        $this->assertSame('utama', $susunan[0]->getName());
        $this->assertSame('kedua', $susunan[1]->getName());
        $this->assertInstanceOf(ActionGroup::class, $susunan[2]);
        $this->assertSame(['ketiga', 'keempat', 'hapus'], array_values(array_map(fn (Action $a): string => $a->getName(), $susunan[2]->getFlatActions())), 'Aksi berbahaya paling bawah.');

        // Untuk bilah ponsel semua tombol datar, aksi berbahaya tetap paling akhir.
        $datar = AksiKartu::susun($diacak, $halaman, null);
        $this->assertSame(['utama', 'kedua', 'ketiga', 'keempat', 'hapus'], array_map(fn (Action $a): string => $a->getName(), $datar));

        // Tanpa sisa tidak ada menu.
        $this->assertCount(2, AksiKartu::susun([$aksi[0], $aksi[1]], $halaman));
    }

    public function test_aksi_ganti_foto_tanpa_tombol_dipicu_dari_foto_profil(): void
    {
        $murid = $this->buatMurid();
        $this->sebagai(PeranBawaan::Operator);

        $halaman = Livewire::test(LihatMurid::class, ['record' => $murid->id]);
        $instans = $halaman->instance();
        $this->assertInstanceOf(LihatMurid::class, $instans);
        $nama = array_map(fn ($a): string => $a instanceof ActionGroup ? implode(',', array_map(fn (Action $x): string => $x->getName(), $a->getFlatActions())) : $a->getName(), $instans->aksiKartu());

        $this->assertStringNotContainsString('gantiFoto', implode('|', $nama), 'Unggah Foto tidak punya tombol sendiri.');
        $halaman->assertSeeHtml("mountAction('gantiFoto')")->assertSeeHtml('telaga-profil-foto-kamera');
        // Aksinya tetap terdaftar dan berizin.
        $halaman->assertActionVisible('gantiFoto');
    }

    public function test_guru_tanpa_izin_tidak_membuka_profil_murid_di_luar_kelasnya(): void
    {
        $murid = $this->buatMurid();
        $this->sebagai(PeranBawaan::Guru);

        $this->get("/staf/murid/{$murid->id}")->assertNotFound();
    }

    public function test_laporan_kas_menaruh_tombol_unduh_di_kepala_kartu_laporan(): void
    {
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(LaporanKas::class)
            ->assertSeeHtml('telaga-aksi-kartu')
            ->assertSeeHtml('telaga-aksi-kartu-ponsel')
            ->assertDontSeeHtml('fi-header-actions-ctn')
            ->assertActionVisible('unduhExcel')
            ->assertActionVisible('unduhPdf');
    }

    public function test_tanda_tangan_dan_stempel_berubah_dari_unggah_menjadi_ganti_dan_hapus(): void
    {
        $this->sebagai(PeranBawaan::Operator);

        // Belum ada gambar: tombol Unggah di tengah kartu, belum ada tombol hapus.
        Livewire::test(TandaTanganStempel::class)
            ->assertSeeHtml('data-kosong="stempel"')
            ->assertActionHidden('hapusStempel')
            ->assertSee('Unggah')
            ->assertDontSee('Ganti');
    }

    public function test_tab_keringanan_memakai_bilah_tabel_satu_baris(): void
    {
        $murid = $this->buatMurid();
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(KeringananRelationManager::class, ['ownerRecord' => $murid, 'pageClass' => LihatMurid::class])
            ->assertSeeHtml('data-mode="ikon"');
    }
}
