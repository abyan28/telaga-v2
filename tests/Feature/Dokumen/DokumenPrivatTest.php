<?php

namespace Tests\Feature\Dokumen;

use App\Models\Dokumen;
use App\Models\JenisDokumen;
use App\Models\Pengguna;
use App\Models\VerifikasiDokumen;
use App\Models\VersiDokumen;
use App\Services\Dokumen\DokumenService;
use App\Support\Rbac\RoleBawaan;
use Database\Seeders\JenisDokumenSeeder;
use Database\Seeders\PengaturanSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DokumenPrivatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RbacSeeder::class, PengaturanSeeder::class, JenisDokumenSeeder::class]);
        Storage::fake(DokumenService::DISK);
    }

    private function wali(): Pengguna
    {
        return Pengguna::factory()->denganRole(RoleBawaan::WALI_MURID)->create();
    }

    /** Berkas nyata di folder temp (bukan tmpfile() milik UploadedFile::fake) agar dapat dibuka ulang di Windows. */
    private function berkas(string $nama, string $isi): UploadedFile
    {
        $jalur = tempnam(sys_get_temp_dir(), 'tlg');
        file_put_contents($jalur, $isi);

        return new UploadedFile($jalur, $nama, null, null, true);
    }

    private function pdf(string $nama = 'kk.pdf', int $kb = 10): UploadedFile
    {
        return $this->berkas($nama, "%PDF-1.4\n".str_repeat('x', $kb * 1024)."\n%%EOF");
    }

    private function gambar(string $nama, string $format = 'png', int $lebar = 40, int $tinggi = 20, int $tambahanKb = 0): UploadedFile
    {
        $img = imagecreatetruecolor($lebar, $tinggi);
        ob_start();
        match ($format) {
            'jpg' => imagejpeg($img),
            'webp' => imagewebp($img),
            default => imagepng($img),
        };
        $isi = (string) ob_get_clean();

        // tipe tetap terdeteksi dari header; ekor tambahan hanya untuk menguji batas ukuran
        return $this->berkas($nama, $isi.str_repeat("\0", $tambahanKb * 1024));
    }

    /**
     * @param  array<string, mixed>  $tambahan
     */
    private function unggah(Pengguna $p, UploadedFile $f, string $jenis = 'kartu_keluarga', array $tambahan = [])
    {
        return $this->actingAs($p)->post(route('dokumen.dokumen.unggah'), array_merge(['kode_jenis' => $jenis, 'berkas' => $f], $tambahan));
    }

    public function test_unggah_menyimpan_di_disk_privat_dengan_nama_buatan_sistem(): void
    {
        $wali = $this->wali();

        $this->unggah($wali, $this->pdf('KK Keluarga Siti & Ani.pdf'))->assertSessionHasNoErrors();

        $versi = VersiDokumen::query()->sole();
        Storage::disk('privat')->assertExists($versi->kunci_penyimpanan);
        $this->assertStringNotContainsString('Siti', $versi->kunci_penyimpanan);
        $this->assertMatchesRegularExpression('#^dokumen/\d{4}/\d+/v1-[A-Za-z0-9]{24}\.pdf$#', $versi->kunci_penyimpanan);
        $this->assertSame('menunggu_verifikasi', $versi->status);
        $this->assertSame('application/pdf', $versi->mime_terdeteksi);
        $this->assertSame($wali->id_pengguna, $versi->dokumen->id_pengguna_pemilik);
        $this->assertNotNull($versi->hash_sha256);
        $this->assertFalse(Storage::disk('public')->exists($versi->kunci_penyimpanan));
    }

    public function test_unduh_anonim_ditolak_dan_pengguna_lain_ditolak(): void
    {
        $pemilik = $this->wali();
        $this->unggah($pemilik, $this->pdf());
        $versi = VersiDokumen::query()->sole();

        auth()->logout();
        $this->get(route('dokumen.versi.unduh', $versi))->assertRedirect(route('login'));
        $this->actingAs($this->wali())->get(route('dokumen.versi.unduh', $versi))->assertForbidden();
        $this->actingAs(Pengguna::factory()->denganRole(RoleBawaan::GURU)->create())->get(route('dokumen.versi.unduh', $versi))->assertForbidden();
    }

    public function test_pemilik_dan_admin_dapat_mengunduh_dengan_header_aman(): void
    {
        $pemilik = $this->wali();
        $this->unggah($pemilik, $this->pdf('akta.pdf'));
        $versi = VersiDokumen::query()->sole();
        $admin = Pengguna::factory()->denganRole(RoleBawaan::ADMIN_SEKOLAH)->create();

        foreach ([$pemilik, $admin] as $pengguna) {
            $respons = $this->actingAs($pengguna)->get(route('dokumen.versi.unduh', $versi));
            $respons->assertOk();
            $respons->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString('no-store', (string) $respons->headers->get('Cache-Control'));
            $this->assertStringContainsString('attachment', (string) $respons->headers->get('Content-Disposition'));
        }
    }

    public function test_tipe_berkas_di_luar_allowlist_ditolak_walau_ekstensi_dipalsukan(): void
    {
        $wali = $this->wali();
        $php = $this->berkas('shell.pdf', "<?php system(\$_GET['c']); ?>");
        $exe = $this->berkas('app.exe', 'MZ'.str_repeat("\0", 100));
        $svg = $this->berkas('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $webpUntukDokumen = $this->gambar('foto.webp', 'webp');

        foreach ([$php, $exe, $svg, $webpUntukDokumen] as $berkas) {
            $this->unggah($wali, $berkas)->assertSessionHasErrors('berkas');
        }

        $this->assertDatabaseCount('versi_dokumen', 0);
        $this->assertSame([], Storage::disk('privat')->allFiles());
    }

    public function test_batas_ukuran_dokumen_5mb_dan_gambar_2mb(): void
    {
        $wali = $this->wali();

        $this->unggah($wali, $this->pdf('besar.pdf', 5 * 1024 + 10))->assertSessionHasErrors('berkas');
        $this->unggah($wali, $this->pdf('pas.pdf', 100))->assertSessionHasNoErrors();
        $this->unggah($wali, $this->gambar('besar.png', 'png', 40, 20, 2 * 1024 + 50), 'foto_profil')->assertSessionHasErrors('berkas');
    }

    public function test_gambar_yang_valid_diterima_untuk_jenis_gambar(): void
    {
        $this->unggah($this->wali(), $this->gambar('ttd.png', 'png', 100, 50), 'tanda_tangan')->assertSessionHasNoErrors();

        $this->assertSame('image/png', VersiDokumen::query()->sole()->mime_terdeteksi);
    }

    public function test_versi_baru_tidak_menimpa_versi_lama(): void
    {
        $wali = $this->wali();
        $this->unggah($wali, $this->pdf('v1.pdf'));
        $dokumen = Dokumen::query()->sole();
        $this->unggah($wali, $this->pdf('v2.pdf', 20), 'kartu_keluarga', ['id_dokumen' => $dokumen->id_dokumen]);

        $versi = VersiDokumen::query()->orderBy('nomor_versi')->get();
        $this->assertSame([1, 2], $versi->pluck('nomor_versi')->all());
        $this->assertCount(1, Dokumen::query()->get());
        foreach ($versi as $v) {
            Storage::disk('privat')->assertExists($v->kunci_penyimpanan);
        }
        $this->actingAs($wali)->get(route('dokumen.versi.unduh', $versi[0]))->assertOk();
    }

    public function test_orang_lain_tidak_bisa_menambah_versi_ke_dokumen_milik_orang_lain(): void
    {
        $this->unggah($this->wali(), $this->pdf());
        $dokumen = Dokumen::query()->sole();

        $this->unggah($this->wali(), $this->pdf('x.pdf'), 'kartu_keluarga', ['id_dokumen' => $dokumen->id_dokumen])->assertForbidden();
        $this->assertDatabaseCount('versi_dokumen', 1);
    }

    public function test_verifikasi_per_versi_oleh_admin_dan_tidak_oleh_wali(): void
    {
        $wali = $this->wali();
        $this->unggah($wali, $this->pdf());
        $versi = VersiDokumen::query()->sole();
        $admin = Pengguna::factory()->denganRole(RoleBawaan::ADMIN_SEKOLAH)->create();

        $this->actingAs($wali)->post(route('dokumen.versi.verifikasi', $versi), ['status' => 'disetujui'])->assertForbidden();

        $this->actingAs($admin)->post(route('dokumen.versi.verifikasi', $versi), ['status' => 'ditolak'])->assertSessionHasErrors('status');
        $this->actingAs($admin)->post(route('dokumen.versi.verifikasi', $versi), ['status' => 'ditolak', 'catatan' => 'Buram'])->assertSessionHasNoErrors();

        $this->assertSame('ditolak', $versi->fresh()->status);
        $rekam = VerifikasiDokumen::query()->sole();
        $this->assertSame($versi->id_versi_dokumen, $rekam->id_versi_dokumen);
        $this->assertSame($admin->id_pengguna, $rekam->id_pengguna_pemeriksa);

        // versi yang sudah diperiksa tidak dapat diperiksa ulang
        $this->actingAs($admin)->post(route('dokumen.versi.verifikasi', $versi), ['status' => 'disetujui'])->assertSessionHasErrors('status');
    }

    public function test_bendahara_hanya_memverifikasi_bukti_pembayaran(): void
    {
        $wali = $this->wali();
        $this->unggah($wali, $this->pdf('kk.pdf'), 'kartu_keluarga');
        $this->unggah($wali, $this->pdf('bukti.pdf'), 'bukti_pembayaran');
        $bendahara = Pengguna::factory()->denganRole(RoleBawaan::BENDAHARA)->create();
        $kk = VersiDokumen::query()->whereHas('dokumen.jenis', fn ($q) => $q->where('kode', 'kartu_keluarga'))->sole();
        $bukti = VersiDokumen::query()->whereHas('dokumen.jenis', fn ($q) => $q->where('kode', 'bukti_pembayaran'))->sole();

        $this->actingAs($bendahara)->post(route('dokumen.versi.verifikasi', $kk), ['status' => 'disetujui'])->assertForbidden();
        $this->actingAs($bendahara)->post(route('dokumen.versi.verifikasi', $bukti), ['status' => 'disetujui'])->assertSessionHasNoErrors();
    }

    public function test_kegagalan_menyimpan_metadata_tidak_meninggalkan_berkas_yatim(): void
    {
        VersiDokumen::creating(function (): never {
            throw new RuntimeException('simulasi gagal DB');
        });

        try {
            app(DokumenService::class)->unggah(
                $this->wali(),
                JenisDokumen::query()->where('kode', 'kartu_keluarga')->firstOrFail(),
                $this->pdf(),
            );
            $this->fail('seharusnya melempar');
        } catch (RuntimeException) {
            $this->assertSame([], Storage::disk('privat')->allFiles());
            $this->assertDatabaseCount('dokumen', 0);
        } finally {
            VersiDokumen::flushEventListeners();
        }
    }

    public function test_unggah_tanpa_login_atau_tanpa_izin_ditolak(): void
    {
        $this->post(route('dokumen.dokumen.unggah'), [])->assertRedirect(route('login'));
        $this->actingAs(Pengguna::factory()->create())->post(route('dokumen.dokumen.unggah'), [])->assertForbidden();
    }

    public function test_disk_privat_tidak_dilayani_dan_di_luar_public(): void
    {
        $this->assertFalse(config('filesystems.disks.privat.serve'));
        $this->assertStringNotContainsString('public', (string) config('filesystems.disks.privat.root'));
    }
}
