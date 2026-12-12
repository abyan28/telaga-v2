<?php

namespace Tests\Feature\Filament;

use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Keuangan\Tagihan\Pages\ManageTagihan;
use App\Filament\Resources\Keuangan\Tagihan\TagihanResource;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use Filament\Forms\Components\Select;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Task 12.17: dropdown panel staf memakai tampilan panel, menampilkan paling banyak 50 pilihan saat diklik, dan tetap
 * menerima pilihan di luar 50 pertama.
 */
class DropdownPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_select_dan_saringan_tidak_memakai_dropdown_bawaan_peramban(): void
    {
        $this->assertFalse(Select::make('a')->options(['x' => 'X'])->isNative());
        $this->assertFalse(SelectFilter::make('b')->isNative());
    }

    public function test_daftar_awal_50_murid_dan_murid_ke_55_tetap_dapat_disimpan(): void
    {
        foreach (range(1, 55) as $i) {
            Murid::factory()->create(['nama_lengkap' => sprintf('Anak %02d', $i)]);
        }

        $terakhir = Murid::query()->where('nama_lengkap', 'Anak 55')->sole();
        $isian = TagihanResource::pilihanMurid('murid_id', 'Murid');

        $this->assertCount(50, $isian->getOptions());
        $this->assertArrayNotHasKey($terakhir->id, $isian->getOptions());
        $this->assertArrayHasKey($terakhir->id, $isian->getSearchResults('Anak 55'));

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());
        Livewire::test(ManageTagihan::class)
            ->callAction('create', [
                'murid_id' => $terakhir->id,
                'jenis_tagihan_id' => JenisTagihan::query()->where('kode', 'biaya_kegiatan')->value('id'),
                'nama' => 'Outbound',
                'nominal' => 50_000,
                'jatuh_tempo' => today()->addMonth()->toDateString(),
            ])
            ->assertHasNoFormErrors();

        $this->assertTrue(Tagihan::query()->where('murid_id', $terakhir->id)->exists());
    }
}
