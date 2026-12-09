<?php

namespace Tests\Feature\Sistem;

use App\Support\AlamatSitus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tanpa `LANDING_URL` (lokal dan situs uji) aplikasi berjalan satu alamat: tanpa pengalihan, tautan tetap relatif
 * terhadap host yang sedang dibuka (Task 11.10).
 */
class SatuAlamatTest extends TestCase
{
    use RefreshDatabase;

    public function test_tanpa_landing_url_semua_halaman_hidup_di_satu_host(): void
    {
        $this->assertFalse(AlamatSitus::terpisah());
        $this->assertNull(AlamatSitus::hostLanding());
        $this->assertSame(url('/berita'), AlamatSitus::urlLanding('/berita'));
        $this->assertSame(url('/login'), AlamatSitus::urlSistem('login'));

        $this->get('/')->assertOk();
        $this->get('/berita')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/staf')->assertRedirect(route('login'));
    }

    public function test_tombol_masuk_dan_logo_memakai_tautan_satu_host(): void
    {
        $this->get('/')->assertOk()->assertSee('href="'.route('login').'"', false);
        $this->get('/login')->assertOk()->assertSee('href="'.url('/').'"', false);
    }
}
