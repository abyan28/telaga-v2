<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\GantiFotoMurid;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Foto murid (spec 2.3): ganti dan hapus lewat action, unduh lewat rute /berkas dengan batas data, dan tombol di halaman Lihat.
 */
class FotoMuridTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use GambarUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function akun(PeranBawaan $peran): Akun
    {
        return Akun::factory()->berperan($peran)->create();
    }

    private function unggahan(string $nama = 'foto.jpg'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, $this->jpeg(1200, 900));
    }

    public function test_operator_memasang_foto_yang_dikecilkan_dan_dicatat_di_log(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Budi']);

        $hasil = app(GantiFotoMurid::class)->handle($this->akun(PeranBawaan::Operator), $murid, $this->unggahan());

        $this->assertNotNull($hasil->foto);
        $this->assertMatchesRegularExpression('#^foto_anak/#', $hasil->foto);
        Storage::disk('local')->assertExists($hasil->foto);
        $this->assertSame(800, $this->bacaGambar(Storage::disk('local')->get($hasil->foto))['lebar']);

        $log = LogAktivitas::query()->where('aksi', 'murid.foto')->sole();
        $this->assertSame(['foto' => null], $log->nilai_lama);
        $this->assertSame(['foto' => $hasil->foto], $log->nilai_baru);
    }

    public function test_mengganti_foto_menghapus_foto_lama(): void
    {
        $murid = $this->buatMurid();
        $operator = $this->akun(PeranBawaan::Operator);

        $pertama = app(GantiFotoMurid::class)->handle($operator, $murid, $this->unggahan())->foto;
        $kedua = app(GantiFotoMurid::class)->handle($operator, $murid->fresh(), $this->unggahan())->foto;

        $this->assertNotSame($pertama, $kedua);
        Storage::disk('local')->assertMissing($pertama);
        Storage::disk('local')->assertExists($kedua);
        $this->assertSame($kedua, $murid->fresh()->foto);
    }

    public function test_foto_yang_ditolak_tidak_mengubah_foto_lama(): void
    {
        $murid = $this->buatMurid();
        $operator = $this->akun(PeranBawaan::Operator);
        $lama = app(GantiFotoMurid::class)->handle($operator, $murid, $this->unggahan())->foto;

        try {
            app(GantiFotoMurid::class)->handle($operator, $murid->fresh(), UploadedFile::fake()->createWithContent('x.jpg', '<svg></svg>'));
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
        }

        $this->assertSame($lama, $murid->fresh()->foto);
        Storage::disk('local')->assertExists($lama);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_menghapus_foto_mengosongkan_kolom_dan_berkas(): void
    {
        $murid = $this->buatMurid();
        $operator = $this->akun(PeranBawaan::Operator);
        $lama = app(GantiFotoMurid::class)->handle($operator, $murid, $this->unggahan())->foto;

        $hasil = app(GantiFotoMurid::class)->hapus($operator, $murid->fresh());

        $this->assertNull($hasil->foto);
        Storage::disk('local')->assertMissing($lama);
        $jumlahLog = fn (): int => LogAktivitas::query()->where('aksi', 'murid.foto')->count();
        $this->assertSame(2, $jumlahLog());

        // Menghapus yang sudah kosong tidak mengubah apa pun dan tidak menambah log.
        app(GantiFotoMurid::class)->hapus($operator, $hasil);
        $this->assertCount(2, LogAktivitas::query()->where('aksi', 'murid.foto')->get());
    }

    public function test_hanya_pemegang_izin_ubah_murid_dapat_mengganti_atau_menghapus_foto(): void
    {
        $murid = $this->buatMurid();

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru, PeranBawaan::Wali] as $peran) {
            $akun = $this->akun($peran);

            try {
                app(GantiFotoMurid::class)->handle($akun, $murid, $this->unggahan());
                $this->fail("{$peran->value} seharusnya ditolak mengganti.");
            } catch (AuthorizationException) {
                $this->assertNull($murid->fresh()->foto);
            }

            try {
                app(GantiFotoMurid::class)->hapus($akun, $murid);
                $this->fail("{$peran->value} seharusnya ditolak menghapus.");
            } catch (AuthorizationException) {
                $this->assertSame([], Storage::disk('local')->allFiles());
            }
        }
    }

    public function test_pemilik_hak_membuka_foto_lewat_rute_berkas_dengan_header_aman(): void
    {
        $murid = $this->buatMurid();
        $foto = app(GantiFotoMurid::class)->handle($this->akun(PeranBawaan::Operator), $murid, $this->unggahan())->foto;

        foreach ([PeranBawaan::Operator, PeranBawaan::Admin, PeranBawaan::KepalaRa, PeranBawaan::Bendahara] as $peran) {
            $respons = $this->actingAs($this->akun($peran))->get("/berkas/foto-murid/{$murid->slug}")->assertOk();

            $this->assertSame(Storage::disk('local')->get($foto), $respons->streamedContent());
            $this->assertSame('image/jpeg', $respons->headers->get('Content-Type'));
            $this->assertStringContainsString('inline', (string) $respons->headers->get('Content-Disposition'));
            $this->assertSame('nosniff', $respons->headers->get('X-Content-Type-Options'));
            $this->assertStringContainsString('no-store', (string) $respons->headers->get('Cache-Control'));
            $this->assertStringContainsString('private', (string) $respons->headers->get('Cache-Control'));
        }
    }

    public function test_tamu_diarahkan_ke_login_dan_wali_tanpa_tautan_ditolak(): void
    {
        $murid = $this->buatMurid();
        app(GantiFotoMurid::class)->handle($this->akun(PeranBawaan::Operator), $murid, $this->unggahan());

        $this->get("/berkas/foto-murid/{$murid->slug}")->assertRedirect('/login');
        $this->actingAs($this->akun(PeranBawaan::Wali))->get("/berkas/foto-murid/{$murid->slug}")->assertForbidden();
    }

    public function test_wali_hanya_membuka_foto_anak_yang_tertaut_ke_akunnya(): void
    {
        $anak = $this->buatMurid();
        $anakLain = $this->buatMurid();
        $operator = $this->akun(PeranBawaan::Operator);
        app(GantiFotoMurid::class)->handle($operator, $anak, $this->unggahan());
        app(GantiFotoMurid::class)->handle($operator, $anakLain, $this->unggahan());
        $wali = $this->akun(PeranBawaan::Wali);
        $wali->anak()->attach($anak->id);

        $this->actingAs($wali)->get("/berkas/foto-murid/{$anak->slug}")->assertOk();
        $this->get("/berkas/foto-murid/{$anakLain->slug}")->assertForbidden();
    }

    public function test_guru_hanya_membuka_foto_murid_kelas_yang_diampunya(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $kelasSaya = $this->buatKelas($tahun, 'A1');
        $kelasLain = $this->buatKelas($tahun, 'A2');
        $muridSaya = $this->buatMurid();
        $muridLain = $this->buatMurid();
        $this->tempatkan($muridSaya, $kelasSaya, '2026-07-12');
        $this->tempatkan($muridLain, $kelasLain, '2026-07-12');
        $operator = $this->akun(PeranBawaan::Operator);
        app(GantiFotoMurid::class)->handle($operator, $muridSaya, $this->unggahan());
        app(GantiFotoMurid::class)->handle($operator, $muridLain, $this->unggahan());
        $guru = $this->akun(PeranBawaan::Guru);
        $this->buatPenugasan($kelasSaya, $guru, JenisPenugasan::WaliKelas, '2026-07-12');

        $this->actingAs($guru)->get("/berkas/foto-murid/{$muridSaya->slug}")->assertOk();
        $this->get("/berkas/foto-murid/{$muridLain->slug}")->assertForbidden();
    }

    public function test_jenis_tidak_dikenal_dan_berkas_hilang_menghasilkan_404(): void
    {
        $murid = $this->buatMurid();
        $operator = $this->akun(PeranBawaan::Operator);
        $this->actingAs($operator);

        $this->get("/berkas/tidak-ada/{$murid->id}")->assertNotFound();
        // Murid ada tetapi belum punya foto.
        $this->get("/berkas/foto-murid/{$murid->slug}")->assertNotFound();

        // Baris menunjuk berkas yang sudah hilang dari disk.
        $murid->forceFill(['foto' => 'foto_anak/2026/12/hilang.jpg'])->save();
        $this->get("/berkas/foto-murid/{$murid->slug}")->assertNotFound();
    }

    public function test_berkas_privat_tidak_dapat_dibuka_lewat_alamat_publik(): void
    {
        $murid = $this->buatMurid();
        $foto = app(GantiFotoMurid::class)->handle($this->akun(PeranBawaan::Operator), $murid, $this->unggahan())->foto;

        $this->assertNotSame(config('filesystems.disks.public.root'), config('filesystems.disks.local.root'));
        $this->assertNotEquals(200, $this->get('/storage/'.$foto)->getStatusCode());
        $this->assertNotEquals(200, $this->get('/'.$foto)->getStatusCode());
    }

    public function test_foto_diganti_dan_dihapus_dari_halaman_lihat(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Budi']);
        $this->actingAs($this->akun(PeranBawaan::Operator));

        Livewire::test(LihatMurid::class, ['record' => $murid->id])
            ->assertActionVisible('gantiFoto')
            ->assertActionHidden('hapusFoto')
            ->callAction('gantiFoto', ['foto' => $this->unggahan()])
            ->assertNotified('Foto disimpan.')
            ->assertActionVisible('hapusFoto');

        $foto = $murid->fresh()->foto;
        $this->assertNotNull($foto);
        Storage::disk('local')->assertExists($foto);

        Livewire::test(LihatMurid::class, ['record' => $murid->id])
            ->assertSee('/berkas/foto-murid/'.$murid->slug)
            ->callAction('hapusFoto')
            ->assertNotified('Foto dihapus.');

        $this->assertNull($murid->fresh()->foto);
        Storage::disk('local')->assertMissing($foto);
    }

    public function test_tombol_foto_tidak_tampil_bagi_peran_tanpa_izin_ubah(): void
    {
        $murid = $this->buatMurid();
        $this->actingAs($this->akun(PeranBawaan::KepalaRa));

        Livewire::test(LihatMurid::class, ['record' => $murid->id])
            ->assertActionHidden('gantiFoto')
            ->assertActionHidden('hapusFoto');
    }
}
