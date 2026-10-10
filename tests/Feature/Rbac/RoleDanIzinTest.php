<?php

namespace Tests\Feature\Rbac;

use App\Models\Pengguna;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Rbac\KatalogIzin;
use App\Support\Rbac\RoleBawaan;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RoleDanIzinTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_seed_membuat_enam_role_sistem_dan_seluruh_katalog_izin(): void
    {
        $this->assertSame(6, Role::query()->where('sistem', true)->count());
        $this->assertSame(count(KatalogIzin::kode()), Permission::query()->count());
    }

    public function test_seed_idempoten(): void
    {
        $this->seed(RbacSeeder::class);

        $this->assertSame(6, Role::query()->count());
        $this->assertSame(count(KatalogIzin::kode()), Permission::query()->count());
    }

    public function test_semua_izin_role_bawaan_ada_di_katalog(): void
    {
        foreach (RoleBawaan::semua() as $kodeRole => $def) {
            foreach (array_keys($def['izin']) as $kode) {
                $this->assertContains($kode, KatalogIzin::kode(), "{$kodeRole} memakai izin di luar katalog: {$kode}");
            }
        }
    }

    public function test_admin_utama_dapat_mengelola_role_dan_pengaturan(): void
    {
        $admin = Pengguna::factory()->denganRole(RoleBawaan::ADMIN_UTAMA)->create();

        $this->assertTrue($admin->punyaIzin('identitas.role.kelola'));
        $this->assertTrue($admin->punyaIzin('pengaturan.sistem.ubah'));
        $this->assertTrue(Gate::forUser($admin)->allows('pengaturan.sistem.ubah'));
        $this->assertFalse($admin->punyaIzin('ppdb.pendaftaran.ajukan'), 'izin khusus wali tidak untuk admin');
    }

    public function test_admin_sekolah_tidak_dapat_mengatur_sistem_atau_role(): void
    {
        $admin = Pengguna::factory()->denganRole(RoleBawaan::ADMIN_SEKOLAH)->create();

        $this->assertFalse($admin->punyaIzin('pengaturan.sistem.ubah'));
        $this->assertFalse($admin->punyaIzin('identitas.role.kelola'));
        $this->assertTrue($admin->punyaIzin('ppdb.pendaftaran.putuskan'));
        $this->assertFalse($admin->punyaIzin('keuangan.pembayaran.posting'));
        $this->assertFalse(Gate::forUser($admin)->allows('keuangan.pembayaran.posting'));
    }

    public function test_bendahara_memposting_pembayaran_tetapi_tidak_memutuskan_penerimaan(): void
    {
        $bendahara = Pengguna::factory()->denganRole(RoleBawaan::BENDAHARA)->create();

        $this->assertTrue($bendahara->punyaIzin('keuangan.pembayaran.posting'));
        $this->assertTrue($bendahara->punyaIzin('tabungan.setoran.posting'));
        $this->assertFalse($bendahara->punyaIzin('ppdb.pendaftaran.putuskan'));
    }

    public function test_kepala_ra_menyetujui_rapor_tetapi_tidak_mengubah_keuangan(): void
    {
        $kepala = Pengguna::factory()->denganRole(RoleBawaan::KEPALA_RA)->create();

        $this->assertTrue($kepala->punyaIzin('rapor.rapor.setujui'));
        $this->assertTrue($kepala->punyaIzin('siswa.penempatan.kelola'));
        $this->assertFalse($kepala->punyaIzin('keuangan.tagihan.kelola'));
    }

    public function test_lingkup_izin_guru_dan_wali(): void
    {
        $guru = Pengguna::factory()->denganRole(RoleBawaan::GURU)->create();
        $wali = Pengguna::factory()->denganRole(RoleBawaan::WALI_MURID)->create();

        $this->assertSame('kelas', $guru->lingkupIzin('siswa.siswa.lihat'));
        $this->assertSame('sendiri', $guru->lingkupIzin('pegawai.absensi.catat_sendiri'));
        $this->assertSame('anak', $wali->lingkupIzin('siswa.siswa.lihat'));
        $this->assertSame('pendaftaran_sendiri', $wali->lingkupIzin('ppdb.pendaftaran.ajukan'));
        $this->assertFalse($wali->punyaIzin('keuangan.pembayaran.verifikasi'));
        $this->assertFalse($wali->punyaIzin('siswa.siswa.ubah'));
    }

    public function test_akun_ditangguhkan_atau_dinonaktifkan_tidak_punya_izin(): void
    {
        foreach ([Pengguna::STATUS_DITANGGUHKAN, Pengguna::STATUS_DINONAKTIFKAN] as $status) {
            $admin = Pengguna::factory()->status($status)->denganRole(RoleBawaan::ADMIN_UTAMA)->create();

            $this->assertSame([], $admin->petaIzin());
            $this->assertFalse(Gate::forUser($admin)->allows('pengaturan.sistem.lihat'));
        }
    }

    public function test_lingkup_terluas_dipakai_bila_beberapa_role(): void
    {
        $pengguna = Pengguna::factory()->denganRole(RoleBawaan::GURU, RoleBawaan::ADMIN_SEKOLAH)->create();

        $this->assertSame('semua', $pengguna->lingkupIzin('siswa.siswa.lihat'));
    }
}
