<?php

namespace Tests\Feature\Rapor;

use App\Actions\Rapor\HapusBagianCapaian;
use App\Actions\Rapor\SiapkanTemplateRapor;
use App\Actions\Rapor\SimpanLatarRapor;
use App\Actions\Rapor\TambahBagianCapaian;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Rapor\TampilanRapor;
use App\Filament\Resources\Rapor\ButirCapaian\Pages\ManageButirCapaian;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Rapor\BagianCapaian;
use App\Models\Rapor\ButirCapaian;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Pengaturan;
use App\Support\Rapor\ContohRapor;
use App\Support\Rapor\LatarRapor;
use App\Support\Rapor\RaporPdf;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Tampilan PDF rapor mengikuti template Word (font, latar, kaki halaman), gambar latar yang dapat diganti Operator,
 * dan bagian capaian yang dinamis (A, B, C, D, dan seterusnya).
 */
class TampilanDanBagianRaporTest extends TestCase
{
    use DataAkademikUji;
    use GambarUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    /**
     * Membuat tahun ajaran Aktif dengan template bawaan (bagian A, B, C).
     */
    private function tahunDenganTemplate(int $awal = 2026): TahunAjaran
    {
        $tahun = $this->buatTahun($awal, StatusTahunAjaran::Aktif);
        app(SiapkanTemplateRapor::class)->handle($tahun);

        return $tahun;
    }

