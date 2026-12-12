<?php

namespace Tests\Feature\Surat;

use App\Actions\Surat\BuatDrafSurat;
use App\Actions\Surat\SimpanJenisSurat;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Surat\JenisSurat\Pages\UbahJenisSurat;
use App\Filament\Resources\Surat\Surat\Pages\BuatSurat;
use App\Filament\Resources\Surat\Surat\Pages\UbahSurat;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Surat\JenisSurat;
use App\Models\Surat\Surat;
use App\Support\Surat\PratinjauSurat;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Task 12.19: panel Pratinjau surat di Buat Surat, Ubah Surat, dan Jenis Surat. Tidak menyimpan apa pun, selalu bercap,
 * dan izinnya sama dengan halaman isiannya.
 */
class PratinjauSuratTest extends TestCase
{
    use RefreshDatabase;

    private Akun $operator;

    private Akun $admin;

    private Murid $murid;

    private JenisSurat $jenis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->murid = Murid::factory()->create(['nama_lengkap' => 'Ani Pratiwi']);
        $this->jenis = app(SimpanJenisSurat::class)->handle($this->admin, [
            'nama' => 'Keterangan Aktif', 'kode' => 'SKA', 'sumber_data' => 'murid', 'ukuran_kertas' => 'a4',
            'template' => '<p>Nomor: <span data-type="mergeTag" data-id="nomor_surat"></span></p><p>Menerangkan <span data-type="mergeTag" data-id="nama_murid"></span> masih belajar.</p>',
        ]);
    }

    /**
     * Draf surat untuk murid uji.
     */
    private function draf(): Surat
    {
        return app(BuatDrafSurat::class)->handle($this->operator, ['jenis_surat_id' => $this->jenis->id, 'murid_id' => $this->murid->id]);
    }

    public function test_buat_surat_menampilkan_pratinjau_setelah_jenis_dan_murid_dipilih_tanpa_membuat_draf(): void
    {
        $this->actingAs($this->operator);

        Livewire::test(BuatSurat::class)
            ->assertDontSee('telaga-pratinjau-lembar', false)
            ->fillForm(['jenis_surat_id' => $this->jenis->id])
            ->assertDontSee('telaga-pratinjau-lembar', false)
            ->fillForm(['murid_id' => $this->murid->id])
            ->assertSee('telaga-pratinjau-lembar', false)
            ->assertSee('Ani Pratiwi')
            ->assertSee('Belum disimpan');

        $this->assertSame(0, Surat::query()->count());
    }

    public function test_ubah_surat_mengikuti_isi_di_layar_tanpa_menyimpan(): void
    {
        $surat = $this->draf();
        $this->actingAs($this->operator);

        Livewire::test(UbahSurat::class, ['record' => $surat->getRouteKey()])
            ->assertSee('telaga-pratinjau-lembar', false)
            ->assertDontSee('Belum disimpan')
            ->fillForm(['isi' => '<p>Kalimat yang baru diketik.</p>'])
            ->assertSee('Kalimat yang baru diketik.')
            ->assertSee('Belum disimpan');

        $this->assertStringNotContainsString('baru diketik', $surat->refresh()->isi);
    }

    public function test_lembar_bercap_draf_tanpa_gambar_tanda_tangan_dan_menyaring_isian(): void
    {
        $surat = $this->draf();
        $this->actingAs($this->operator);

        $lembar = app(PratinjauSurat::class)->draf($surat, '<p>Halo<script>alert(1)</script></p>', 'f4');

        $this->assertStringContainsString('class="cap">DRAF', $lembar['html']);
        $this->assertStringNotContainsString('class="tanda"', $lembar['html']);
        $this->assertStringNotContainsString('class="stempel"', $lembar['html']);
        $this->assertStringNotContainsString('<script', $lembar['html']);
        $this->assertStringNotContainsString('@font-face', $lembar['html']);
        $this->assertSame([215, 330], [$lembar['lebar'], $lembar['tinggi']]);
        $this->assertTrue($lembar['belumDisimpan']);
    }

    public function test_pratinjau_template_menampilkan_nama_isian(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(UbahJenisSurat::class, ['record' => $this->jenis->getRouteKey()])
            ->assertSee('telaga-pratinjau-lembar', false)
            ->assertSee('PRATINJAU')
            ->assertDontSee('Belum disimpan')
            ->fillForm(['ukuran_kertas' => 'f4'])
            ->assertSee('Belum disimpan');
    }

    public function test_pratinjau_memeriksa_izin_yang_sama_dengan_halaman_isiannya(): void
    {
        $surat = $this->draf();
        $pratinjau = app(PratinjauSurat::class);
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();

        foreach ([
            fn () => $pratinjau->draf($surat, '<p>x</p>', 'a4'),
            fn () => $pratinjau->baru($this->jenis->id, $this->murid->id, null),
            fn () => $pratinjau->template($this->jenis, 'murid', '<p>x</p>', 'a4'),
        ] as $panggil) {
            $this->actingAs($guru);

            try {
                $panggil();
                $this->fail('Pratinjau seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->actingAs($this->operator);
        $this->expectException(AuthorizationException::class);
        $pratinjau->template($this->jenis, 'murid', '<p>x</p>', 'a4');
    }
}
