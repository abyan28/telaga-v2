<?php

namespace Tests\Feature\Layanan;

use App\Models\Notifikasi;
use App\Models\Pengguna;
use App\Services\Notifikasi\NotifikasiService;
use App\Support\Rbac\RoleBawaan;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        $this->withoutVite();
    }

    private function wali(): Pengguna
    {
        return Pengguna::factory()->denganRole(RoleBawaan::WALI_MURID)->create();
    }

    public function test_notifikasi_per_pengguna_dan_status_dibaca(): void
    {
        $a = $this->wali();
        $b = $this->wali();
        $layanan = app(NotifikasiService::class);
        $layanan->kirim($a, 'pengumuman', 'Libur Maulid', 'Sekolah libur.');
        $layanan->kirim($a, 'pembayaran', 'Pembayaran diterima');
        $layanan->kirim($b, 'pengumuman', 'Milik B');

        $this->assertSame(2, $layanan->jumlahBelumDibaca($a));
        $this->assertSame(1, $layanan->jumlahBelumDibaca($b));

        $this->actingAs($a)->get(route('komunikasi.notifikasi.lihat'))
            ->assertInertia(fn ($page) => $page
                ->component('notifikasi/index')
                ->has('data', 2)
                ->where('belum_dibaca', 2)
                ->where('meta.total', 2)
                ->missing('data.0.id_pengguna'));
    }

    public function test_tandai_dibaca_dan_semua_dibaca(): void
    {
        $a = $this->wali();
        $n1 = app(NotifikasiService::class)->kirim($a, 'x', 'Satu');
        app(NotifikasiService::class)->kirim($a, 'x', 'Dua');

        $this->actingAs($a)->post(route('komunikasi.notifikasi.baca', $n1))->assertRedirect();
        $this->assertNotNull($n1->fresh()->dibaca_pada);
        $this->assertSame(1, app(NotifikasiService::class)->jumlahBelumDibaca($a));

        $this->actingAs($a)->post(route('komunikasi.notifikasi.baca_semua'));
        $this->assertSame(0, app(NotifikasiService::class)->jumlahBelumDibaca($a));
    }

    public function test_tidak_bisa_membaca_atau_menandai_notifikasi_orang_lain(): void
    {
        $a = $this->wali();
        $b = $this->wali();
        $milikB = app(NotifikasiService::class)->kirim($b, 'x', 'Rahasia B');

        $this->actingAs($a)->post(route('komunikasi.notifikasi.baca', $milikB))->assertNotFound();
        $this->assertNull($milikB->fresh()->dibaca_pada);

        $respons = $this->actingAs($a)->get(route('komunikasi.notifikasi.lihat'));
        $this->assertStringNotContainsString('Rahasia B', $respons->getContent());
    }

    public function test_filter_hanya_belum_dibaca(): void
    {
        $a = $this->wali();
        $layanan = app(NotifikasiService::class);
        $sudah = $layanan->kirim($a, 'x', 'Sudah');
        $layanan->kirim($a, 'x', 'Belum');
        $layanan->tandaiDibaca($sudah);

        $this->actingAs($a)->get(route('komunikasi.notifikasi.lihat', ['hanya_belum_dibaca' => 1]))
            ->assertInertia(fn ($page) => $page->has('data', 1)->where('data.0.judul', 'Belum'));
    }

    public function test_tamu_ditolak_dan_jumlah_muncul_di_props_bersama(): void
    {
        $this->get(route('komunikasi.notifikasi.lihat'))->assertRedirect(route('login'));

        $a = $this->wali();
        app(NotifikasiService::class)->kirim($a, 'x', 'Satu');
        $this->actingAs($a)->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('notifikasi.belum_dibaca', 1));
    }

    public function test_payload_dan_teks_dipangkas_aman(): void
    {
        $a = $this->wali();
        $n = app(NotifikasiService::class)->kirim($a, 'x', str_repeat('J', 300), str_repeat('I', 900), null, ['id' => 5]);

        $this->assertSame(150, mb_strlen($n->judul));
        $this->assertSame(500, mb_strlen((string) $n->isi));
        $this->assertSame('{"id":5}', $n->payload);
        $this->assertInstanceOf(Notifikasi::class, $n);
    }
}
