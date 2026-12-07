<?php

namespace Tests\Feature\Rapor;

use App\Actions\Rapor\MintaBukuInduk;
use App\Actions\Rapor\SetujuiRapor;
use App\Actions\Rapor\SimpanPemeriksaanKesehatan;
use App\Actions\Wali\SimpanDataTambahanMurid;
use App\Enums\Kesiswaan\GolonganDarah;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Rapor\BukuInduk;
use App\Filament\Pages\Rapor\PemeriksaanKesehatanKelas;
use App\Jobs\Rapor\BuatBukuInduk;
use App\Models\Rapor\PemeriksaanKesehatan;
use App\Models\Rapor\Pengukuran;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Rapor\BerkasBukuInduk;
use App\Support\Rapor\GambarKecil;
use App\Support\Rapor\SusunBukuInduk;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use setasign\Fpdi\Fpdi;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataRaporUji;
use Tests\TestCase;

/**
 * Buku induk, isian lembarnya, dan pemeriksaan kesehatan (spec 7.9).
 */
class BukuIndukTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataRaporUji;
    use RefreshDatabase;

    private Akun $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanRapor();
        Notification::fake();
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->aisyah->update(['nis' => '101232150027260002']);
        $this->bima->update(['nis' => '101232150027260001']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Isian pemeriksaan yang semuanya Baik, boleh ditimpa.
     *
     * @param  array<string, mixed>  $timpa
     * @return array<string, mixed>
     */
    private function periksa(array $timpa = []): array
    {
        return array_merge(array_fill_keys(array_keys(PemeriksaanKesehatan::BAGIAN), 'baik'), $timpa);
    }

    /**
     * Menerbitkan rapor Aisyah untuk semester ganjil.
     */
    private function terbitkanAisyah(): Rapor
    {
        $rapor = $this->lengkapi($this->aisyah);
        $this->ajukan($rapor);
        app(SetujuiRapor::class)->handle($this->kepala, [$rapor->fresh() ?? $rapor]);

        return $rapor->fresh() ?? $rapor;
    }

    public function test_hanya_wali_kelas_yang_mengisi_pemeriksaan_dan_satu_catatan_per_semester(): void
    {
        $simpan = app(SimpanPemeriksaanKesehatan::class);

        $simpan->handle($this->wali, $this->aisyah, $this->kelas, $this->ganjil, $this->periksa(['golongan_darah' => 'O', 'catatan' => ' Gigi susu tanggal ']));
        $simpan->handle($this->wali, $this->aisyah, $this->kelas, $this->ganjil, $this->periksa(['gigi' => 'cukup']));

        $this->assertSame(1, PemeriksaanKesehatan::query()->count());
        $this->assertSame('cukup', PemeriksaanKesehatan::query()->sole()->gigi->value);
        // Golongan darah yang dikosongkan tidak menghapus yang sudah tercatat.
        $this->assertSame(GolonganDarah::O, $this->aisyah->fresh()?->golongan_darah);

        foreach ([$this->pendamping, $this->operator, $this->kepala] as $lain) {
            try {
                $simpan->handle($lain, $this->aisyah, $this->kelas, $this->ganjil, $this->periksa());
                $this->fail('Seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->expectException(ValidationException::class);
        $simpan->handle($this->wali, $this->aisyah, $this->kelas, $this->ganjil, $this->periksa(['mata' => '']));
    }

    public function test_halaman_pemeriksaan_mengisi_lewat_aksi_baris_dan_pendamping_hanya_melihat(): void
    {
        Livewire::actingAs($this->wali)->test(PemeriksaanKesehatanKelas::class)
            ->set('data.kelas_id', $this->kelas->id)->set('data.semester_id', $this->ganjil->id)
            ->loadTable()
            ->assertCanSeeTableRecords([$this->aisyah, $this->bima])
            ->callTableAction('isi', $this->aisyah, $this->periksa(['kulit' => 'kurang']))
            ->assertHasNoTableActionErrors()
            ->assertSee('1 perlu perhatian');

        Livewire::actingAs($this->pendamping)->test(PemeriksaanKesehatanKelas::class)
            ->set('data.kelas_id', $this->kelas->id)->set('data.semester_id', $this->ganjil->id)
            ->loadTable()
            ->assertTableActionHidden('isi', $this->aisyah);
    }

    public function test_lembar_profil_memuat_yatim_piatu_kesehatan_dan_pengukuran_terakhir(): void
    {
        $this->aisyah->update(['ayah_status' => StatusOrangTua::Meninggal, 'saudara_kandung' => 2]);
        app(SimpanPemeriksaanKesehatan::class)->handle($this->wali, $this->aisyah, $this->kelas, $this->ganjil, $this->periksa(['mata' => 'cukup']));

        foreach (['2027-07-14' => [100, 15], '2027-07-20' => [102.5, 16]] as $tanggal => [$tinggi, $berat]) {
            Pengukuran::query()->updateOrCreate(['murid_id' => $this->aisyah->id, 'bulan' => substr($tanggal, 0, 7).'-01'], ['kelas_id' => $this->kelas->id, 'tanggal_ukur' => $tanggal, 'umur_bulan' => 60, 'tinggi_badan' => $tinggi, 'berat_badan' => $berat, 'lingkar_kepala' => 50, 'keterangan_tb' => 'Normal', 'keterangan_bb' => 'Normal', 'keterangan_lk' => 'Normal', 'dicatat_oleh_id' => $this->wali->id]);
        }

        $profil = app(SusunBukuInduk::class)->profil($this->aisyah->fresh() ?? $this->aisyah, $this->tahun, 7);

        $this->assertSame(7, $profil['nomor_urut']);
        $this->assertSame('Yatim', $profil['yatim_piatu']);
        $this->assertSame('2', $profil['saudara_kandung']);
        $this->assertSame('B', $profil['kelompok']);
        $this->assertSame('cukup', $profil['kesehatan']['B.ganjil']['mata']);
        $this->assertSame('102,5 cm', $profil['kesehatan']['B.ganjil']['tinggi']);
        $this->assertSame('16 kg', $profil['kesehatan']['B.ganjil']['berat']);
        $this->assertNull($profil['tamat']);
        $this->assertStringContainsString($this->aisyah->nama_lengkap, view('cetak.buku-induk', ['isi' => $profil])->render());
    }

    public function test_daftar_murid_berurut_nis_dan_menyertakan_yang_pindah(): void
    {
        $this->bima->forceFill(['status' => StatusMurid::Pindah, 'tanggal_keluar' => '2027-07-22', 'sekolah_tujuan' => 'TK Lain'])->save();

        $this->assertSame([$this->bima->id, $this->aisyah->id], array_values(array_intersect(SusunBukuInduk::daftarMurid($this->tahun), [$this->aisyah->id, $this->bima->id])));

        $profil = app(SusunBukuInduk::class)->profil($this->bima->fresh() ?? $this->bima, $this->tahun, 1);
        $this->assertSame('TK Lain', $profil['pindah']['sekolah']);
    }

    public function test_permintaan_hanya_untuk_yang_berizin_dan_tidak_ganda(): void
    {
        Queue::fake();
        $tahun = $this->tahun;

        foreach ([$this->wali, $this->pendamping] as $akun) {
            try {
                app(MintaBukuInduk::class)->handle($akun, $tahun, false);
                $this->fail('Seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        app(MintaBukuInduk::class)->handle($this->operator, $tahun, false);
        Queue::assertPushedOn('cetak', BuatBukuInduk::class);

        $this->expectException(ValidationException::class);
        app(MintaBukuInduk::class)->handle($this->kepala, $tahun, false);
    }

    public function test_pekerjaan_menggabungkan_profil_dan_rapor_terbit_dengan_halaman_genap_untuk_bolak_balik(): void
    {
        $this->terbitkanAisyah();
        $tahun = $this->tahun;
        $berkas = app(BerkasBukuInduk::class);
        $anak = count(SusunBukuInduk::daftarMurid($tahun));
        $halaman = [];

        foreach ([false, true] as $bolakBalik) {
            // Antrean tes berjalan langsung, jadi permintaan sekaligus menjalankan pekerjaannya.
            app(MintaBukuInduk::class)->handle($this->operator, $tahun, $bolakBalik);
            $keadaan = $berkas->baca((string) $tahun->id);

            $this->assertNotNull($keadaan);
            $this->assertSame('siap', $keadaan['status']);
            $this->assertSame($anak, $keadaan['kerjakan']);
            $halaman[] = (new Fpdi)->setSourceFile(Storage::disk('local')->path((string) $keadaan['berkas']));
            $this->assertSame(end($halaman), $keadaan['tambahan']['halaman']);
        }

        // Dua halaman profil per anak, ditambah rapor Terbit Aisyah. Bolak-balik menggenapkan halaman setiap anak.
        $rapor = $halaman[0] - 2 * $anak;
        $this->assertGreaterThan(0, $rapor);
        $this->assertSame($halaman[0] + $rapor % 2, $halaman[1]);
        $this->assertCount(1, Storage::disk('local')->allFiles(BerkasBukuInduk::FOLDER));
    }

    public function test_pekerjaan_bertahap_mengantrekan_bagian_berikutnya_dan_token_lama_diabaikan(): void
    {
        $tahun = $this->tahun;
        $berkas = app(BerkasBukuInduk::class);
        $semua = array_fill(0, BuatBukuInduk::ANAK_PER_BAGIAN + 1, $this->aisyah->id);
        $berkas->mulai((string) $tahun->id, 'token-baru', count($semua), ['murid' => $semua, 'bolak_balik' => false]);
        Queue::fake();

        (new BuatBukuInduk($tahun->id, 'token-lama'))->handle(app(SusunBukuInduk::class), $berkas);
        Queue::assertNothingPushed();
        $lama = $berkas->baca((string) $tahun->id);
        $this->assertNotNull($lama);
        $this->assertSame(0, $lama['kerjakan']);

        (new BuatBukuInduk($tahun->id, 'token-baru'))->handle(app(SusunBukuInduk::class), $berkas);
        Queue::assertPushed(BuatBukuInduk::class, fn (BuatBukuInduk $satu): bool => $satu->mulai === BuatBukuInduk::ANAK_PER_BAGIAN);
        $baru = $berkas->baca((string) $tahun->id);
        $this->assertNotNull($baru);
        $this->assertSame('proses', $baru['status']);
        $this->assertSame(BuatBukuInduk::ANAK_PER_BAGIAN, $baru['kerjakan']);
    }

    public function test_unduhan_hanya_untuk_yang_berizin_dan_tercatat(): void
    {
        $tahun = $this->tahun;
        $alamat = route('buku-induk.unduh', ['tahun' => $tahun->id]);

        $this->actingAs($this->operator)->get($alamat)->assertNotFound();

        app(MintaBukuInduk::class)->handle($this->operator, $tahun, false);

        $this->actingAs($this->wali)->get($alamat)->assertNotFound();
        $this->actingAs($this->kepala)->get($alamat)->assertOk()->assertDownload();
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::Ekspor)->where('keterangan', 'like', '%buku induk%')->exists());
    }

    public function test_halaman_buku_induk_membuat_dan_menampilkan_kemajuan(): void
    {
        Queue::fake();
        $tahun = $this->tahun;

        $halaman = Livewire::actingAs($this->operator)->test(BukuInduk::class)
            ->set('data.tahun_ajaran_id', $tahun->id)
            ->callAction('buat')
            ->assertSee('menunggu giliran')
            ->assertActionHidden('buat')
            ->assertActionHidden('unduh');

        $berkas = app(BerkasBukuInduk::class);
        $berkas->maju((string) $tahun->id, (string) $berkas->baca((string) $tahun->id)['token'], 1);
        $halaman->call('$refresh')->assertSee('1 dari');

        $this->actingAs($this->wali)->get(BukuInduk::getUrl())->assertForbidden();
    }

    public function test_wali_mengisi_isian_buku_induk_tetapi_tidak_isian_staf(): void
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $akun->anak()->attach($this->aisyah->id);

        app(SimpanDataTambahanMurid::class)->handle($akun, $this->aisyah, ['golongan_darah' => 'AB', 'saudara_tiri' => '1', 'ciri_khusus' => 'Tanda lahir', 'no_ijazah' => 'X-1']);

        $murid = $this->aisyah->refresh();
        $this->assertSame(GolonganDarah::AB, $murid->golongan_darah);
        $this->assertSame(1, $murid->saudara_tiri);
        $this->assertSame('Tanda lahir', $murid->ciri_khusus);
        $this->assertNull($murid->no_ijazah);
    }

    public function test_foto_diperkecil_untuk_buku_induk(): void
    {
        $gambar = imagecreatetruecolor(1600, 1200);
        ob_start();
        imagejpeg($gambar);
        $uri = GambarKecil::uri((string) ob_get_clean(), 800);

        $this->assertNotNull($uri);
        $ukuran = getimagesizefromstring((string) base64_decode(explode(',', $uri)[1]));
        $this->assertSame([800, 600], [$ukuran[0] ?? 0, $ukuran[1] ?? 0]);
        $this->assertNull(GambarKecil::uri('bukan gambar', 800));
    }
}