    private function operator(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    // --- Tampilan PDF ---

    public function test_tampilan_memakai_font_template_latar(): void
    {
        $html = View::make('cetak.rapor', ['isi' => ContohRapor::isi(app(Pengaturan::class))])->render();

        $this->assertStringContainsString("font-family: 'Tinos'", $html);
        $this->assertStringContainsString('Arimo-Italic.ttf', $html);
        $this->assertStringContainsString('Carlito-Regular.ttf', $html);
        $this->assertStringContainsString('class="latar-halaman"', $html);
        $this->assertStringContainsString('latar-rapor.jpg', $html);
        $this->assertStringNotContainsString('maskot', $html);
        $this->assertStringContainsString('latar-dokumentasi.jpg', $html);
        $this->assertSame(2, substr_count($html, 'lampiran-halaman"'));
        $this->assertStringNotContainsString('banner-lampiran', $html);
    }

    public function test_pdf_tetap_sembilan_halaman_dan_memuat_gambar_latar(): void
    {
        $pdf = RaporPdf::buat(ContohRapor::isi(app(Pengaturan::class)))->output();

        $this->assertSame(9, preg_match_all('~/Type\s*/Page[^s]~', $pdf));
        $this->assertLessThan(3 * 1024 * 1024, strlen($pdf), 'PDF satu rapor terlalu besar.');
    }

    // --- Latar yang dapat diganti ---

    public function test_bawaan_dipakai_sampai_operator_mengganti(): void
    {
        $latar = app(LatarRapor::class);

        $this->assertFalse($latar->diganti('rapor'));
        $this->assertStringEndsWith('resources/img/rapor/latar-rapor.jpg', $latar->rapor());
        $this->assertStringEndsWith('resources/img/rapor/latar-dokumentasi.jpg', $latar->dokumentasi());
    }

    public function test_operator_mengganti_latar_dikecilkan_privat_dan_tercatat(): void
    {
        app(SimpanLatarRapor::class)->handle($this->operator(), 'rapor', UploadedFile::fake()->createWithContent('latar.jpg', $this->jpeg(3000, 4000)));

        $latar = app(LatarRapor::class);
        $this->assertTrue($latar->diganti('rapor'));
        $this->assertFalse($latar->diganti('dokumentasi'));
        $ukuran = getimagesize($latar->rapor());
        $this->assertIsArray($ukuran);
        $this->assertSame(1800, max($ukuran[0], $ukuran[1]));
        $this->assertStringContainsString('latar_rapor', $latar->rapor());
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::LatarRaporSimpan->value)->count());
    }

    public function test_mengganti_ulang_menghapus_gambar_lama_dan_pdf_memakai_gambar_baru(): void
    {
        $operator = $this->operator();
        $simpan = app(SimpanLatarRapor::class);
        $simpan->handle($operator, 'rapor', UploadedFile::fake()->createWithContent('a.jpg', $this->jpeg(600, 800)));
        $lama = app(LatarRapor::class)->rapor();
        $simpan->handle($operator, 'rapor', UploadedFile::fake()->createWithContent('b.jpg', $this->jpeg(600, 800)));
        $baru = app(LatarRapor::class)->rapor();

        $this->assertNotSame($lama, $baru);
        $this->assertFileDoesNotExist($lama);
        $this->assertFileExists($baru);
        $this->assertStringContainsString(basename($baru), View::make('cetak.rapor', ['isi' => ContohRapor::isi(app(Pengaturan::class))])->render());
    }

    public function test_kembali_ke_bawaan_menghapus_unggahan(): void
    {
        $operator = $this->operator();
        app(SimpanLatarRapor::class)->handle($operator, 'dokumentasi', UploadedFile::fake()->createWithContent('a.png', $this->png(500, 700)));
        $unggahan = app(LatarRapor::class)->dokumentasi();

        app(SimpanLatarRapor::class)->handle($operator, 'dokumentasi', null);

        $this->assertFalse(app(LatarRapor::class)->diganti('dokumentasi'));
        $this->assertFileDoesNotExist($unggahan);
        $this->assertStringEndsWith('latar-dokumentasi.jpg', app(LatarRapor::class)->dokumentasi());
    }

    public function test_berkas_unggahan_yang_hilang_kembali_ke_bawaan(): void
    {
        app(SimpanLatarRapor::class)->handle($this->operator(), 'rapor', UploadedFile::fake()->createWithContent('a.jpg', $this->jpeg(600, 800)));
        Storage::disk('local')->deleteDirectory('latar_rapor');

        $this->assertStringEndsWith('latar-rapor.jpg', app(LatarRapor::class)->rapor());
    }

    public function test_latar_bukan_gambar_atau_jenis_tidak_dikenal_ditolak(): void
    {
        $operator = $this->operator();

        try {
            app(SimpanLatarRapor::class)->handle($operator, 'rapor', UploadedFile::fake()->createWithContent('a.jpg', $this->pdf()));
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertFalse(app(LatarRapor::class)->diganti('rapor'));
        }

        $this->expectException(ValidationException::class);
        app(SimpanLatarRapor::class)->handle($operator, 'lain', UploadedFile::fake()->createWithContent('a.jpg', $this->jpeg()));
    }

    public function test_guru_dan_wali_tidak_boleh_mengganti_latar(): void
    {
        foreach ([PeranBawaan::Guru, PeranBawaan::Wali, PeranBawaan::Bendahara] as $peran) {
            try {
                app(SimpanLatarRapor::class)->handle(Akun::factory()->berperan($peran)->create(), 'rapor', UploadedFile::fake()->createWithContent('a.jpg', $this->jpeg()));
                $this->fail("{$peran->nama()} seharusnya ditolak.");
            } catch (AuthorizationException) {
                $this->assertFalse(app(LatarRapor::class)->diganti('rapor'));
            }
        }
    }

    public function test_halaman_tampilan_rapor_untuk_operator_dan_kepala_ra_saja(): void
    {
        $this->actingAs($this->operator());
        Livewire::test(TampilanRapor::class)->assertSee('Gambar bawaan');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());
        Livewire::test(TampilanRapor::class)->assertSee('Latar Halaman Rapor');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create());
        $this->get(TampilanRapor::getUrl())->assertForbidden();
    }

    public function test_halaman_tampilan_rapor_mengembalikan_ke_bawaan(): void
    {
        $operator = $this->operator();
        app(SimpanLatarRapor::class)->handle($operator, 'rapor', UploadedFile::fake()->createWithContent('a.jpg', $this->jpeg(600, 800)));
        $this->actingAs($operator);

        Livewire::test(TampilanRapor::class)->assertSee('Gambar yang Anda unggah')->call('kembalikan', 'rapor');

        $this->assertFalse(app(LatarRapor::class)->diganti('rapor'));
    }

    // --- Bagian dinamis ---

    public function test_bagian_baru_mendapat_kode_berikutnya_di_akhir(): void
    {
        $tahun = $this->tahunDenganTemplate();

        $d = app(TambahBagianCapaian::class)->handle($this->operator(), ['tahun_ajaran_id' => $tahun->id, 'nama' => 'Hafalan', 'kalimat_capaian_umum' => 'Anak menghafal.']);
        $e = app(TambahBagianCapaian::class)->handle($this->operator(), ['tahun_ajaran_id' => $tahun->id, 'nama' => 'Seni', 'kalimat_capaian_umum' => 'Anak berkarya.']);

        $this->assertSame('D', $d->kode);
        $this->assertSame(4, $d->urutan);
        $this->assertSame('E', $e->kode);
        $this->assertSame(['A', 'B', 'C', 'D', 'E'], BagianCapaian::query()->orderBy('urutan')->pluck('kode')->all());
        $this->assertSame(2, LogAktivitas::query()->where('aksi', AksiLog::BagianCapaianTambah->value)->count());
    }

    public function test_bagian_paling_banyak_dua_puluh_enam(): void
    {
        $tahun = $this->tahunDenganTemplate();

        for ($i = 3; $i < TambahBagianCapaian::BATAS; $i++) {
            app(TambahBagianCapaian::class)->handle($this->operator(), ['tahun_ajaran_id' => $tahun->id, 'nama' => "Bagian {$i}", 'kalimat_capaian_umum' => 'Kalimat.']);
        }

        $this->assertSame('Z', BagianCapaian::query()->orderByDesc('urutan')->firstOrFail()->kode);

        $this->expectException(ValidationException::class);
        app(TambahBagianCapaian::class)->handle($this->operator(), ['tahun_ajaran_id' => $tahun->id, 'nama' => 'Terlalu banyak', 'kalimat_capaian_umum' => 'Kalimat.']);
    }

    public function test_bagian_baru_ditolak_untuk_tahun_selesai_dan_tanpa_isian(): void
    {
        $tahun = $this->tahunDenganTemplate();

        try {
            app(TambahBagianCapaian::class)->handle($this->operator(), ['tahun_ajaran_id' => $tahun->id, 'nama' => '', 'kalimat_capaian_umum' => '']);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('nama', $e->errors());
        }

        $tahun->update(['status' => StatusTahunAjaran::Selesai]);

        $this->expectException(ValidationException::class);
        app(TambahBagianCapaian::class)->handle($this->operator(), ['tahun_ajaran_id' => $tahun->id, 'nama' => 'Baru', 'kalimat_capaian_umum' => 'Kalimat.']);
    }

    public function test_hanya_pemegang_izin_menambah_dan_menghapus_bagian(): void
    {
        $tahun = $this->tahunDenganTemplate();
        $guru = $this->buatGuru();

        try {
            app(TambahBagianCapaian::class)->handle($guru, ['tahun_ajaran_id' => $tahun->id, 'nama' => 'Baru', 'kalimat_capaian_umum' => 'Kalimat.']);
            $this->fail('Seharusnya ditolak.');
        } catch (AuthorizationException) {
            $this->assertSame(3, BagianCapaian::query()->count());
        }

        $this->expectException(AuthorizationException::class);
        app(HapusBagianCapaian::class)->handle($guru, BagianCapaian::query()->firstOrFail());
    }

    public function test_bagian_yang_masih_punya_butir_tidak_dapat_dihapus(): void
    {
        $this->tahunDenganTemplate();

        $this->expectException(ValidationException::class);
        app(HapusBagianCapaian::class)->handle($this->operator(), BagianCapaian::query()->where('kode', 'A')->firstOrFail());
    }

    public function test_hapus_bagian_merapikan_kode_dan_urutan(): void
    {
        $tahun = $this->tahunDenganTemplate();
        $operator = $this->operator();
        $d = app(TambahBagianCapaian::class)->handle($operator, ['tahun_ajaran_id' => $tahun->id, 'nama' => 'Hafalan', 'kalimat_capaian_umum' => 'Kalimat.']);
        $e = app(TambahBagianCapaian::class)->handle($operator, ['tahun_ajaran_id' => $tahun->id, 'nama' => 'Seni', 'kalimat_capaian_umum' => 'Kalimat.']);
        $b = BagianCapaian::query()->where('kode', 'B')->firstOrFail();
        ButirCapaian::query()->where('bagian_capaian_id', $b->id)->delete();

        app(HapusBagianCapaian::class)->handle($operator, $b);

        $this->assertSame(['A', 'B', 'C', 'D'], BagianCapaian::query()->orderBy('urutan')->pluck('kode')->all());
        $this->assertSame([1, 2, 3, 4], BagianCapaian::query()->orderBy('urutan')->pluck('urutan')->all());
        // Bagian Hafalan (dulu D) kini C, dan Seni (dulu E) kini D.
        $this->assertSame('C', $d->fresh()?->kode);
        $this->assertSame('D', $e->fresh()?->kode);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::BagianCapaianHapus->value)->count());
    }

    public function test_bagian_tahun_selesai_tidak_dapat_dihapus(): void
    {
        $tahun = $this->tahunDenganTemplate();
        $operator = $this->operator();
        $d = app(TambahBagianCapaian::class)->handle($operator, ['tahun_ajaran_id' => $tahun->id, 'nama' => 'Hafalan', 'kalimat_capaian_umum' => 'Kalimat.']);
        $tahun->update(['status' => StatusTahunAjaran::Selesai]);

        $this->expectException(ValidationException::class);
        app(HapusBagianCapaian::class)->handle($operator, $d);
    }

    public function test_pdf_mencetak_satu_halaman_untuk_setiap_bagian(): void
    {
        $isi = ContohRapor::isi(app(Pengaturan::class));
        $isi['bagian'][] = ['kode' => 'D', 'judul' => 'HAFALAN', 'judul_tabel' => 'CAPAIAN HAFALAN', 'kalimat_umum' => 'Anak menghafal.', 'butir' => [['teks' => 'Anak hafal surat pendek.', 'tingkat' => 'Berkembang Sangat Baik']]];

        $html = View::make('cetak.rapor', ['isi' => $isi])->render();
        $pdf = RaporPdf::buat($isi)->output();

        $this->assertStringContainsString('D. HAFALAN', $html);
        $this->assertSame(10, preg_match_all('~/Type\s*/Page[^s]~', $pdf));
    }

    public function test_halaman_template_operator_menambah_dan_menghapus_bagian(): void
    {
        $tahun = $this->tahunDenganTemplate();
        $this->actingAs($this->operator());

        Livewire::test(ManageButirCapaian::class)
            ->callAction('tambahBagian', ['tahun_ajaran_id' => $tahun->id, 'nama' => 'Hafalan', 'kalimat_capaian_umum' => 'Anak menghafal.'])
            ->assertNotified('Bagian ditambahkan.');

        $d = BagianCapaian::query()->where('kode', 'D')->firstOrFail();

        Livewire::test(ManageButirCapaian::class)
            ->callAction('hapusBagian', ['tahun_ajaran_id' => $tahun->id, 'bagian_capaian_id' => $d->id])
            ->assertNotified('Bagian dihapus.');

        $this->assertFalse(BagianCapaian::query()->whereKey($d->id)->exists());
    }

    public function test_halaman_tampilan_rapor_menyimpan_satu_gambar_yang_dipilih(): void
    {
        Livewire::actingAs($this->operator())->test(TampilanRapor::class)
            ->fillForm(['qiroati' => UploadedFile::fake()->image('logo.png', 200, 200)])
            ->call('simpan')
            ->assertHasNoFormErrors()
            ->assertNotified('Latar rapor disimpan.');

        $this->assertTrue(app(LatarRapor::class)->diganti('qiroati'));

        Livewire::actingAs($this->operator())->test(TampilanRapor::class)
            ->callAction('kembalikanGambar', arguments: ['jenis' => 'qiroati'])
            ->assertNotified('Logo Qiroati dihapus.');

        app(Pengaturan::class)->lupakan();
        $this->assertFalse(app(LatarRapor::class)->diganti('qiroati'));
    }
}
