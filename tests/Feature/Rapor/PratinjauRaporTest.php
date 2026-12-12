<?php

namespace Tests\Feature\Rapor;

use App\Actions\Rapor\SiapkanTemplateRapor;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Rapor\IsiRapor;
use App\Filament\Resources\Rapor\ButirCapaian\Pages\ManageButirCapaian;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Rapor\BagianCapaian;
use App\Models\Sistem\Akun;
use App\Support\Pengaturan;
use App\Support\Rapor\ContohRapor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataRaporUji;
use Tests\TestCase;

/**
 * Task 12.20: contoh rapor mengikuti template tahun ajaran pilihan, dan Pratinjau di Isi Rapor menyimpan draf lebih dulu.
 */
class PratinjauRaporTest extends TestCase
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
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_contoh_rapor_memakai_butir_tahun_ajaran_yang_dipilih(): void
    {
        $bagian = BagianCapaian::query()->where('tahun_ajaran_id', $this->tahun->id)->orderBy('urutan')->firstOrFail();
        $bagian->butir()->firstOrFail()->update(['teks' => 'Butir khusus tahun ini']);

        $isi = ContohRapor::untukTahun(app(Pengaturan::class), $this->tahun);

        $this->assertSame($this->tahun->nama, $isi['tahun_pelajaran']);
        $this->assertSame('Butir khusus tahun ini', $isi['bagian'][0]['butir'][0]['teks']);
        $this->assertNotEmpty($isi['panca_cinta']);
        $this->assertNotEmpty($isi['lampiran']);
        $this->assertStringContainsString('CONTOH', $isi['tanda']);
    }

    public function test_contoh_rapor_dan_hafalan_hanya_untuk_pengatur_rapor(): void
    {
        app(SiapkanTemplateRapor::class)->handle($this->tahun);
        $tingkat = Tingkat::query()->orderBy('urutan')->firstOrFail();
        $alamat = [route('rapor.contoh', $this->tahun), route('rapor.contoh-hafalan', [$this->tahun, $tingkat])];

        foreach ($alamat as $satu) {
            $this->actingAs($this->wali)->get($satu)->assertForbidden();
            $this->actingAs($this->operator)->get($satu)->assertOk()->assertHeader('content-type', 'application/pdf');
        }

        Livewire::test(ManageButirCapaian::class)->assertActionVisible('lihatContoh')
            ->mountAction('lihatContoh')->assertSee($this->tahun->nama);
    }

    public function test_pratinjau_di_isi_rapor_menyimpan_draf_dulu(): void
    {
        $rapor = $this->rapor($this->aisyah);
        $this->actingAs($this->wali);

        Livewire::test(IsiRapor::class, ['rapor' => $rapor])
            ->assertActionVisible('pratinjau')
            ->assertActionHidden('pdf')
            ->fillForm(['refleksi_guru' => 'Ditulis sebelum pratinjau.'])
            ->callAction('pratinjau')
            ->assertHasNoFormErrors();

        $this->assertSame('Ditulis sebelum pratinjau.', $rapor->refresh()->refleksi_guru);

        // Kepala RA tidak dapat mengubah isi, jadi tombolnya hanya membuka PDF.
        $this->actingAs($this->kepala);
        Livewire::test(IsiRapor::class, ['rapor' => $rapor])->assertActionHidden('pratinjau')->assertActionVisible('pdf');
    }
}
