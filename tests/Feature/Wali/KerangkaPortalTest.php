<?php

namespace Tests\Feature\Wali;

use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Portal\PemilihAnak;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Support\Portal\AnakWali;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Kerangka portal wali (Task 14.24): sidebar PC dan menu bawah dari satu kode, bilah atas dengan chip anak aktif,
 * footer, kartu sambutan Beranda, serta Keluar dengan konfirmasi di sidebar dan halaman Akun.
 */
class KerangkaPortalTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private Akun $wali;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Rina Marlina']);
    }

    /**
     * Murid Aktif tertaut ke wali uji, ditempatkan di kelas A1.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function anak(string $nama, array $ubah = []): Murid
    {
        $murid = $this->buatMurid(['nama_lengkap' => $nama, 'status' => StatusMurid::Aktif] + $ubah);
        $this->wali->anak()->attach($murid->id);
        $tahun = TahunAjaran::query()->first() ?? $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $kelas = Kelas::query()->where('nama', 'A1')->first() ?? $this->buatKelas($tahun, 'A1');
        $this->tempatkan($murid, $kelas, '2026-07-12');

        return $murid;
    }

    /**
     * Teks di dalam satu elemen bertanda, misalnya sidebar `<aside aria-label="Menu portal">`.
     */
    private function potong(string $isi, string $awal, string $akhir): string
    {
        $mulai = strpos($isi, $awal);
        $this->assertNotFalse($mulai, "Penanda {$awal} tidak ditemukan.");
        $selesai = strpos($isi, $akhir, $mulai);
        $this->assertNotFalse($selesai);

        return substr($isi, $mulai, $selesai - $mulai);
    }

    public function test_wali_melihat_delapan_menu_di_sidebar_dan_enam_di_menu_bawah(): void
    {
        $this->anak('Aisyah Putri');
        $isi = (string) $this->actingAs($this->wali)->get('/portal/tagihan')->assertOk()->getContent();

        $samping = $this->potong($isi, 'aria-label="Menu portal"', '</aside>');
        $rute = ['portal.beranda', 'portal.tagihan', 'portal.absensi', 'portal.rapor', 'portal.tabungan', 'portal.pengumuman', 'portal.pendaftaran', 'portal.akun'];
        $posisi = array_map(fn (string $nama): int|false => strpos($samping, 'href="'.route($nama).'"'), $rute);
        $this->assertNotContains(false, $posisi);
        $this->assertSame($posisi, collect($posisi)->sort()->values()->all(), 'Urutan sidebar sesuai keputusan.');
        $this->assertGreaterThan(max($posisi), strpos($samping, 'buka-keluar'), 'Keluar di paling bawah.');

        $bawah = substr($isi, (int) strrpos($isi, 'aria-label="Menu utama"'));
        $this->assertStringContainsString('grid-cols-6', $bawah);
        $this->assertStringNotContainsString('Tabungan', $this->potong($bawah, 'Menu utama', '</nav>'));
        $this->assertStringContainsString('lg:hidden', $this->potong($isi, '<nav aria-label="Menu utama" class="fixed', '>'));
    }

    public function test_calon_wali_melihat_tiga_menu_tanpa_chip_anak(): void
    {
        $calon = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $isi = (string) $this->actingAs($calon)->get('/portal')->assertOk()->getContent();

        $samping = $this->potong($isi, 'aria-label="Menu portal"', '</aside>');
        $this->assertStringContainsString(route('portal.pendaftaran'), $samping);
        $this->assertStringNotContainsString(route('portal.tagihan'), $samping);
        $this->assertStringNotContainsString(route('portal.tabungan'), $samping);
        $this->assertStringContainsString('grid-cols-3', $isi);
        $this->assertStringNotContainsString('data-chip-anak', $isi);
    }

    public function test_bilah_atas_berurutan_mode_gelap_lonceng_lalu_chip_tanpa_tombol_keluar(): void
    {
        $this->anak('Aisyah Putri');
        $isi = (string) $this->actingAs($this->wali)->get('/portal/absensi')->assertOk()->getContent();
        $bilah = $this->potong($isi, '<header', '</header>');

        $mode = strpos($bilah, 'aria-label="Mode gelap"');
        $lonceng = strpos($bilah, 'lonceng');
        $chip = strpos($bilah, 'data-chip-anak');
        $this->assertNotFalse($mode);
        $this->assertNotFalse($chip);
        $this->assertTrue($mode < $lonceng && $lonceng < $chip, 'Mode gelap, lonceng, lalu chip anak.');
        $this->assertStringNotContainsString('Keluar', $bilah);
        $this->assertStringNotContainsString(route('logout'), $bilah);
        $this->assertStringContainsString('Aisyah', $bilah);
        $this->assertStringContainsString('· A1', $bilah);
    }

    public function test_remah_roti_menyebut_menu_aktif_lalu_judul_halaman(): void
    {
        $this->anak('Aisyah Putri');
        $isi = (string) $this->actingAs($this->wali)->get('/portal/tagihan/unggah')->assertOk()->getContent();
        $remah = $this->potong($isi, 'aria-label="Remah roti"', '</nav>');

        $this->assertStringContainsString('href="'.route('portal.tagihan').'"', $remah);
        $this->assertMatchesRegularExpression('/aria-current="page"\s*>\s*Unggah Bukti Transfer\s*</', $remah);
    }

    public function test_footer_ada_di_semua_halaman_portal(): void
    {
        $this->anak('Aisyah Putri');
        $this->actingAs($this->wali);

        foreach (['portal', 'portal/tagihan', 'portal/absensi', 'portal/rapor', 'portal/tabungan', 'portal/pengumuman', 'portal/akun', 'portal/notifikasi', 'portal/pendaftaran'] as $alamat) {
            $this->get($alamat)->assertOk()->assertSee('telaga-footer', false)->assertSee('All Rights Reserved');
        }
    }

    public function test_keluar_ada_di_sidebar_dan_halaman_akun_dengan_konfirmasi(): void
    {
        $this->anak('Aisyah Putri');
        $isi = (string) $this->actingAs($this->wali)->get('/portal/akun')->assertOk()->getContent();

        $this->assertStringContainsString("\$dispatch('buka-keluar')", $this->potong($isi, 'aria-label="Menu portal"', '</aside>'));
        $this->assertSame(2, substr_count($isi, "\$dispatch('buka-keluar')"), 'Sidebar dan halaman Akun.');
        $this->assertStringContainsString('role="alertdialog"', $isi);
        $this->assertStringContainsString('Keluar dari TELAGA?', $isi);
        $this->assertMatchesRegularExpression('/<form method="POST" action="'.preg_quote(route('logout'), '/').'"/', $isi);

        $this->post(route('logout'))->assertRedirect();
        $this->assertGuest();
    }

    public function test_panel_staf_hanya_untuk_akun_yang_juga_staf(): void
    {
        $this->anak('Aisyah Putri');
        $this->actingAs($this->wali)->get('/portal/akun')->assertDontSee('Panel Staf');

        $guru = Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create();
        $isi = (string) $this->actingAs($guru)->get('/portal/akun')->assertOk()->getContent();
        $this->assertSame(2, substr_count($isi, 'Panel Staf'), 'Sidebar PC dan halaman Akun ponsel.');
    }

    public function test_chip_wali_satu_anak_tetap_tampil_dan_daftar_berisi_anak_itu(): void
    {
        $aisyah = $this->anak('Aisyah Putri');
        $this->actingAs($this->wali);

        Livewire::test(PemilihAnak::class)
            ->assertSee('data-chip-anak', false)
            ->assertSee('Aisyah Putri')
            ->assertSee('AP')
            ->assertSee('data-pilih-anak="'.$aisyah->id.'"', false)
            // Profil Anak dibuat di Task 14.26; sebelum rutenya ada, tombol Profil tidak tampil.
            ->assertDontSee('>Profil<', false);
    }

    public function test_memilih_anak_menyimpan_pilihan_dan_memuat_ulang_halaman_yang_sama(): void
    {
        $this->anak('Aisyah Putri');
        $bima = $this->anak('Bima Saputra');
        $isi = html_entity_decode((string) $this->actingAs($this->wali)->get('/portal/absensi?bulan=2026-11')->assertOk()->getContent());

        $this->assertStringContainsString('"kembali":"'.str_replace('/', '\/', url('/portal/absensi?bulan=2026-11')).'"', $isi);

        Livewire::test(PemilihAnak::class)
            ->call('pilih', $bima->id)
            ->assertRedirect();
        $this->assertSame($bima->id, session(AnakWali::KUNCI_SESI));
    }

    public function test_alamat_kembali_terkunci_dan_di_luar_portal_kembali_ke_beranda(): void
    {
        $bima = $this->anak('Bima Saputra');
        $this->actingAs($this->wali);

        $komponen = Livewire::test(PemilihAnak::class);
        $this->assertSame(route('portal.beranda'), $komponen->get('kembali'));
        $komponen->call('pilih', $bima->id)->assertRedirect(route('portal.beranda'));

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(PemilihAnak::class)->set('kembali', 'https://contoh.invalid/');
    }

    public function test_sapaan_bu_atau_pak_dari_nama_orang_tua_anak(): void
    {
        $this->anak('Aisyah Putri', ['ibu_nama' => 'Rina Marlina', 'ayah_nama' => 'Dedi Saputra']);
        $anakWali = app(AnakWali::class);

        $this->assertSame('Bu Rina', $anakWali->sapaan($this->wali));

        $ayah = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Dedi']);
        $ayah->anak()->attach($this->buatMurid(['ayah_nama' => 'Dedi Saputra', 'ibu_nama' => 'Wati'])->id);
        $this->assertSame('Pak Dedi', $anakWali->sapaan($ayah));

        $lain = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Hendra Wijaya']);
        $lain->anak()->attach($this->buatMurid(['ayah_nama' => 'Bambang', 'ibu_nama' => 'Sari'])->id);
        $this->assertSame('Hendra', $anakWali->sapaan($lain));
    }

    public function test_beranda_dibuka_kartu_sambutan_ringkas_dengan_sapaan_wali(): void
    {
        $this->anak('Aisyah Putri', ['ibu_nama' => 'Rina Marlina']);

        $this->actingAs($this->wali)->get('/portal')->assertOk()
            ->assertSee('telaga-sambutan telaga-sambutan-ringkas', false)
            ->assertSee('Bu Rina')
            ->assertSee('<h1 class="mb-4 text-xl font-bold text-tinta lg:text-2xl sr-only">Beranda</h1>', false)
            ->assertDontSee('telaga-sambutan-pesan', false)
            ->assertDontSee('Masuk sebagai');
    }

    public function test_daftar_anak_dibaca_sekali_per_permintaan(): void
    {
        $this->anak('Aisyah Putri');
        $this->anak('Bima Saputra');
        $anakWali = app(AnakWali::class);

        DB::enableQueryLog();
        $anakWali->daftar($this->wali);
        $pertama = count(DB::getQueryLog());
        $anakWali->daftar($this->wali);
        $anakWali->terpilih($this->wali);
        $anakWali->murid($this->wali);
        $anakWali->sapaan($this->wali);
        $this->assertSame($pertama, count(DB::getQueryLog()), 'Pembacaan kedua dan seterusnya tanpa kueri.');
        DB::disableQueryLog();
    }
}
