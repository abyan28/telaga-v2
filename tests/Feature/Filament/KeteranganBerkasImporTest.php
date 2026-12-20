<?php

namespace Tests\Feature\Filament;

use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Kesiswaan\ImporMurid;
use App\Filament\Pages\Keuangan\ImporSaldoTabungan;
use App\Filament\Pages\Keuangan\ImporTunggakan;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\TestCase;

/**
 * Keterangan berkas impor (Task 14.6, catatan 132): "Format .xlsx, maksimal 5 MB, 500 baris." menjadi teks kecil di bawah
 * tombol unggah di tiga halaman impor, bukan tambahan di samping judul isian.
 */
class KeteranganBerkasImporTest extends TestCase
{
    use DataAkademikUji;
    use RefreshDatabase;

    public function test_keterangan_berkas_ada_di_bawah_tombol_unggah_di_tiga_halaman_impor(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create());

        foreach ([ImporMurid::class, ImporTunggakan::class, ImporSaldoTabungan::class] as $halaman) {
            Livewire::test($halaman)
                ->assertSee('Format .xlsx, maksimal 5 MB, 500 baris.')
                ->assertSee('Berkas Excel')
                ->assertDontSee('Berkas Excel (.xlsx');
        }
    }
}
