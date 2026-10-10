<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Support\Rbac\RoleBawaan;
use Database\Seeders\PengaturanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KontrakPropsBersamaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_menerima_props_bersama_tanpa_pengguna(): void
    {
        $this->seed(PengaturanSeeder::class);

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->where('auth.pengguna', null)
            ->where('auth.izin', [])
            ->has('flash.sukses')
            ->has('flash.galat')
            ->has('flash.info')
            ->where('tahun_ajaran_aktif', null)
            ->where('profil_sekolah.nama', 'RA Al Kautsar'),
        );
    }

    public function test_pengguna_menerima_role_dan_izin_tetapi_tanpa_rahasia(): void
    {
        $guru = Pengguna::factory()->denganRole(RoleBawaan::GURU)->create();

        $respons = $this->actingAs($guru)->get(route('dashboard'));

        $respons->assertInertia(fn (Assert $page) => $page
            ->where('auth.pengguna.id_pengguna', $guru->id_pengguna)
            ->where('auth.pengguna.role', ['guru'])
            ->where('auth.pengguna.email', $guru->email)
            ->where('auth.pengguna.nama', $guru->orang->nama_lengkap)
            ->where('auth.izin', fn ($izin) => collect($izin)->contains('siswa.absensi.catat')
                && ! collect($izin)->contains('keuangan.pembayaran.posting')),
        );

        $json = json_encode($respons->viewData('page') ?? $respons->getContent());
        $this->assertStringNotContainsString('kata_sandi', $json);
        $this->assertStringNotContainsString('remember_token', $json);
    }
}
