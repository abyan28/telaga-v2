<?php

namespace Tests\Feature\Wali;

use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Ppdb\KodeJenisDokumen;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Portal\PemilihAnak;
use App\Models\Kesiswaan\DokumenMurid;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Halaman Profil Anak di portal wali (Task 14.26, keputusan 135): lima tab baca saja dan batas data anak tertaut.
 */
class ProfilAnakPortalTest extends TestCase
{
    use DataMuridUji;
    use RefreshDatabase;

    private Akun $wali;

    private Murid $aisyah;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Siti Rahma']);
        $this->aisyah = $this->buatMurid([
            'nama_lengkap' => 'Aisyah Putri', 'nama_panggilan' => 'Aisyah', 'nis' => '2026001', 'tempat_lahir' => 'Bandung',
            'ayah_nama' => 'Budi Santoso', 'ibu_nama' => 'Siti Rahma', 'ibu_no_hp' => '081234567890',
        ]);
        $this->wali->anak()->attach($this->aisyah->id);
        $this->actingAs($this->wali);
    }

    public function test_wali_membuka_profil_anaknya_dengan_lima_tab_tanpa_buku_induk(): void
    {
        $halaman = $this->get(route('portal.profil-anak', $this->aisyah->slug))->assertOk();

        $halaman->assertSee('Profil Aisyah')->assertSee('Aisyah Putri')->assertSee('Bandung')->assertSee('2026001');
        foreach (['biodata', 'orang-tua', 'keterangan-lain', 'data-tambahan', 'dokumen'] as $kunci) {
            $halaman->assertSeeHtml('data-tab="'.$kunci.'"')->assertSeeHtml('data-panel="'.$kunci.'"');
        }
        $halaman->assertDontSee('Buku Induk')
            ->assertSeeHtml('data-info-sekolah')->assertSee('Hubungi sekolah untuk memperbaiki data')
            ->assertSee('Identitas Ayah')->assertSee('Budi Santoso')->assertSee('Identitas Ibu')->assertSee('081234567890');
    }

    public function test_hanya_anak_tertaut_yang_dapat_dibuka(): void
    {
        $bima = $this->buatMurid(['nama_lengkap' => 'Bima Santoso']);
        $asing = $this->buatMurid(['nama_lengkap' => 'Anak Orang Lain']);
        $this->wali->anak()->attach($bima->id);

        $this->get(route('portal.profil-anak', $bima->slug))->assertOk()->assertSee('Bima Santoso');
        $this->get(route('portal.profil-anak', $asing->slug))->assertNotFound();
        // Alamat dengan angka id, slug yang tidak ada, atau bentuk yang salah tidak menemukan apa pun.
        $this->get('/portal/anak/'.$bima->id)->assertNotFound();
        $this->get('/portal/anak/abcdefghijkl')->assertNotFound();
        $this->get('/portal/anak/ABC')->assertNotFound();
    }

    public function test_anak_yang_sudah_lulus_tetap_dapat_dilihat_tanpa_tombol_ubah_data_tambahan(): void
    {
        $lulus = $this->buatMurid(['nama_lengkap' => 'Cahya Lulus', 'status' => StatusMurid::Lulus, 'tanggal_keluar' => '2026-06-30']);
        $this->wali->anak()->attach($lulus->id);

        $this->get(route('portal.profil-anak', $lulus->slug))->assertOk()->assertSee('Cahya Lulus')->assertDontSee('Ubah Data Tambahan');
        $this->get(route('portal.profil-anak', $this->aisyah->slug))->assertOk()->assertSee('Ubah Data Tambahan')->assertSee(route('portal.data-tambahan', $this->aisyah->slug), false);
    }

    public function test_murid_baru_otomatis_diberi_slug_acak_unik(): void
    {
        $a = $this->buatMurid();
        $b = $this->buatMurid();

        $this->assertMatchesRegularExpression('/^[a-z0-9]{12}$/', $a->slug);
        $this->assertNotSame($a->slug, $b->slug);
    }

    public function test_tamu_dialihkan_dan_akun_tanpa_anak_tidak_menemukan_halaman(): void
    {
        auth()->logout();
        $this->get(route('portal.profil-anak', $this->aisyah->slug))->assertRedirect(route('login'));

        $calon = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->actingAs($calon)->get(route('portal.profil-anak', $this->aisyah->slug))->assertNotFound();
    }

    public function test_nisn_kosong_ditulis_menunggu_emis_dan_ada_lencana_kelengkapan(): void
    {
        $this->get(route('portal.profil-anak', $this->aisyah->slug))->assertSee('Menunggu EMIS')->assertSee('Belum lengkap');

        $this->aisyah->update(['nisn' => '0123456789']);
        $this->get(route('portal.profil-anak', $this->aisyah->slug))->assertSee('0123456789')->assertDontSee('Menunggu EMIS');
    }

    public function test_kartu_wali_hanya_tampil_bila_ayah_dan_ibu_tiada(): void
    {
        $this->get(route('portal.profil-anak', $this->aisyah->slug))->assertDontSee('Identitas Wali');

        $this->aisyah->update(['ayah_status' => StatusOrangTua::Meninggal, 'ibu_status' => StatusOrangTua::Meninggal, 'wali_nama' => 'Paman Hasan']);
        $this->get(route('portal.profil-anak', $this->aisyah->slug))->assertSee('Identitas Wali')->assertSee('Paman Hasan');
    }

    public function test_dokumen_dibuka_lewat_rute_berkas_privat_dan_belum_ada_ditulis_belum_ada(): void
    {
        $this->get(route('portal.profil-anak', $this->aisyah->slug))->assertSeeHtml('data-dokumen-kosong');

        Storage::disk('local')->put('dokumen/kk.pdf', 'pdf');
        Storage::disk('local')->put('dokumen/akta.jpg', 'jpg');
        $kk = DokumenMurid::query()->create(['murid_id' => $this->aisyah->id, 'jenis' => KodeJenisDokumen::KartuKeluarga, 'berkas' => 'dokumen/kk.pdf', 'nama_berkas_asli' => 'kk-keluarga.pdf', 'ukuran' => 2048, 'diunggah_oleh_id' => $this->wali->id]);
        $akta = DokumenMurid::query()->create(['murid_id' => $this->aisyah->id, 'jenis' => KodeJenisDokumen::AktaKelahiran, 'berkas' => 'dokumen/akta.jpg', 'nama_berkas_asli' => 'akta-aisyah.jpg', 'ukuran' => 4096, 'diunggah_oleh_id' => $this->wali->id]);

        $halaman = $this->get(route('portal.profil-anak', $this->aisyah->slug))->assertOk();
        $halaman->assertSee('kk-keluarga.pdf')->assertSee('Buka PDF')->assertSee('akta-aisyah.jpg')->assertSee('Perbesar Akta Kelahiran')
            ->assertSee('/berkas/dokumen-murid/'.$kk->slug, false)->assertSee('/berkas/dokumen-murid/'.$akta->slug, false)
            ->assertDontSee('/storage/', false)->assertDontSeeHtml('data-dokumen-kosong');

        // Berkasnya benar-benar dapat dibuka wali lewat rute berkas, dan tidak oleh wali lain.
        $this->get(route('berkas', ['jenis' => 'dokumen-murid', 'id' => $kk->slug]))->assertOk();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create())->get(route('berkas', ['jenis' => 'dokumen-murid', 'id' => $kk->slug]))->assertForbidden();
    }

    public function test_tombol_profil_di_chip_anak_menuju_halaman_profil(): void
    {
        Livewire::test(PemilihAnak::class)->assertSee(route('portal.profil-anak', $this->aisyah->slug), false);
    }

    public function test_remah_roti_memuat_akun_sebagai_induk(): void
    {
        $this->get(route('portal.profil-anak', $this->aisyah->slug))->assertSee('Remah roti')->assertSeeInOrder(['Akun', 'Profil Aisyah']);
    }
}
