<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\HapusBerkas;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Kesiswaan\Murid;
use App\Support\Berkas\BerkasTersimpan;
use App\Support\Berkas\OrientasiExif;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use RuntimeException;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Penyimpanan berkas bersama (spec 2.3): pemeriksaan jenis dari isi, pengecilan, orientasi, pembuangan EXIF,
 * nama acak, dan keselarasan berkas dengan baris database.
 */
class SimpanBerkasTest extends TestCase
{
    use GambarUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    /**
     * Menyimpan isi sebagai unggahan dan mengembalikan hasil penyimpanannya.
     */
    private function simpan(string $isi, string $nama, JenisBerkas $jenis): BerkasTersimpan
    {
        $berkas = UploadedFile::fake()->createWithContent($nama, $isi);

        return app(SimpanBerkas::class)->handle($berkas, $jenis, fn (BerkasTersimpan $hasil) => $hasil);
    }

    public function test_jpg_png_dan_webp_diterima_dan_disimpan_sebagai_jpg(): void
    {
        foreach (['foto.jpg' => $this->jpeg(), 'foto.png' => $this->png(), 'foto.webp' => $this->webp()] as $nama => $isi) {
            $hasil = $this->simpan($isi, $nama, JenisBerkas::FotoAnak);

            $this->assertSame('image/jpeg', $hasil->jenisIsi);
            $this->assertStringEndsWith('.jpg', $hasil->lokasi);
            Storage::disk('local')->assertExists($hasil->lokasi);
            $this->assertSame(Storage::disk('local')->size($hasil->lokasi), $hasil->ukuran);
        }
    }

    public function test_pdf_diterima_hanya_untuk_jenis_dokumen(): void
    {
        $hasil = $this->simpan($this->pdf(), 'surat.pdf', JenisBerkas::DokumenPpdb);

        $this->assertSame('application/pdf', $hasil->jenisIsi);
        $this->assertSame($this->pdf(), Storage::disk('local')->get($hasil->lokasi));

        $this->expectException(ValidationException::class);
        $this->simpan($this->pdf(), 'foto.pdf', JenisBerkas::FotoAnak);
    }

