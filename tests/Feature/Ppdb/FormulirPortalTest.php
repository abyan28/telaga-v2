<?php

namespace Tests\Feature\Ppdb;

use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Ppdb\FormulirPendaftaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Formulir PPDB di kerangka portal wali (Task 14.28): menu PPDB aktif, pil lompat bagian, bilah aksi yang menempel,
 * dialog meninggalkan formulir, dan tampilan staf yang tidak berubah.
 */
class FormulirPortalTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private PeriodePpdb $periode;

    private Akun $wali;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-05 09:00:00');
        Storage::fake('local');

        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->periode = $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);
        $this->wali = Akun::factory()->create();
        $this->buatWilayahUji();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function draf(): Pendaftaran
    {
        return $this->buatPendaftaran($this->periode, StatusPendaftaran::Draf, akun: $this->wali, ubah: ['nama_lengkap' => 'Budi Draf']);
    }

    public function test_formulir_wali_tampil_di_kerangka_portal_dengan_menu_ppdb_aktif(): void
    {
        $draf = $this->draf();
        $halaman = $this->actingAs($this->wali)->get(route('ppdb.formulir.ubah', $draf))->assertOk();

        $halaman->assertSee('Menu portal')->assertSee('Remah roti')->assertSee('Formulir Pendaftaran')
            ->assertSee('Kembali ke Daftar Pendaftaran')->assertSee('Draf')
            ->assertSee(route('portal.pendaftaran'), false);
        // Butir PPDB di sidebar dan menu bawah ditandai halaman aktif.
        $this->assertGreaterThanOrEqual(2, substr_count((string) $halaman->getContent(), 'aria-current="page"'));
        // Hanya satu judul h1 (milik kerangka, untuk pembaca layar).
        $this->assertSame(1, substr_count((string) $halaman->getContent(), '<h1'));
    }

    public function test_formulir_baru_juga_di_kerangka_portal(): void
    {
        $this->actingAs($this->wali)->get(route('ppdb.formulir.baru'))->assertOk()->assertSee('Menu portal')->assertSeeHtml('data-pil-bagian');
    }

    public function test_pil_lompat_menuju_kartu_yang_ada_dan_kartu_wali_hanya_bila_perlu(): void
    {
        $draf = $this->draf();
        $this->actingAs($this->wali);

        $halaman = $this->get(route('ppdb.formulir.ubah', $draf))->assertOk();
        foreach (['identitas', 'alamat', 'ayah', 'ibu', 'keterangan', 'dokumen'] as $kunci) {
            $halaman->assertSeeHtml('href="#bagian-'.$kunci.'"')->assertSeeHtml('id="bagian-'.$kunci.'"');
        }
        $halaman->assertDontSeeHtml('href="#bagian-wali"')->assertSeeInOrder(['A. Identitas Anak', 'Alamat Anak', 'B. Ayah', 'C. Ibu', 'D. Keterangan Lain', 'E. Dokumen']);

        $komponen = Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $draf])
            ->set('isian.ayah_status', StatusOrangTua::Meninggal->value)
            ->set('isian.ibu_status', StatusOrangTua::Meninggal->value);
        $komponen->assertSeeHtml('href="#bagian-wali"')->assertSeeHtml('id="bagian-wali"');
    }

    public function test_bilah_aksi_dialog_dan_penanda_ada_untuk_formulir_yang_dapat_diubah(): void
    {
        $draf = $this->draf();

        $this->actingAs($this->wali)->get(route('ppdb.formulir.ubah', $draf))->assertOk()
            ->assertSeeHtml('data-bilah-aksi')->assertSee('Simpan Draf')->assertSee('Kirim Formulir')
            ->assertSeeHtml('data-belum-disimpan')->assertSee('Perubahan belum disimpan')
            ->assertSee('Isian belum disimpan')->assertSee('Tetap di Sini')->assertSee('Tinggalkan Tanpa Menyimpan')->assertSee('Simpan Draf dan Lanjutkan');
    }

    public function test_formulir_yang_sudah_dikirim_tanpa_bilah_aksi_dan_dialog(): void
    {
        $kirim = $this->buatPendaftaran($this->periode, StatusPendaftaran::Dikirim, akun: $this->wali, ubah: ['nomor' => '2027-0001']);

        $this->actingAs($this->wali)->get(route('ppdb.formulir.ubah', $kirim))->assertOk()->assertSee('Menu portal')
            ->assertDontSeeHtml('data-bilah-aksi')->assertDontSee('Isian belum disimpan')->assertDontSeeHtml('data-belum-disimpan');
    }

    public function test_staf_yang_mengisi_atas_nama_wali_dan_pembetulan_tetap_tampilan_lama(): void
    {
        $draf = $this->draf();
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        $this->actingAs($operator)->get(route('ppdb.formulir.ubah', $draf))->assertOk()
            ->assertDontSee('Menu portal')->assertDontSeeHtml('data-pil-bagian')->assertDontSee('Isian belum disimpan')->assertDontSeeHtml('data-bilah-aksi')
            ->assertSee('Kembali ke Periksa Pendaftaran');

        $kirim = $this->buatPendaftaran($this->periode, StatusPendaftaran::Dikirim, akun: $this->wali, ubah: ['nomor' => '2027-0002']);
        $this->actingAs($operator)->get(route('ppdb.formulir.betulkan', $kirim))->assertOk()->assertDontSee('Menu portal')->assertSee('Simpan Pembetulan');
    }

    public function test_simpan_draf_lalu_menyimpan_dan_pindah_ke_tujuan_di_situs_ini(): void
    {
        $this->actingAs($this->wali);

        Livewire::test(FormulirPendaftaran::class)
            ->set('isian.nama_lengkap', 'Budi Santoso')
            ->call('simpanDrafLalu', '/portal/akun')
            ->assertRedirect('/portal/akun')
            ->assertDispatched('formulir-tersimpan');

        $this->assertSame('Budi Santoso', Pendaftaran::query()->sole()->nama_lengkap);
    }

    public function test_tujuan_di_luar_situs_diganti_ke_daftar_pendaftaran(): void
    {
        $this->actingAs($this->wali);

        foreach (['https://situs-lain.example/jebakan', '//situs-lain.example/jebakan', "/portal\r\nLocation: https://situs-lain.example", 'javascript:alert(1)'] as $tujuan) {
            Pendaftaran::query()->delete();
            Livewire::test(FormulirPendaftaran::class)
                ->set('isian.nama_lengkap', 'Budi Santoso')
                ->call('simpanDrafLalu', $tujuan)
                ->assertRedirect(route('portal.pendaftaran'));
        }

        Livewire::test(FormulirPendaftaran::class)->set('isian.nama_lengkap', 'Budi Santoso')
            ->call('simpanDrafLalu', 'http://'.parse_url((string) config('app.url'), PHP_URL_HOST).'/portal/akun')
            ->assertRedirect('http://'.parse_url((string) config('app.url'), PHP_URL_HOST).'/portal/akun');
    }

    public function test_simpan_draf_lalu_yang_gagal_tetap_di_formulir(): void
    {
        $this->actingAs($this->wali);

        Livewire::test(FormulirPendaftaran::class)
            ->set('isian.nik', '123')
            ->call('simpanDrafLalu', '/portal/akun')
            ->assertNoRedirect()
            ->assertNotDispatched('formulir-tersimpan');

        $this->assertSame(0, Pendaftaran::query()->count());
    }
}
