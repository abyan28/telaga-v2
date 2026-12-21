<?php

namespace Tests\Feature\Filament;

use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Absensi\HariLibur\HariLiburResource;
use App\Filament\Resources\Absensi\HariLibur\Pages\ManageHariLibur;
use App\Models\Sistem\Akun;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * Kalender Telaga (Task 14.3): satu pemilih tanggal untuk panel staf, portal wali, dan formulir PPDB.
 */
class KalenderTelagaTest extends TestCase
{
    use RefreshDatabase;

    public function test_seluruh_aplikasi_memakai_datepicker_telaga_bukan_bawaan_filament(): void
    {
        $pelanggar = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('app'), RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($iterator as $berkas) {
            if ($berkas->getExtension() === 'php' && str_contains((string) file_get_contents($berkas->getPathname()), 'use Filament\Forms\Components\DatePicker;')) {
                $pelanggar[] = $berkas->getFilename();
            }
        }

        $this->assertSame([], $pelanggar, 'Pakai App\Filament\Forms\DatePicker agar tampilannya sama dengan portal wali.');
    }

    public function test_tidak_ada_isian_date_bawaan_peramban_di_tampilan(): void
    {
        $pelanggar = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'), RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($iterator as $berkas) {
            if (str_ends_with($berkas->getFilename(), '.blade.php') && preg_match('/type="(date|month|datetime-local)"/', (string) file_get_contents($berkas->getPathname())) === 1) {
                $pelanggar[] = $berkas->getFilename();
            }
        }

        $this->assertSame([], $pelanggar, 'Isian tanggal memakai <x-isian jenis="date"> (Kalender Telaga), bukan type="date".');
    }

    public function test_isian_tanggal_portal_memakai_kalender_telaga_dengan_batas(): void
    {
        $html = Blade::render('<x-isian nama="tanggal_bayar" label="Tanggal Transfer" jenis="date" wajib wire:model="tanggal_bayar" min="2026-12-01" max="2026-12-31" />');

        $this->assertStringContainsString('telaga-kal-teks', $html);
        $this->assertStringNotContainsString('type="date"', $html);
        $this->assertStringContainsString('Tanggal Transfer', $html);
        $this->assertStringContainsString('entangle(&#039;tanggal_bayar&#039;)', $html);
        $this->assertStringContainsString('min: &#039;2026-12-01&#039;', $html);
        $this->assertStringContainsString('max: &#039;2026-12-31&#039;', $html);
        $this->assertStringContainsString('required', $html);
    }

    public function test_tanggal_selesai_portal_dibatasi_dari_tanggal_mulai(): void
    {
        $html = Blade::render('<x-isian nama="tanggal_selesai" label="Tanggal Selesai" jenis="date" wire:model="tanggal_selesai" sesudah="tanggal_mulai" />');

        $this->assertStringContainsString('tidakSebelum: &#039;tanggal_mulai&#039;', $html);
    }

    public function test_isian_tanggal_portal_menampilkan_galat_server(): void
    {
        $html = Blade::render('<x-isian nama="tanggal_lahir" label="Tanggal Lahir" jenis="date" galat="Tanggal lahir belum diisi." />');

        $this->assertStringContainsString('Tanggal lahir belum diisi.', $html);
        $this->assertStringContainsString('telaga-kal-tidak-sah', $html);
    }

    public function test_halaman_panel_memuat_kalender_telaga_dengan_batas_dari_ke_sampai(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create());

        // Isi jendela Filament tidak terbaca dari html() Livewire, jadi formulir Hari Libur dirender langsung.
        $halaman = Livewire::test(ManageHariLibur::class)->instance();
        $this->assertInstanceOf(ManageHariLibur::class, $halaman);
        $html = Schema::make($halaman)->statePath('mountedActions.0.data')->components(HariLiburResource::formulir())->toHtml();

        $this->assertStringContainsString('telaga-kal-teks', $html);
        $this->assertStringContainsString('tidakSebelum: &#039;mountedActions.0.data.tanggal_mulai&#039;', $html);
        $this->assertStringNotContainsString('fi-fo-date-time-picker-trigger', $html);
    }
}
