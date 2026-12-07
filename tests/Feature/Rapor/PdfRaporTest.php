<?php

namespace Tests\Feature\Rapor;

use App\Actions\Rapor\MintaPdfRaporKelas;
use App\Actions\Rapor\SetujuiRapor;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Rapor\PengisianRapor;
use App\Jobs\Rapor\BuatPdfRaporKelas;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Rapor\GabungPdf;
use App\Support\Rapor\IsiCetakRapor;
use App\Support\Rapor\PdfKelas;
use App\Support\Rapor\RaporPdf;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataRaporUji;
use Tests\TestCase;

/**
 * PDF rapor per murid dan per kelas lewat antrean (spec 7.5).
 */
class PdfRaporTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataRaporUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanRapor();
        Notification::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Melengkapi, mengajukan, dan menerbitkan rapor Aisyah.
     */
    private function terbitkanAisyah(): Rapor
    {
        $rapor = $this->lengkapi($this->aisyah);
        $this->ajukan($rapor);
        app(SetujuiRapor::class)->handle($this->kepala, [$rapor->fresh() ?? $rapor]);

        return $rapor->fresh() ?? $rapor;
    }

    /**
     * Jumlah halaman sebuah PDF.
     */
    private function halaman(string $isi): int
    {
        return (new Fpdi)->setSourceFile(StreamReader::createByString($isi));
    }

    public function test_isi_cetak_rapor_terbit_memakai_salinan_dan_draf_diberi_tanda_pratinjau(): void
    {
        $terbit = $this->terbitkanAisyah();
        $this->aisyah->update(['nama_lengkap' => 'Nama Baru']);

        $isi = app(IsiCetakRapor::class)->untuk($terbit);
        $this->assertSame('Aisyah Putri', $isi['murid']['nama']);
        $this->assertArrayNotHasKey('tanda', $isi);

        // Draf dapat dicetak walau tanggal pembagian belum diatur.
        $this->ganjil->update(['tanggal_pembagian_rapor' => null]);
        $draf = app(IsiCetakRapor::class)->untuk($this->rapor($this->bima));
        $this->assertSame(IsiCetakRapor::TANDA_PRATINJAU, $draf['tanda']);
        $this->assertNull($draf['pengesahan']['tanggal']);
        $this->assertStringContainsString('....................', view('cetak.rapor', ['isi' => $draf])->render());
        $this->assertStringStartsWith('%PDF', (string) RaporPdf::buat($draf)->output());
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function pengunduh(): array
    {
        return [
            'wali kelas' => ['wali', true],
            'guru pendamping' => ['pendamping', true],
            'Operator' => ['operator', true],
            'Kepala RA' => ['kepala', true],
            'guru kelas lain' => ['guru_lain', false],
            'Bendahara' => ['bendahara', false],
            'wali murid' => ['wali_murid', false],
        ];
    }

    /**
     * Akun sesuai nama pada penyedia data.
     */
    private function akunBernama(string $siapa): Akun
    {
        return match ($siapa) {
            'wali' => $this->wali,
            'pendamping' => $this->pendamping,
            'kepala' => $this->kepala,
            'operator' => Akun::factory()->berperan(PeranBawaan::Operator)->create(),
            'bendahara' => Akun::factory()->berperan(PeranBawaan::Bendahara)->create(),
            'guru_lain' => tap($this->buatGuru('Guru Lain'), fn (Akun $guru) => $this->buatPenugasan($this->buatKelas($this->tahun, 'B2', 'B'), $guru, JenisPenugasan::WaliKelas, '2027-07-12')),
            default => Akun::factory()->berperan(PeranBawaan::Wali)->create(),
        };
    }

    #[DataProvider('pengunduh')]
    public function test_unduhan_pdf_satu_rapor_hanya_untuk_yang_berhak(string $siapa, bool $boleh): void
    {
        $rapor = $this->rapor($this->aisyah);

        $respons = $this->actingAs($this->akunBernama($siapa))->get(route('rapor.unduh', $rapor));

        if (! $boleh) {
            $respons->assertNotFound();
            $this->assertFalse(LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->exists());

            return;
        }

        $respons->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('rapor-aisyah-putri-ganjil.pdf', (string) $respons->headers->get('content-disposition'));
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->exists());
    }

    public function test_permintaan_pdf_kelas_mengantrekan_satu_pekerjaan_dan_menolak_yang_ganda(): void
    {
        Queue::fake();

        app(MintaPdfRaporKelas::class)->handle($this->wali, $this->kelas, $this->ganjil);
        Queue::assertPushedOn('cetak', BuatPdfRaporKelas::class);
        $this->assertSame('antre', app(PdfKelas::class)->keadaan($this->kelas->id, $this->ganjil->id)['status'] ?? null);

        try {
            app(MintaPdfRaporKelas::class)->handle($this->kepala, $this->kelas, $this->ganjil);
            $this->fail('Permintaan ganda seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('sedang dibuat', $e->errors()['rapor'][0]);
        }

        // Antrean yang macet lebih dari 15 menit boleh diminta ulang.
        Carbon::setTestNow(now()->addMinutes(PdfKelas::MENIT_MACET + 1));
        app(MintaPdfRaporKelas::class)->handle($this->kepala, $this->kelas, $this->ganjil);
        Queue::assertPushed(BuatPdfRaporKelas::class, 2);
    }

    public function test_permintaan_pdf_kelas_ditolak_untuk_yang_tidak_berhak_dan_kelas_tanpa_rapor(): void
    {
        Queue::fake();

        try {
            app(MintaPdfRaporKelas::class)->handle($this->akunBernama('bendahara'), $this->kelas, $this->ganjil);
            $this->fail('Bendahara seharusnya ditolak.');
        } catch (AuthorizationException) {
        }

        $kosong = $this->buatKelas($this->tahun, 'B3', 'B');
        $this->expectException(ValidationException::class);
        app(MintaPdfRaporKelas::class)->handle($this->kepala, $kosong, $this->ganjil);
    }

    public function test_pekerjaan_menggabungkan_semua_rapor_kelas_termasuk_draf(): void
    {
        $terbit = $this->terbitkanAisyah();
        $isiCetak = app(IsiCetakRapor::class);
        $harapan = $this->halaman((string) RaporPdf::buat($isiCetak->untuk($terbit))->output())
            + $this->halaman((string) RaporPdf::buat($isiCetak->untuk($this->rapor($this->bima)))->output());

        // Antrean tes sinkron, sehingga pekerjaan langsung selesai.
        app(MintaPdfRaporKelas::class)->handle($this->wali, $this->kelas, $this->ganjil);

        $keadaan = app(PdfKelas::class)->keadaan($this->kelas->id, $this->ganjil->id);
        $this->assertNotNull($keadaan);
        $this->assertSame('siap', $keadaan['status']);
        $this->assertSame(2, $keadaan['jumlah']);
        $this->assertSame(1, $keadaan['pratinjau']);
        $this->assertSame($harapan, $this->halaman((string) Storage::disk('local')->get((string) $keadaan['berkas'])));

        // Dibuat ulang: berkas lama diganti.
        app(MintaPdfRaporKelas::class)->handle($this->wali, $this->kelas, $this->ganjil);
        Storage::disk('local')->assertMissing((string) $keadaan['berkas']);
        $this->assertCount(1, Storage::disk('local')->files(PdfKelas::FOLDER));
    }

    public function test_pekerjaan_lama_tidak_menimpa_permintaan_baru_dan_kegagalan_tercatat(): void
    {
        $pdfKelas = app(PdfKelas::class);
        $pdfKelas->antre($this->kelas->id, $this->ganjil->id, 'baru');

        (new BuatPdfRaporKelas($this->kelas->id, $this->ganjil->id, 'lama'))->handle(app(IsiCetakRapor::class), $pdfKelas);
        $this->assertSame('antre', $pdfKelas->keadaan($this->kelas->id, $this->ganjil->id)['status'] ?? null);
        $this->assertSame([], Storage::disk('local')->files(PdfKelas::FOLDER));

        (new BuatPdfRaporKelas($this->kelas->id, $this->ganjil->id, 'baru'))->failed(null);
        $this->assertSame('gagal', $pdfKelas->keadaan($this->kelas->id, $this->ganjil->id)['status'] ?? null);
        $this->assertFalse($pdfKelas->sedangDibuat($this->kelas->id, $this->ganjil->id));
    }

    public function test_unduhan_pdf_kelas_hanya_jika_siap_dan_berhak(): void
    {
        $url = route('rapor-kelas.unduh', ['kelas' => $this->kelas->id, 'semester' => $this->ganjil->id]);
        $this->actingAs($this->wali)->get($url)->assertNotFound();

        app(MintaPdfRaporKelas::class)->handle($this->wali, $this->kelas, $this->ganjil);

        $this->actingAs($this->akunBernama('bendahara'))->get($url)->assertNotFound();
        $respons = $this->actingAs($this->kepala)->get($url)->assertOk();
        $this->assertStringContainsString('rapor-kelas-b1-ganjil.pdf', (string) $respons->headers->get('content-disposition'));
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->exists());
    }

    public function test_pdf_kelas_lebih_dari_24_jam_dihapus_setiap_jam(): void
    {
        $disk = Storage::disk('local');
        $disk->put(PdfKelas::FOLDER.'/lama.pdf', 'x');
        $disk->put(PdfKelas::FOLDER.'/baru.pdf', 'x');
        // Waktu uji dibekukan, jadi waktu berkas diatur terhadap waktu uji.
        touch($disk->path(PdfKelas::FOLDER.'/lama.pdf'), now()->subHours(25)->getTimestamp());
        touch($disk->path(PdfKelas::FOLDER.'/baru.pdf'), now()->subHours(23)->getTimestamp());

        $this->artisan('telaga:hapus-pdf-rapor')->assertSuccessful();

        $disk->assertMissing(PdfKelas::FOLDER.'/lama.pdf');
        $disk->assertExists(PdfKelas::FOLDER.'/baru.pdf');
    }

    public function test_tombol_pdf_kelas_di_halaman_pengisian_rapor(): void
    {
        Queue::fake();
        $this->actingAs($this->wali);

        Livewire::test(PengisianRapor::class)
            ->assertActionVisible('buatPdfKelas')
            ->assertActionHidden('unduhPdfKelas')
            ->callAction('buatPdfKelas')
            ->assertActionHidden('buatPdfKelas')
            ->assertSeeHtml('data-status="antre"');

        $this->assertTrue(app(PdfKelas::class)->selesai($this->kelas->id, $this->ganjil->id, (string) app(PdfKelas::class)->keadaan($this->kelas->id, $this->ganjil->id)['token'], PdfKelas::FOLDER.'/a.pdf', 2, 2));
        Storage::disk('local')->put(PdfKelas::FOLDER.'/a.pdf', 'x');

        Livewire::test(PengisianRapor::class)
            ->assertActionVisible('unduhPdfKelas')
            ->assertActionVisible('buatPdfKelas')
            ->assertSeeHtml('data-status="siap"');
    }

    public function test_pdf_gabungan_menjaga_ukuran_halaman(): void
    {
        $satu = (string) RaporPdf::buat(app(IsiCetakRapor::class)->untuk($this->rapor($this->aisyah)))->output();
        $gabung = new GabungPdf;
        $gabung->tambah($satu);
        $gabung->tambah($satu);

        $this->assertSame($this->halaman($satu) * 2, $gabung->jumlahHalaman());
        $this->assertSame($gabung->jumlahHalaman(), $this->halaman($gabung->hasil()));
    }
}
