<?php

namespace Tests\Feature\Kesiswaan;

use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Kesiswaan\KelengkapanMurid;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Kerangka profil di halaman Lihat Murid (Task 11.7): kepala profil, tab yang diingat di alamat, kartu kecil, lencana
 * kelengkapan, relation manager sebagai tab, dan batas data yang tetap berlaku.
 */
class ProfilMuridTest extends TestCase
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

    public function test_kepala_profil_memuat_nama_status_dan_baris_keterangan(): void
    {
        $kelas = $this->buatKelas($this->buatTahun(2026, StatusTahunAjaran::Aktif), 'Kelas Melati');
        $murid = $this->buatMurid(['nama_lengkap' => 'Siti Aminah', 'nis' => '2601001', 'nisn' => '0012345678', 'tanggal_lahir' => '2021-03-03']);
        $this->tempatkan($murid, $kelas, '2026-07-12');
        $this->sebagai(PeranBawaan::Operator);

        $this->get("/staf/murid/{$murid->id}")
            ->assertOk()
            ->assertSee('telaga-profil-kepala', false)
            ->assertSeeInOrder(['Siti Aminah', 'Aktif', 'NIS 2601001', 'NISN 0012345678', 'Kelas Kelas Melati', '5 tahun'])
            // Foto kosong: tampil inisial nama.
            ->assertSee('telaga-profil-inisial', false)
            ->assertSee('SA');
    }

    public function test_foto_murid_tampil_bulat_lewat_rute_berkas(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Siti Aminah', 'foto' => 'foto-murid/contoh.jpg']);
        $this->sebagai(PeranBawaan::Operator);

        $this->get("/staf/murid/{$murid->id}")
            ->assertOk()
            ->assertSee('telaga-profil-foto', false)
            ->assertSee('rounded-full', false)
            ->assertSee(route('berkas', ['jenis' => 'foto-murid', 'id' => $murid->slug, 'v' => md5('foto-murid/contoh.jpg')]), false)
            ->assertDontSee('telaga-profil-inisial', false);
    }

    public function test_halaman_memuat_semua_tab_berurutan_dan_judul_halaman_penanda_jenis(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Siti Aminah']);
        $this->sebagai(PeranBawaan::Operator);

        $this->get("/staf/murid/{$murid->id}")
            ->assertOk()
            ->assertSeeInOrder(['Ringkasan', 'Orang Tua/Wali', 'Keterangan Lain', 'Data Tambahan', 'Buku Induk', 'Riwayat Kelas', 'Surat'])
            ->assertSee('telaga-profil-tab', false)
            ->assertSee('telaga-profil-kartu', false)
            ->assertSee('Kelahiran')
            ->assertSee('Identitas Resmi')
            ->assertSee('fi-header-heading', false)
            ->assertSee('Profil Murid');
    }

    public function test_tab_diingat_di_alamat_halaman(): void
    {
        $murid = $this->buatMurid();
        $this->sebagai(PeranBawaan::Operator);

        $this->get("/staf/murid/{$murid->id}?tab=buku-induk")->assertOk()->assertSee('x-data', false);

        $halaman = Livewire::withQueryParams(['tab' => 'buku-induk'])->test(LihatMurid::class, ['record' => $murid->id]);
        $halaman->assertOk();
    }

    public function test_riwayat_kelas_surat_dan_keuangan_tampil_sebagai_tab_di_lihat_tetapi_tidak_di_ubah(): void
    {
        $murid = $this->buatMurid();
        $this->sebagai(PeranBawaan::Operator);

        $lihat = Livewire::test(LihatMurid::class, ['record' => $murid->id])->instance();
        $this->assertInstanceOf(LihatMurid::class, $lihat);
        // Riwayat Kelas dan Surat; Tagihan, Pembayaran, dan Keringanan ada di dalam tab Keuangan (Task 14.20).
        $this->assertCount(2, $lihat->getCachedRelationManagers());
        $this->get("/staf/murid/{$murid->id}")->assertOk()->assertSee('Ringkasan Keuangan');

        $this->get("/staf/murid/{$murid->id}/ubah")->assertOk()->assertDontSee('Riwayat Kelas')->assertDontSee('Surat Keluar');
    }

    public function test_lencana_tab_menghitung_isian_wajib_yang_belum_lengkap(): void
    {
        $lengkap = $this->buatMurid(['nama_lengkap' => 'Lengkap', 'nis' => '2601', 'nisn' => '0012345678', 'nik' => '3215010101200002']);
        $kosong = $this->buatMurid(['nama_lengkap' => 'Kosong', 'nis' => null, 'nisn' => null, 'nik' => null]);

        // NIS wajib bagi murid Aktif, sedangkan NISN yang kosong menunggu EMIS dan tidak dihitung merah (Task 14.15).
        $this->assertEqualsCanonicalizing(['nis', 'nik'], array_values(array_intersect(app(KelengkapanMurid::class)->kunciWajibKosong($kosong), ['nis', 'nisn', 'nik'])));
        $this->assertNotContains('nis', app(KelengkapanMurid::class)->kunciWajibKosong($lengkap));

        $this->sebagai(PeranBawaan::Operator);
        $kunciRingkasan = ['nis', 'nik', 'no_kk', 'tempat_lahir', 'tanggal_lahir', 'anak_ke', 'jumlah_saudara', 'kewarganegaraan', 'agama', 'kode_wilayah', 'alamat_jalan', 'alamat_rt', 'alamat_rw'];

        // Lencana Ringkasan sama dengan jumlah isian wajib ringkasan yang kosong, dan hilang bila tidak ada yang kosong.
        foreach ([$kosong, $lengkap] as $murid) {
            $jumlah = count(array_intersect(app(KelengkapanMurid::class)->kunciWajibKosong($murid), $kunciRingkasan));
            $html = (string) $this->get("/staf/murid/{$murid->id}")->assertOk()->getContent();
            $pola = '/Ringkasan\s*<\/span>\s*<span[^>]*fi-badge[^>]*>.{0,200}?>\s*'.$jumlah.'\s*</s';

            if ($jumlah > 0) {
                $this->assertMatchesRegularExpression($pola, $html);
            } else {
                $this->assertDoesNotMatchRegularExpression('/Ringkasan\s*<\/span>\s*<span[^>]*fi-badge/s', $html);
            }
        }

        $this->assertGreaterThanOrEqual(2, count(array_intersect(app(KelengkapanMurid::class)->kunciWajibKosong($kosong), $kunciRingkasan)));
    }

    public function test_kartu_wali_hanya_tampil_bila_ayah_dan_ibu_tidak_ada(): void
    {
        $biasa = $this->buatMurid(['nama_lengkap' => 'Anak Biasa', 'wali_nama' => 'Wali Tersembunyi']);
        $yatim = $this->buatMurid([
            'nama_lengkap' => 'Anak Yatim Piatu',
            'ayah_status' => StatusOrangTua::Meninggal,
            'ibu_status' => StatusOrangTua::Meninggal,
            'wali_nama' => 'Paman Wali',
        ]);
        $this->sebagai(PeranBawaan::Operator);

        $this->get("/staf/murid/{$biasa->id}")->assertOk()->assertDontSee('Identitas Wali')->assertDontSee('Wali Tersembunyi');
        $this->get("/staf/murid/{$yatim->id}")->assertOk()->assertSee('Identitas Wali')->assertSee('Paman Wali');
    }

    public function test_murid_bukan_aktif_menampilkan_status_dan_tab_data_tambahan_tetap_ada(): void
    {
        $lulus = Murid::factory()->sudahKeluar(StatusMurid::Lulus)->create(['nama_lengkap' => 'Dedi Lulus']);
        $this->sebagai(PeranBawaan::Operator);

        $this->get("/staf/murid/{$lulus->id}")->assertOk()->assertSee('Dedi Lulus')->assertSee('Lulus')->assertSee('Data Tambahan');
    }

    public function test_koordinat_rumah_tidak_tampil_bagi_wali_kelas_tetapi_tampil_bagi_pemegang_lihat(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $kelas = $this->buatKelas($tahun, 'A1');
        $murid = $this->buatMurid(['nama_lengkap' => 'Anak Kelas', 'lintang' => '-6.1234567', 'bujur' => '107.1234567']);
        $this->tempatkan($murid, $kelas, '2026-07-12');

        $guru = $this->sebagai(PeranBawaan::Guru);
        $this->buatPenugasan($kelas, $guru, JenisPenugasan::WaliKelas, '2026-07-12');
        $this->get("/staf/murid/{$murid->id}")->assertOk()->assertDontSee('-6.1234567');

        $this->sebagai(PeranBawaan::Operator);
        $this->get("/staf/murid/{$murid->id}")->assertOk()->assertSee('-6.1234567, 107.1234567');
    }

    public function test_batas_data_guru_tetap_berlaku_pada_profil(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $kelasSaya = $this->buatKelas($tahun, 'A1');
        $kelasLain = $this->buatKelas($tahun, 'A2');
        $muridLain = $this->buatMurid(['nama_lengkap' => 'Murid Lain']);
        $this->tempatkan($muridLain, $kelasLain, '2026-07-12');
        $guru = $this->sebagai(PeranBawaan::Guru);
        $this->buatPenugasan($kelasSaya, $guru, JenisPenugasan::WaliKelas, '2026-07-12');

        $this->get("/staf/murid/{$muridLain->id}")->assertNotFound();
    }

    public function test_tab_menyebut_isian_wajib_yang_belum_diisi_dan_menandainya(): void
    {
        $murid = $this->buatMurid(['nisn' => '0012345678', 'nik' => null, 'alamat_rt' => null, 'ayah_status' => StatusOrangTua::Hidup, 'ayah_nama' => null]);
        $this->sebagai(PeranBawaan::Operator);

        $this->get("/staf/murid/{$murid->id}")
            ->assertOk()
            // NISN terisi, sehingga daftar tab Ringkasan dimulai dari NIK.
            ->assertSee('Belum diisi: NIK')
            ->assertDontSee('Belum diisi: NISN')
            ->assertSeeInOrder(['Belum diisi: NIK', 'RT', 'Nama ayah'])
            ->assertSee('telaga-belum-diisi', false);
    }
}