    public function test_jenis_dibaca_dari_isi_bukan_dari_nama(): void
    {
        $palsu = [
            'svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
            'html' => '<html><body>halo</body></html>',
            'teks' => 'ini hanya teks biasa',
            'pdf palsu' => 'bukan pdf sungguhan',
            'php' => '<?php echo 1;',
        ];

        foreach ($palsu as $isi) {
            foreach (['foto.jpg', 'foto.png', 'foto.pdf'] as $nama) {
                try {
                    $this->simpan($isi, $nama, JenisBerkas::DokumenPpdb);
                    $this->fail("{$nama} berisi {$isi} seharusnya ditolak.");
                } catch (ValidationException $e) {
                    $this->assertArrayHasKey('berkas', $e->errors());
                }
            }
        }

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_jpg_yang_diganti_nama_menjadi_pdf_diterima_menurut_isinya_bukan_namanya(): void
    {
        $hasil = $this->simpan($this->jpeg(), 'ini-jpg.pdf', JenisBerkas::DokumenPpdb);

        $this->assertSame('image/jpeg', $hasil->jenisIsi);
        $this->assertStringEndsWith('.jpg', $hasil->lokasi);
    }

    public function test_berkas_melebihi_batas_ukuran_atau_kosong_ditolak(): void
    {
        foreach ([[$this->pdf(5 * 1024 * 1024), JenisBerkas::DokumenPpdb], ['', JenisBerkas::DokumenPpdb]] as [$isi, $jenis]) {
            try {
                $this->simpan($isi, 'a.pdf', $jenis);
                $this->fail('Seharusnya ditolak.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('berkas', $e->errors());
            }
        }
    }

    public function test_gambar_yang_rusak_ditolak(): void
    {
        $this->expectException(ValidationException::class);

        $this->simpan(substr($this->jpeg(), 0, 40), 'rusak.jpg', JenisBerkas::FotoAnak);
    }

    public function test_gambar_besar_dikecilkan_ke_sisi_terpanjang_profil_dengan_perbandingan_tetap(): void
    {
        $profil = [
            [JenisBerkas::FotoAnak, 800, 533],
            [JenisBerkas::FotoKegiatan, 1280, 853],
            [JenisBerkas::DokumenPpdb, 2000, 1333],
        ];

        foreach ($profil as [$jenis, $lebar, $tinggi]) {
            $hasil = $this->simpan($this->jpeg(3000, 2000), 'besar.jpg', $jenis);
            $gambar = $this->bacaGambar(Storage::disk($jenis->disk())->get($hasil->lokasi));

            $this->assertSame($lebar, $gambar['lebar'], $jenis->value);
            $this->assertEqualsWithDelta($tinggi, $gambar['tinggi'], 1, $jenis->value);
        }
    }

    public function test_gambar_kecil_tidak_diperbesar(): void
    {
        $hasil = $this->simpan($this->jpeg(300, 200), 'kecil.jpg', JenisBerkas::FotoAnak);
        $gambar = $this->bacaGambar(Storage::disk('local')->get($hasil->lokasi));

        $this->assertSame(300, $gambar['lebar']);
        $this->assertSame(200, $gambar['tinggi']);
    }

    public function test_karya_anak_png_tetap_png_dan_menjadi_berkas_publik(): void
    {
        $hasil = $this->simpan($this->png(1000, 500), 'karya.png', JenisBerkas::KaryaAnak);

        $this->assertSame('image/png', $hasil->jenisIsi);
        $this->assertStringEndsWith('.png', $hasil->lokasi);
        $this->assertSame('public', $hasil->disk);
        Storage::disk('public')->assertExists($hasil->lokasi);
        $this->assertSame(800, $this->bacaGambar(Storage::disk('public')->get($hasil->lokasi))['lebar']);

        $this->expectException(ValidationException::class);
        $this->simpan($this->webp(), 'karya.webp', JenisBerkas::KaryaAnak);
    }

    public function test_png_transparan_menjadi_jpg_berlatar_putih(): void
    {
        $hasil = $this->simpan($this->png(100, 100, transparan: true), 'logo.png', JenisBerkas::FotoAnak);
        $gambar = $this->bacaGambar(Storage::disk('local')->get($hasil->lokasi));

        [$r, $g, $b] = $gambar['piksel'](50, 50);

        $this->assertGreaterThan(240, min($r, $g, $b));
    }

    public function test_jpg_berlabel_orientasi_enam_tersimpan_tegak(): void
    {
        $isi = $this->denganExif($this->jpeg(200, 100), orientasi: 6);
        $this->assertSame(6, OrientasiExif::dari($isi));

        $hasil = $this->simpan($isi, 'miring.jpg', JenisBerkas::FotoAnak);
        $gambar = $this->bacaGambar(Storage::disk('local')->get($hasil->lokasi));

        // Diputar 90 derajat searah jarum jam: 200x100 menjadi 100x200, dan kotak merah di kiri atas pindah ke kanan atas.
        $this->assertSame(100, $gambar['lebar']);
        $this->assertSame(200, $gambar['tinggi']);
        [$r, $g] = $gambar['piksel'](90, 10);
        $this->assertGreaterThan(200, $r);
        $this->assertLessThan(80, $g);
        $this->assertGreaterThan(200, $gambar['piksel'](10, 10)[1]);
    }

    public function test_orientasi_tiga_dan_delapan_diputar_sesuai_tandanya(): void
    {
        $hasil = $this->simpan($this->denganExif($this->jpeg(200, 100), orientasi: 3), 'a.jpg', JenisBerkas::FotoAnak);
        $gambar = $this->bacaGambar(Storage::disk('local')->get($hasil->lokasi));

        $this->assertSame(200, $gambar['lebar']);
        $this->assertLessThan(80, $gambar['piksel'](190, 90)[1]);

        $hasil = $this->simpan($this->denganExif($this->jpeg(200, 100), orientasi: 8), 'b.jpg', JenisBerkas::FotoAnak);
        $gambar = $this->bacaGambar(Storage::disk('local')->get($hasil->lokasi));

        $this->assertSame(100, $gambar['lebar']);
        $this->assertLessThan(80, $gambar['piksel'](10, 190)[1]);
    }

    public function test_pembaca_orientasi_tahan_berkas_tanpa_exif_atau_rusak(): void
    {
        $this->assertSame(1, OrientasiExif::dari($this->jpeg()));
        $this->assertSame(1, OrientasiExif::dari(''));
        $this->assertSame(1, OrientasiExif::dari('bukan jpg'));
        $this->assertSame(1, OrientasiExif::dari(substr($this->denganExif($this->jpeg(), 6), 0, 30)));
    }

    public function test_exif_dan_lokasi_gps_tidak_ikut_tersimpan(): void
    {
        $isi = $this->denganExif($this->jpeg(), orientasi: 1);
        $this->assertStringContainsString(self::TEKS_EXIF_RAHASIA, $isi);

        $hasil = $this->simpan($isi, 'gps.jpg', JenisBerkas::FotoAnak);
        $tersimpan = Storage::disk('local')->get($hasil->lokasi);

        $this->assertStringNotContainsString(self::TEKS_EXIF_RAHASIA, $tersimpan);
        $this->assertStringNotContainsString('Exif', $tersimpan);
    }

    public function test_nama_acak_di_folder_jenisnya_dan_nama_asli_dibersihkan(): void
    {
        $a = $this->simpan($this->jpeg(), '../../etc/passwd.jpg', JenisBerkas::FotoAnak);
        $b = $this->simpan($this->jpeg(), 'foto.jpg', JenisBerkas::FotoAnak);

        $this->assertMatchesRegularExpression('#^foto_anak/\d{4}/\d{2}/[A-Za-z0-9]{40}\.jpg$#', $a->lokasi);
        $this->assertNotSame($a->lokasi, $b->lokasi);
        $this->assertSame('passwd.jpg', $a->namaAsli);
        $this->assertSame(150, strlen($this->simpan($this->jpeg(), str_repeat('a', 300).'.jpg', JenisBerkas::FotoAnak)->namaAsli));
    }

    public function test_berkas_privat_dan_publik_dipisah_per_jenis(): void
    {
        $privat = $this->simpan($this->jpeg(), 'a.jpg', JenisBerkas::FotoAnak);
        $publik = $this->simpan($this->jpeg(), 'b.jpg', JenisBerkas::FotoSitus);

        $this->assertSame('local', $privat->disk);
        $this->assertSame('public', $publik->disk);
        Storage::disk('local')->assertExists($privat->lokasi);
        Storage::disk('public')->assertMissing($privat->lokasi);
        Storage::disk('public')->assertExists($publik->lokasi);
    }

    public function test_berkas_baru_dihapus_jika_penyimpanan_baris_gagal(): void
    {
        $berkas = UploadedFile::fake()->createWithContent('a.jpg', $this->jpeg());

        try {
            // Murid 999 tidak ada, sehingga penyimpanan baris gagal seperti kegagalan database sungguhan.
            app(SimpanBerkas::class)->handle($berkas, JenisBerkas::FotoAnak, fn () => Murid::query()->findOrFail(999));
            $this->fail('Seharusnya melempar.');
        } catch (ModelNotFoundException) {
            $this->assertCount(0, Storage::disk('local')->allFiles());
        }

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_berkas_baru_dihapus_jika_transaksi_pembungkus_dibatalkan(): void
    {
        $lokasi = null;

        try {
            DB::transaction(function () use (&$lokasi) {
                $lokasi = app(SimpanBerkas::class)->handle(
                    UploadedFile::fake()->createWithContent('a.jpg', $this->jpeg()),
                    JenisBerkas::FotoAnak,
                    fn (BerkasTersimpan $hasil) => $hasil->lokasi,
                );

                Storage::disk('local')->assertExists($lokasi);

                throw new RuntimeException('transaksi luar gagal');
            });
        } catch (RuntimeException) {
        }

        $this->assertNotNull($lokasi);
        Storage::disk('local')->assertMissing($lokasi);
    }

    public function test_berkas_lama_dihapus_setelah_transaksi_berhasil(): void
    {
        $lama = $this->simpan($this->jpeg(), 'lama.jpg', JenisBerkas::FotoAnak);

        $baru = app(SimpanBerkas::class)->handle(
            UploadedFile::fake()->createWithContent('baru.jpg', $this->jpeg()),
            JenisBerkas::FotoAnak,
            fn (BerkasTersimpan $hasil) => $hasil,
            $lama->lokasi,
        );

        Storage::disk('local')->assertMissing($lama->lokasi);
        Storage::disk('local')->assertExists($baru->lokasi);
    }

    public function test_berkas_lama_tetap_ada_jika_transaksi_dibatalkan(): void
    {
        $lama = $this->simpan($this->jpeg(), 'lama.jpg', JenisBerkas::FotoAnak);

        try {
            DB::transaction(function () use ($lama) {
                app(SimpanBerkas::class)->handle(
                    UploadedFile::fake()->createWithContent('baru.jpg', $this->jpeg()),
                    JenisBerkas::FotoAnak,
                    fn (BerkasTersimpan $hasil) => $hasil,
                    $lama->lokasi,
                );

                throw new RuntimeException('transaksi luar gagal');
            });
        } catch (RuntimeException) {
        }

        Storage::disk('local')->assertExists($lama->lokasi);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_hapus_berkas_baru_menghapus_setelah_transaksi_berhasil(): void
    {
        $a = $this->simpan($this->jpeg(), 'a.jpg', JenisBerkas::FotoAnak);
        $b = $this->simpan($this->jpeg(), 'b.jpg', JenisBerkas::FotoAnak);

        try {
            DB::transaction(function () use ($a) {
                app(HapusBerkas::class)->handle('local', $a->lokasi);
                throw new RuntimeException('gagal');
            });
        } catch (RuntimeException) {
        }
        Storage::disk('local')->assertExists($a->lokasi);

        DB::transaction(fn () => app(HapusBerkas::class)->handle('local', $b->lokasi));
        Storage::disk('local')->assertMissing($b->lokasi);

        app(HapusBerkas::class)->handle('local', null);
    }

    public function test_pembersihan_unggahan_sementara_livewire_aktif(): void
    {
        $this->assertTrue(FileUploadConfiguration::shouldCleanupOldUploads());
    }
}
