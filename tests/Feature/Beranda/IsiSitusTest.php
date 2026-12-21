<?php

namespace Tests\Feature\Beranda;

use App\Actions\Beranda\SimpanFotoKartu;
use App\Actions\Beranda\SimpanFotoPembuka;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Beranda\GambarPembiasaan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Beranda\IsiHalaman;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Support\Beranda\IsiSitus;
use App\Support\Pengaturan;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Isi landing page yang diatur Operator (spec 9.1, alur 13).
 */
class IsiSitusTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private Akun $operator;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    private function atur(KunciPengaturan $kunci, mixed $nilai): void
    {
        BarisPengaturan::query()->updateOrCreate(['kunci' => $kunci->value], ['nilai' => $nilai]);
        app(Pengaturan::class)->lupakan();
    }

    /**
     * @param  array<string, mixed>  $nilai
     */
    private function simpan(array $nilai): void
    {
        app(SimpanPengaturan::class)->isiSitus($this->operator, $nilai);
    }

    public function test_halaman_hanya_untuk_pemegang_izin_situs(): void
    {
        foreach ([PeranBawaan::Operator, PeranBawaan::Admin] as $peran) {
            $this->actingAs(Akun::factory()->berperan($peran)->create())->get(IsiHalaman::getUrl())->assertOk();
        }

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru] as $peran) {
            $this->actingAs(Akun::factory()->berperan($peran)->create())->get(IsiHalaman::getUrl())->assertForbidden();
        }
    }

    public function test_tab_kontak_memuat_peta_lokasi_sekolah_tanpa_tombol_lokasi_saya(): void
    {
        $this->actingAs($this->operator)->get(IsiHalaman::getUrl())->assertOk()
            ->assertSee('Peta untuk memilih lokasi sekolah di situs')
            ->assertSee('data.titik_peta.lintang')
            ->assertDontSee('Pakai Lokasi Saya');
    }

    public function test_peran_lain_tidak_dapat_menyimpan_lewat_action(): void
    {
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();

        $this->expectException(AuthorizationException::class);
        app(SimpanPengaturan::class)->isiSitus($guru, [KunciPengaturan::SitusVisi->value => 'Visi']);
    }

    public function test_kunci_di_luar_situs_ditolak(): void
    {
        $this->expectException(ValidationException::class);
        $this->simpan([KunciPengaturan::NamaSekolah->value => 'Nama Lain']);
    }

    public function test_operator_mengisi_semua_bagian_dari_halaman(): void
    {
        $this->actingAs($this->operator);

        Livewire::test(IsiHalaman::class)
            ->fillForm([
                'situs_judul' => 'Anak {kata} di sini',
                'situs_kata_berganti' => ['tumbuh', 'ceria'],
                'situs_pengantar' => 'Sekolah kami.',
                'situs_fakta' => [['nilai' => '2002', 'keterangan' => 'berdiri sejak']],
                'situs_profil' => 'Profil singkat.',
                'situs_visi' => 'Visi kami.',
                'situs_misi' => [['teks' => 'Misi satu'], ['teks' => 'Misi dua']],
                'situs_ppdb_berikutnya' => 'Oktober 2027',
                'situs_tanya_jawab_ppdb' => [['pertanyaan' => 'Usia berapa?', 'jawaban' => 'Empat tahun.']],
                'kontak_whatsapp' => '081234567890',
                'kontak_email' => 'info@contoh.sch.id',
                'kontak_jam_layanan' => 'Senin–Jumat',
                'titik_peta' => ['lintang' => '-6.3', 'bujur' => '107.3'],
            ])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $pembaca = app(Pengaturan::class);
        $this->assertSame(['tumbuh', 'ceria'], $pembaca->ambil(KunciPengaturan::SitusKataBerganti));
        $this->assertSame(['Misi satu', 'Misi dua'], $pembaca->ambil(KunciPengaturan::SitusMisi));
        $this->assertSame([['nilai' => '2002', 'keterangan' => 'berdiri sejak']], array_values($pembaca->ambil(KunciPengaturan::SitusFakta)));
        $this->assertEqualsWithDelta(-6.3, $pembaca->ambil(KunciPengaturan::TitikPeta)['lintang'], 0.0001);
        $this->assertTrue(LogAktivitas::query()->where('akun_id', $this->operator->id)->exists());

        // Perubahan langsung tampil.
        $this->get('/')->assertSee('Profil singkat.')->assertSee('Misi dua')->assertSee('Visi kami.')
            ->assertSee('Usia berapa?')->assertSee('https://wa.me/6281234567890')->assertSee('info@contoh.sch.id')
            ->assertSee('Perkiraan dibuka')->assertSee('Oktober 2027')->assertSee('berdiri sejak');
    }

    /**
     * Ilustrasi `berbagi` diganti `kebersihan` (Task 11.3): kartu lama tetap tampil memakai ilustrasi baru, dan `berbagi` tidak lagi pilihan.
     */
    public function test_kartu_pembiasaan_lama_berbagi_dipetakan_ke_kebersihan_dan_pilihan_baru_sah(): void
    {
        $this->atur(KunciPengaturan::SitusPembiasaan, [['gambar' => 'berbagi', 'judul' => 'Kartu Lama', 'keterangan' => null]]);

        $this->assertSame('kebersihan', app(IsiSitus::class)->pembiasaan()[0]['gambar']);
        $this->get('/')->assertSee('Kartu Lama')->assertDontSee('pembiasaan-berbagi');

        $this->assertArrayHasKey('kebersihan', GambarPembiasaan::pilihan());
        $this->assertArrayNotHasKey('berbagi', GambarPembiasaan::pilihan());

        $this->simpan(['situs_pembiasaan' => [['gambar' => 'kebersihan', 'judul' => 'Kebersihan', 'keterangan' => null]]]);
        $this->assertSame('kebersihan', app(Pengaturan::class)->tersimpan(KunciPengaturan::SitusPembiasaan)[0]['gambar']);

        $this->expectException(ValidationException::class);
        $this->simpan(['situs_pembiasaan' => [['gambar' => 'berbagi', 'judul' => 'Lama', 'keterangan' => null]]]);
    }

    public function test_migrasi_memindahkan_kartu_berbagi_yang_tersimpan_ke_kebersihan(): void
    {
        $this->atur(KunciPengaturan::SitusPembiasaan, [
            ['gambar' => 'berbagi', 'judul' => 'Berbagi', 'keterangan' => null],
            ['gambar' => 'doa', 'judul' => 'Berdoa', 'keterangan' => null],
        ]);

        (require database_path('migrations/2026_12_14_000001_ganti_gambar_pembiasaan_berbagi_menjadi_kebersihan.php'))->up();
        app(Pengaturan::class)->lupakan();

        $this->assertSame(['kebersihan', 'doa'], array_column(app(Pengaturan::class)->tersimpan(KunciPengaturan::SitusPembiasaan), 'gambar'));
    }

    public function test_judul_bawaan_bagian_pembiasaan_adalah_adab_baik_yang_dibiasakan_sejak_dini(): void
    {
        $this->atur(KunciPengaturan::SitusPembiasaan, [['gambar' => 'doa', 'judul' => 'Berdoa', 'keterangan' => null]]);

        $this->get('/')->assertSee('Adab Baik yang Dibiasakan Sejak Dini');
    }

    public function test_isian_dikosongkan_kembali_ke_bawaan(): void
    {
        $this->atur(KunciPengaturan::SitusMisi, ['Misi lama']);
        $this->atur(KunciPengaturan::SitusJudul, 'Judul lama');

        $this->simpan(['situs_misi' => [null, ''], 'situs_judul' => '  ', 'titik_peta' => ['lintang' => null, 'bujur' => null]]);

        $pembaca = app(Pengaturan::class);
        $this->assertNull($pembaca->tersimpan(KunciPengaturan::SitusMisi));
        $this->assertSame(KunciPengaturan::SitusJudul->bawaan(), $pembaca->ambil(KunciPengaturan::SitusJudul));
    }

    public function test_isian_yang_tidak_sah_ditolak(): void
    {
        foreach ([
            ['situs_fakta' => [['nilai' => '1', 'keterangan' => 'a'], ['nilai' => '2', 'keterangan' => 'b'], ['nilai' => '3', 'keterangan' => 'c'], ['nilai' => '4', 'keterangan' => 'd']]],
            ['situs_fakta' => [['nilai' => '2002', 'keterangan' => '']]],
            ['situs_tanya_jawab_ppdb' => [['pertanyaan' => 'Apa?', 'jawaban' => '']]],
            ['kontak_email' => 'bukan-email'],
            ['kontak_whatsapp' => 'abc'],
            ['kontak_whatsapp' => '0812-3456-7890'],
            ['kontak_whatsapp' => '+6281234567890'],
            ['titik_peta' => ['lintang' => '100', 'bujur' => '0']],
        ] as $nilai) {
            try {
                $this->simpan($nilai);
                $this->fail('Seharusnya ditolak: '.json_encode($nilai));
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_bagian_kosong_tidak_tampil(): void
    {
        // Kontak tetap tampil karena nomor WhatsApp punya bawaan. Telepon yang kosong tidak tampil.
        $this->get('/')->assertOk()
            ->assertSee('data-bagian="pembuka"', false)
            ->assertSee('data-bagian="ppdb"', false)
            ->assertDontSee('data-bagian="profil"', false)
            ->assertSee('data-bagian="kontak"', false)
            ->assertSee('0851-1950-0027')
            ->assertDontSee('data-kontak="telepon"', false);

        $this->atur(KunciPengaturan::SitusVisi, 'Visi saja');

        $this->get('/')->assertSee('data-bagian="profil"', false)->assertDontSee('Misi');
    }

    public function test_operator_mengisi_bagian_baru_dari_halaman(): void
    {
        $this->actingAs($this->operator);

        Livewire::test(IsiHalaman::class)
            ->fillForm([
                'situs_judul_bagian' => ['program' => ['judul' => 'Kelas Kami', 'pengantar' => ''], 'ajakan' => ['judul' => 'Ayo bergabung']],
                'situs_program_kelas' => [['nama' => 'Kelompok A', 'usia' => 'Usia 4–5 tahun', 'keterangan' => 'Kelas awal.', 'poin' => ['Mengaji', 'Bermain']]],
                'situs_kegiatan' => [['ikon' => 'music', 'judul' => 'Bernyanyi', 'keterangan' => 'Lagu islami.']],
                'situs_jadwal_harian' => [['jam' => '07:30', 'kegiatan' => 'Datang', 'keterangan' => '']],
                'situs_pembiasaan' => [['gambar' => 'salam', 'judul' => 'Salam', 'keterangan' => '']],
                'situs_fasilitas' => [['gambar' => 'kelas', 'nama' => 'Ruang kelas', 'keterangan' => 'Cerah.']],
                'medsos_instagram' => 'https://www.instagram.com/akun_uji',
            ])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $pembaca = app(Pengaturan::class);
        $this->assertSame(['program' => ['judul' => 'Kelas Kami'], 'ajakan' => ['judul' => 'Ayo bergabung']], $pembaca->ambil(KunciPengaturan::SitusJudulBagian));
        $this->assertSame(['Mengaji', 'Bermain'], $pembaca->ambil(KunciPengaturan::SitusProgramKelas)[0]['poin']);
        $this->assertSame('07:30', $pembaca->ambil(KunciPengaturan::SitusJadwalHarian)[0]['jam']);
        $this->assertSame('music', $pembaca->ambil(KunciPengaturan::SitusKegiatan)[0]['ikon']);
        $this->assertSame('https://www.instagram.com/akun_uji', $pembaca->ambil(KunciPengaturan::MedsosInstagram));
        $this->assertTrue(LogAktivitas::query()->where('akun_id', $this->operator->id)->where('keterangan', 'like', '%program kelas%')->exists());

        $judul = app(IsiSitus::class)->judulBagian();
        $this->assertSame('Kelas Kami', $judul['program']['judul']);
        // Pengantar yang dikosongkan memakai bawaan.
        $this->assertSame('Kelompok ditentukan dari usia anak saat tahun ajaran dimulai.', $judul['program']['pengantar']);
    }

    public function test_baris_dan_butir_kosong_dibuang_dan_judul_kosong_kembali_ke_bawaan(): void
    {
        $this->simpan([
            'situs_program_kelas' => [['nama' => 'Kelompok A', 'poin' => ['Satu', '', null]], ['nama' => '', 'usia' => '', 'poin' => []]],
            'situs_jadwal_harian' => [['jam' => '08:15:00', 'kegiatan' => 'Mengaji']],
            'situs_judul_bagian' => ['program' => ['judul' => 'Kelas Kami']],
        ]);

        $pembaca = app(Pengaturan::class);
        $this->assertCount(1, $pembaca->ambil(KunciPengaturan::SitusProgramKelas));
        $this->assertSame(['Satu'], $pembaca->ambil(KunciPengaturan::SitusProgramKelas)[0]['poin']);
        $this->assertSame('08:15', $pembaca->ambil(KunciPengaturan::SitusJadwalHarian)[0]['jam']);

        $this->simpan(['situs_judul_bagian' => ['program' => ['judul' => ' ', 'pengantar' => null]]]);
        $this->assertNull($pembaca->tersimpan(KunciPengaturan::SitusJudulBagian));
        $this->assertSame('Dua kelompok, satu langkah menuju SD', app(IsiSitus::class)->judulBagian()['program']['judul']);
    }

    public function test_isian_bagian_baru_yang_tidak_sah_ditolak(): void
    {
        $kelas = fn (int $n): array => array_fill(0, $n, ['nama' => 'Kelompok']);

        foreach ([
            ['situs_program_kelas' => $kelas(5)],
            ['situs_program_kelas' => [['nama' => 'A', 'poin' => array_fill(0, 7, 'poin')]]],
            ['situs_program_kelas' => [['usia' => 'Tanpa nama']]],
            ['situs_program_kelas' => [['nama' => str_repeat('a', 51)]]],
            ['situs_kegiatan' => [['ikon' => 'bukan-ikon', 'judul' => 'A']]],
            ['situs_kegiatan' => array_fill(0, 10, ['ikon' => 'star', 'judul' => 'A'])],
            ['situs_jadwal_harian' => [['jam' => '25:00', 'kegiatan' => 'A']]],
            ['situs_jadwal_harian' => [['jam' => '07:00']]],
            ['situs_pembiasaan' => [['gambar' => 'bukan-gambar', 'judul' => 'A']]],
            ['situs_fasilitas' => [['gambar' => 'kelas', 'nama' => '']]],
            ['situs_fasilitas' => [['gambar' => 'kelas', 'nama' => 'A', 'lain' => 'x']]],
            ['situs_judul_bagian' => ['bukan_bagian' => ['judul' => 'A']]],
            ['situs_judul_bagian' => ['program' => ['judul' => str_repeat('a', 121)]]],
            ['situs_judul_bagian' => ['ajakan' => ['judul' => 'A', 'pengantar' => 'Tidak dipakai']]],
            ['medsos_youtube' => 'http://youtube.com/kanal'],
            ['medsos_facebook' => 'bukan alamat'],
        ] as $nilai) {
            try {
                $this->simpan($nilai);
                $this->fail('Seharusnya ditolak: '.json_encode($nilai));
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_judul_tanpa_penanda_kata_ditampilkan_apa_adanya(): void
    {
        $this->atur(KunciPengaturan::SitusJudul, 'Selamat datang di sekolah kami');

        $this->assertSame([], app(IsiSitus::class)->pembuka()['kata']);
        $this->get('/')->assertSee('Selamat datang di sekolah kami')->assertDontSee('bertumbuh');
    }

    public function test_info_ppdb_saat_periode_dibuka_diambil_dari_data(): void
    {
        $periode = $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);
        JenisTagihan::berkode(KodeJenisTagihan::BiayaPendaftaran)->update(['aktif' => true, 'nominal_bawaan' => 150000]);

        $info = app(IsiSitus::class)->ppdb()['periode'];
        $this->assertSame('2027/2028', $info['tahun']);
        $this->assertSame(150000, $info['biaya']);
        $this->assertSame($periode->dokumenWajib->pluck('nama')->all(), $info['dokumen']);
        $this->assertFalse($info['penuh']);

        $this->get('/')->assertSee('sedang dibuka')->assertSee('Rp150.000')->assertSee(route('ppdb.daftar'))
            ->assertDontSee('data-ppdb="penuh"', false)->assertDontSee('Pendaftaran belum dibuka.');

        $periode->update(['kuota' => 1]);
        $this->buatPendaftaran($periode, StatusPendaftaran::Diterima);
        $this->get('/')->assertSee('data-ppdb="penuh"', false)->assertSee('daftar tunggu');
    }

    public function test_tanpa_periode_dibuka_pendaftaran_disebut_belum_dibuka(): void
    {
        $this->buatPeriode($this->buatTahun(2027, StatusTahunAjaran::Disiapkan), StatusPeriodePpdb::Draf);

        $this->get('/')->assertSee('Pendaftaran belum dibuka.')->assertDontSee(route('ppdb.daftar'));
    }

    public function test_foto_pembuka_disimpan_diganti_dan_dihapus(): void
    {
        $this->actingAs($this->operator);

        Livewire::test(IsiHalaman::class)
            ->callAction(TestAction::make('unggahFotoPembuka')->schemaComponent('foto', 'form'), ['berkas' => UploadedFile::fake()->image('a.jpg', 2400, 1200)])
            ->assertHasNoActionErrors();

        $pertama = app(Pengaturan::class)->ambil(KunciPengaturan::SitusFotoPembuka);
        Storage::disk('public')->assertExists($pertama);
        $this->assertSame(1600, getimagesizefromstring(Storage::disk('public')->get($pertama))[0]);
        $this->get('/')->assertSee('/storage/'.$pertama, false);

        app(SimpanFotoPembuka::class)->handle($this->operator, UploadedFile::fake()->image('b.png', 800, 800));
        $kedua = app(Pengaturan::class)->ambil(KunciPengaturan::SitusFotoPembuka);
        Storage::disk('public')->assertMissing($pertama);
        Storage::disk('public')->assertExists($kedua);

        Livewire::test(IsiHalaman::class)->callAction(TestAction::make('hapusFotoPembuka')->schemaComponent('foto', 'form'));
        Storage::disk('public')->assertMissing($kedua);
        $this->assertNull(app(Pengaturan::class)->ambil(KunciPengaturan::SitusFotoPembuka));
    }

    /**
     * Task 14.30: foto sendiri kartu dikecilkan, diberi nama acak, dan hanya dapat disimpan pemegang izin situs.
     */
    public function test_foto_kartu_dikecilkan_dan_hanya_untuk_pemegang_izin(): void
    {
        $lokasi = app(SimpanFotoKartu::class)->handle($this->operator, UploadedFile::fake()->image('a.jpg', 3000, 2000));

        $this->assertMatchesRegularExpression(SimpanFotoKartu::POLA_LOKASI, $lokasi);
        Storage::disk('public')->assertExists($lokasi);
        $this->assertSame(1000, getimagesizefromstring(Storage::disk('public')->get($lokasi))[0]);

        $this->assertThrows(
            fn () => app(SimpanFotoKartu::class)->handle(Akun::factory()->berperan(PeranBawaan::Guru)->create(), UploadedFile::fake()->image('a.jpg')),
            AuthorizationException::class,
        );
        $this->assertThrows(
            fn () => app(SimpanFotoKartu::class)->handle($this->operator, UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')),
            ValidationException::class,
        );
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    /**
     * Task 14.30: lokasi foto kartu harus berpola foto kartu, tidak boleh menunjuk berkas lain.
     */
    public function test_lokasi_foto_kartu_yang_bukan_foto_kartu_ditolak(): void
    {
        foreach (['../.env', 'foto_situs/2026/12/'.str_repeat('a', 40).'.jpg', 'foto_kartu/2026/12/pendek.jpg', 'foto_kartu/../x.jpg'] as $lokasi) {
            $this->assertThrows(
                fn () => $this->simpan(['situs_fasilitas' => [['gambar' => 'kelas', 'nama' => 'Ruang', 'keterangan' => null, 'foto' => $lokasi]]]),
                ValidationException::class,
            );
        }

        $this->assertNull(app(Pengaturan::class)->tersimpan(KunciPengaturan::SitusFasilitas));
    }

    /**
     * Task 14.30: kartu berfoto memakai foto (lazy, berukuran tetap), kartu tanpa foto tetap memakai ilustrasi bawaan.
     */
    public function test_landing_memakai_foto_sendiri_dan_ilustrasi_bawaan_per_kartu(): void
    {
        $foto = app(SimpanFotoKartu::class)->handle($this->operator, UploadedFile::fake()->image('a.jpg', 800, 600));
        $this->simpan([
            'situs_pembiasaan' => [
                ['gambar' => 'salam', 'judul' => 'Salam Pagi', 'keterangan' => null, 'foto' => $foto],
                ['gambar' => 'doa', 'judul' => 'Doa Bersama', 'keterangan' => null],
            ],
            'situs_fasilitas' => [
                ['gambar' => 'kelas', 'nama' => 'Ruang Kelas', 'keterangan' => null, 'foto' => $foto],
                ['gambar' => 'bermain', 'nama' => 'Halaman', 'keterangan' => null],
            ],
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, '/storage/'.$foto));
        $this->assertStringContainsString('class="foto-kartu" src="/storage/'.$foto.'"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringContainsString('width="400" height="300"', $html);
        $this->assertSame(1, preg_match_all('/<article class="adab">\s*<svg/', $html));
        $this->assertSame(1, preg_match_all('/<div class="gb">\s*<svg/', $html));
        $this->assertSame(1, preg_match_all('/<div class="gb">\s*<img/', $html));
    }

    /**
     * Task 14.30: foto yang tidak dipakai lagi (kartu dihapus atau kembali ke ilustrasi bawaan) ikut dihapus dari disk.
     */
    public function test_foto_kartu_yang_tidak_dipakai_lagi_dihapus_dari_disk(): void
    {
        $satu = app(SimpanFotoKartu::class)->handle($this->operator, UploadedFile::fake()->image('a.jpg'));
        $dua = app(SimpanFotoKartu::class)->handle($this->operator, UploadedFile::fake()->image('b.jpg'));
        $tiga = app(SimpanFotoKartu::class)->handle($this->operator, UploadedFile::fake()->image('c.jpg'));
        $this->simpan(['situs_pembiasaan' => [
            ['gambar' => 'salam', 'judul' => 'Satu', 'keterangan' => null, 'foto' => $satu],
            ['gambar' => 'doa', 'judul' => 'Dua', 'keterangan' => null, 'foto' => $dua],
            ['gambar' => 'wudhu', 'judul' => 'Tiga', 'keterangan' => null, 'foto' => $tiga],
        ]]);

        // Kartu satu diganti foto lain, kartu dua kembali ke ilustrasi, kartu tiga dihapus.
        $baru = app(SimpanFotoKartu::class)->handle($this->operator, UploadedFile::fake()->image('d.jpg'));
        $this->simpan(['situs_pembiasaan' => [
            ['gambar' => 'salam', 'judul' => 'Satu', 'keterangan' => null, 'foto' => $baru],
            ['gambar' => 'doa', 'judul' => 'Dua', 'keterangan' => null],
        ]]);

        Storage::disk('public')->assertMissing([$satu, $dua, $tiga]);
        Storage::disk('public')->assertExists($baru);
    }

    /**
     * Task 14.30: Isi Halaman memuat pilihan Ilustrasi bawaan atau Foto sendiri, dan unggahan disimpan lewat form.
     */
    public function test_form_isi_halaman_menyimpan_foto_sendiri_kartu(): void
    {
        $this->actingAs($this->operator);

        $halaman = Livewire::test(IsiHalaman::class)
            ->fillForm(['situs_fasilitas' => [['sumber' => 'foto', 'gambar' => 'kelas', 'nama' => 'Ruang Kelas', 'keterangan' => '', 'foto' => [UploadedFile::fake()->image('kelas.jpg', 1600, 1200)]]]])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $kartu = app(Pengaturan::class)->tersimpan(KunciPengaturan::SitusFasilitas)[0];
        $this->assertMatchesRegularExpression(SimpanFotoKartu::POLA_LOKASI, $kartu['foto']);
        Storage::disk('public')->assertExists($kartu['foto']);

        // Dibuka ulang: kartu berfoto memilih Foto sendiri. Dikembalikan ke ilustrasi: foto dihapus dari disk.
        Livewire::test(IsiHalaman::class)
            ->assertFormSet(function (array $state): void {
                $this->assertSame('foto', reset($state['situs_fasilitas'])['sumber']);
            })
            ->fillForm(['situs_fasilitas' => [['sumber' => 'bawaan', 'gambar' => 'kelas', 'nama' => 'Ruang Kelas', 'keterangan' => '']]])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->assertArrayNotHasKey('foto', app(Pengaturan::class)->tersimpan(KunciPengaturan::SitusFasilitas)[0]);
        Storage::disk('public')->assertMissing($kartu['foto']);
    }

    /**
     * Task 14.30: Pratinjau menampilkan foto kartu yang baru dipilih sebelum disimpan, dan tidak menyimpan apa pun.
     */
    public function test_pratinjau_menampilkan_foto_kartu_yang_belum_disimpan(): void
    {
        $this->actingAs($this->operator);

        $uji = Livewire::test(IsiHalaman::class)
            ->fillForm(['situs_fasilitas' => [['sumber' => 'foto', 'gambar' => 'kelas', 'nama' => 'Ruang Kelas', 'keterangan' => '', 'foto' => [UploadedFile::fake()->image('kelas.jpg', 800, 600)]]]]);
        $halaman = $uji->instance();
        $this->assertInstanceOf(IsiHalaman::class, $halaman);
        $html = $halaman->htmlPratinjau();

        $this->assertMatchesRegularExpression('/<div class="gb">\s*<img src="[^"]+"/', $html);
        $this->assertNull(app(Pengaturan::class)->tersimpan(KunciPengaturan::SitusFasilitas));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_foto_pembuka_ditolak_untuk_peran_lain_dan_berkas_bukan_gambar(): void
    {
        try {
            app(SimpanFotoPembuka::class)->handle($this->operator, UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'));
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(AuthorizationException::class);
        app(SimpanFotoPembuka::class)->handle(Akun::factory()->berperan(PeranBawaan::Guru)->create(), UploadedFile::fake()->image('a.jpg'));
    }
}
