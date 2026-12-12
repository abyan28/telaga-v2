<?php

namespace Tests\Feature\Filament;

use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Sistem\Profil;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Penanda yang dibaca bilah tombol di ponsel (ui 2, Task 12.22). Susunannya sendiri diperiksa di peramban.
 */
class TombolPonselTest extends TestCase
{
    use RefreshDatabase;

    public function test_rincian_murid_menandai_tombol_utama_dan_profil_memakai_kelola_akun(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());
        $murid = Murid::factory()->create();

        $this->get(LihatMurid::getUrl(['record' => $murid]))->assertOk()->assertSee('data-telaga-utama', false)->assertDontSee('data-telaga-kelola', false);
        $this->get(Profil::getUrl())->assertOk()->assertSee('data-telaga-kelola="Kelola Akun"', false);
    }
}
