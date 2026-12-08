<?php

namespace Tests\Feature\Beranda;

use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Support\Beranda\IsiSitus;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kerangka dan susunan situs sekolah: bilah atas, bagian baru, ombak, dan kaki halaman (spec 9.2, 9.5; ui 9).
 */
class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    private function atur(KunciPengaturan $kunci, mixed $nilai): void
    {
        BarisPengaturan::query()->updateOrCreate(['kunci' => $kunci->value], ['nilai' => $nilai]);
        app(Pengaturan::class)->lupakan();
    }

    /**
     * Mengisi kelima bagian baru dengan satu atau dua baris.
     */
    private function isiBagianBaru(): void
    {
        $this->atur(KunciPengaturan::SitusProgramKelas, [['usia' => 'Usia 4–5 tahun', 'nama' => 'Kelompok Uji', 'keterangan' => 'Kelas pertama.', 'poin' => ['Poin uji']]]);
        $this->atur(KunciPengaturan::SitusKegiatan, [['ikon' => 'music', 'judul' => 'Kegiatan Uji', 'keterangan' => null]]);
        $this->atur(KunciPengaturan::SitusJadwalHarian, [
            ['jam' => '09:00', 'kegiatan' => 'Jadwal Siang', 'keterangan' => null],
            ['jam' => '07:30', 'kegiatan' => 'Jadwal Pagi', 'keterangan' => 'Datang.'],
        ]);
        $this->atur(KunciPengaturan::SitusPembiasaan, [['gambar' => 'doa', 'judul' => 'Pembiasaan Uji', 'keterangan' => 'Berdoa.']]);
        $this->atur(KunciPengaturan::SitusFasilitas, [['gambar' => 'kebun', 'nama' => 'Fasilitas Uji', 'keterangan' => null]]);
    }

    public function test_menu_hanya_memuat_bagian_yang_tampil(): void
    {
        // Kontak selalu tampil karena nomor WhatsApp punya bawaan.
        $this->get('/')->assertOk()
            ->assertSee('aria-label="Bagian halaman"', false)
            ->assertSee('href="#ppdb"', false)
            ->assertSee('href="#kontak"', false)
            ->assertSee('Datang ke sekolah')
            ->assertDontSee('href="#profil"', false)
            ->assertDontSee('href="#program"', false)
            ->assertDontSee('href="#sehari"', false)
            ->assertDontSee('href="#berita"', false)
            ->assertDontSee('href="#galeri"', false);

        $this->atur(KunciPengaturan::SitusVisi, 'Visi contoh');
        $this->isiBagianBaru();

        $this->get('/')
            ->assertSee('href="#profil"', false)
            ->assertSee('href="#program"', false)
            ->assertSee('href="#sehari"', false)
            ->assertSee('aria-label="Menu ponsel"', false);
    }

    public function test_bagian_baru_tampil_jika_diisi_dan_tidak_tampil_jika_kosong(): void
    {
        $bagian = ['program', 'kegiatan', 'sehari', 'pembiasaan', 'fasilitas'];
        $kosong = $this->get('/');

        foreach ($bagian as $satu) {
            $kosong->assertDontSee('data-bagian="'.$satu.'"', false);
        }

        $this->isiBagianBaru();
        $isi = $this->get('/');

        foreach ($bagian as $satu) {
            $isi->assertSee('data-bagian="'.$satu.'"', false);
        }

        $isi->assertSee('Kelompok Uji')->assertSee('Poin uji')->assertSee('Kegiatan Uji')->assertSee('Pembiasaan Uji')->assertSee('Fasilitas Uji')
            ->assertSee('Dua kelompok, satu langkah menuju SD')
            // Jadwal ditampilkan urut jam, dengan titik sebagai pemisah jam dan menit.
            ->assertSeeInOrder(['07.30', 'Jadwal Pagi', '09.00', 'Jadwal Siang']);
    }

    public function test_judul_bagian_dari_operator_menggantikan_bawaan(): void
    {
        $this->isiBagianBaru();
        $this->atur(KunciPengaturan::SitusJudulBagian, ['program' => ['judul' => 'Kelas Kami', 'pengantar' => 'Pengantar kelas.'], 'ajakan' => ['judul' => 'Ayo bergabung']]);

        $this->get('/')->assertSee('Kelas Kami')->assertSee('Pengantar kelas.')->assertDontSee('Dua kelompok, satu langkah menuju SD')
            ->assertSee('Ayo bergabung')
            // Bagian yang tidak diisi tetap memakai bawaan.
            ->assertSee('Belajar lewat bermain, setiap hari');
    }

    public function test_ombak_hanya_di_antara_bagian_yang_latarnya_berbeda(): void
    {
        // Pembuka (latar), PPDB (hijau), Kontak (latar): dua ombak.
        $this->assertSame(2, substr_count((string) $this->get('/')->getContent(), 'class="ombak'));

        // Program Kelas berlatar sama dengan pembuka, jadi tidak menambah ombak di atasnya.
        $this->atur(KunciPengaturan::SitusProgramKelas, [['nama' => 'Kelompok A']]);
        $this->assertSame(2, substr_count((string) $this->get('/')->getContent(), 'class="ombak'));

        // Pembiasaan (krem) di antara Program (latar) dan PPDB (hijau): satu ombak bertambah.
        $this->atur(KunciPengaturan::SitusPembiasaan, [['gambar' => 'doa', 'judul' => 'Berdoa']]);
        $this->assertSame(3, substr_count((string) $this->get('/')->getContent(), 'class="ombak'));
    }

    public function test_tanpa_foto_dan_karya_tampil_ilustrasi_sekolah_dan_karya_contoh(): void
    {
        $this->get('/')->assertSee('data-gerbang="ilustrasi"', false)
            ->assertSee('Contoh gambar karya anak')
            ->assertDontSee('data-karya', false);
    }

    public function test_langkah_mendaftar_memuat_biaya_pendaftaran_bila_ada(): void
    {
        $jenis = JenisTagihan::berkode(KodeJenisTagihan::BiayaPendaftaran);
        $jenis->update(['aktif' => false]);

        $this->get('/')->assertSee('Langkah mendaftar')->assertSee('Transfer biaya pendaftaran dan unggah buktinya.');

        $jenis->update(['aktif' => true, 'nominal_bawaan' => 125000]);

        $this->get('/')->assertSee('Transfer Rp125.000 dan unggah buktinya.');
    }

    public function test_tombol_media_sosial_berurutan_dan_memakai_alamat_pengaturan(): void
    {
        $this->assertSame(['whatsapp', 'instagram', 'facebook', 'youtube'], array_column(app(IsiSitus::class)->medsos(), 'jenis'));

        $this->atur(KunciPengaturan::KontakWhatsapp, '0812 3456 7890');
        $this->atur(KunciPengaturan::MedsosInstagram, 'https://www.instagram.com/akun_uji');

        $this->get('/')->assertSee('href="https://wa.me/6281234567890"', false)
            ->assertSee('href="https://www.instagram.com/akun_uji"', false)
            ->assertSee('aria-label="YouTube', false);
    }

    public function test_peta_google_maps_tertutup_sampai_diklik(): void
    {
        $this->get('/')->assertSee('https://maps.google.com/maps?q=-6.3629569,107.378227', false)
            ->assertSee('class="peta-penutup"', false)
            ->assertSee('Buka Google Maps');
    }

    public function test_kaki_halaman_memuat_sekolah_yayasan_npsn_dan_hak_cipta(): void
    {
        $this->get('/')->assertDontSee('NPSN');

        $this->atur(KunciPengaturan::NamaSekolah, 'RA Contoh');
        $this->atur(KunciPengaturan::NamaYayasan, 'Yayasan Contoh');
        $this->atur(KunciPengaturan::Npsn, '12345678');

        $this->get('/')->assertSee('Yayasan Contoh')->assertSee('NPSN 12345678')
            ->assertSee('© '.now()->year.' RA Contoh. Hak cipta dilindungi.')
            ->assertSee('Kenalkan si kecil pada Al Kautsar');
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

    public function test_halaman_berita_memakai_kerangka_yang_sama(): void
    {
        $this->get(route('berita.daftar'))->assertOk()
            ->assertSee('aria-label="Bagian halaman"', false)
            ->assertSee('href="'.route('beranda').'#ppdb"', false)
            ->assertSee('role="switch"', false)
            ->assertSee('Hak cipta dilindungi.');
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
