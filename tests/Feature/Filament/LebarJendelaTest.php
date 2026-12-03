<?php

namespace Tests\Feature\Filament;

use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\Kelas\Pages\ManageKelas;
use App\Filament\Resources\Kesiswaan\TahunAjaran\Pages\ManageTahunAjaran;
use App\Filament\Resources\Sistem\Peran\Pages\ManagePeran;
use App\Filament\Resources\Sistem\Peran\PeranResource;
use App\Models\Sistem\Akun;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Support\Enums\Width;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Lebar jendela mengambang panel staf mengikuti isinya (ui 2, Jendela mengambang), bukan bawaan Filament 4xl untuk semua isian.
 */
class LebarJendelaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create());
    }

    /**
     * Lebar jendela dari aksi yang sedang terbuka di halaman.
     */
    private function lebarTerbuka(Component $laman): Width|string|null
    {
        $this->assertTrue(method_exists($laman, 'getMountedAction'));

        return $laman->getMountedAction()?->getModalWidth();
    }

    public function test_konfirmasi_tanpa_isian_tetap_sempit_dan_isian_satu_kolom_selebar_lg(): void
    {
        $this->assertSame(Width::Medium, Action::make('konfirmasi')->requiresConfirmation()->getModalWidth());
        $this->assertSame(Width::Large, Action::make('isian')->schema([TextInput::make('nama')])->getModalWidth());
    }

    public function test_tambah_kelas_tiga_isian_selebar_lg(): void
    {
        $halaman = Livewire::test(ManageKelas::class)->mountAction('create');

        $this->assertSame(Width::Large, $this->lebarTerbuka($halaman->instance()));
    }

    public function test_tahun_ajaran_berbagian_dua_kolom_selebar_2xl(): void
    {
        $halaman = Livewire::test(ManageTahunAjaran::class)->mountAction('create');

        $this->assertSame(Width::TwoExtraLarge, $this->lebarTerbuka($halaman->instance()));
    }

    public function test_izin_peran_memakai_lebar_4xl_dengan_bagian_modul_dua_kolom(): void
    {
        $halaman = Livewire::test(ManagePeran::class)->mountAction('create');

        $this->assertSame(Width::FourExtraLarge, $this->lebarTerbuka($halaman->instance()));
        $this->assertInstanceOf(Grid::class, PeranResource::formulir()[1] ?? null);
    }
}
