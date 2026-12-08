<?php

namespace Tests\Feature\Beranda;

use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kerangka dan susunan situs sekolah: bilah atas, tombol, pembatas, dan kaki halaman (spec 9.2, ui 9).
 */
class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    private function atur(KunciPengaturan $kunci, mixed $nilai): void
    {
        BarisPengaturan::query()->updateOrCreate(['kunci' => $kunci->value], ['nilai' => $nilai]);
        app(Pengaturan::class)->lupakan();
    }

    public function test_menu_hanya_memuat_bagian_yang_tampil(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('aria-label="Bagian halaman"', false)
            ->assertSee('href="#ppdb"', false)
            ->assertDontSee('href="#profil"', false)
            ->assertDontSee('href="#berita"', false)
            ->assertDontSee('href="#galeri"', false)
            ->assertDontSee('href="#kontak"', false)
            ->assertDontSee('Datang ke sekolah');

        $this->atur(KunciPengaturan::SitusVisi, 'Visi contoh');
        $this->atur(KunciPengaturan::Alamat, 'Jalan Contoh 1');

        $this->get('/')
            ->assertSee('href="#profil"', false)
            ->assertSee('href="#kontak"', false)
            ->assertSee('Datang ke sekolah');
    }

    public function test_pembatas_kedua_hanya_ada_jika_kontak_tampil_dan_idnya_berbeda(): void
    {
        $isi = (string) $this->get('/')->getContent();
        $this->assertSame(1, preg_match_all('/<pattern id="pola-motif-/', $isi));

        $this->atur(KunciPengaturan::Alamat, 'Jalan Contoh 1');
        $isi = (string) $this->get('/')->getContent();

        preg_match_all('/<pattern id="(pola-motif-[^"]+)"/', $isi, $cocok);
        $this->assertCount(2, array_unique($cocok[1]));
    }

    public function test_kaki_halaman_memuat_sekolah_yayasan_dan_npsn(): void
    {
        $this->get('/')->assertDontSee('NPSN');

        $this->atur(KunciPengaturan::NamaSekolah, 'RA Contoh');
        $this->atur(KunciPengaturan::NamaYayasan, 'Yayasan Contoh');
        $this->atur(KunciPengaturan::Npsn, '12345678');

        $this->get('/')->assertSee('RA Contoh, Yayasan Contoh')->assertSee('NPSN 12345678');
    }

    public function test_tamu_melihat_masuk_dan_akun_melihat_buka_telaga(): void
    {
        $this->get('/')->assertSee('href="'.route('login').'"', false)->assertDontSee('Buka TELAGA');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create())->get('/')->assertOk()
            ->assertSee('Buka TELAGA')
            ->assertSee('href="'.url('/staf').'"', false)
            ->assertDontSee('href="'.route('login').'"', false);

        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach(Murid::factory()->create()->id);

        $this->actingAs($wali)->get('/')->assertSee('href="'.route('portal.beranda').'"', false);
    }

    public function test_halaman_berita_memakai_bilah_atas_yang_sama(): void
    {
        $this->get(route('berita.daftar'))->assertOk()
            ->assertSee('aria-label="Bagian halaman"', false)
            ->assertSee('href="'.route('beranda').'#ppdb"', false)
            ->assertSee('role="switch"', false)
            ->assertSee('Sistem informasi sekolah');
    }

    public function test_kalimat_sesudah_kata_berganti_pindah_baris(): void
    {
        $this->blade('<x-landing.kata-berganti kalimat="Anak {kata} gembira" :kata="[\'belajar\']" />')
            ->assertSee('<br>gembira', false);

        // Tanda baca yang menempel pada kata tidak dipisahkan.
        $this->blade('<x-landing.kata-berganti kalimat="Ayo {kata}!" :kata="[\'belajar\']" />')
            ->assertDontSee('<br>', false);
    }
}
