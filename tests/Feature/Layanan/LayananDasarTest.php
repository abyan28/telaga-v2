<?php

namespace Tests\Feature\Layanan;

use App\Models\AuditLog;
use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use App\Models\Penomoran;
use App\Models\RiwayatPengaturanSistem;
use App\Services\Audit\AuditLogger;
use App\Services\Pengaturan\PengaturanService;
use App\Services\Penomoran\NomorGenerator;
use Database\Seeders\PengaturanSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class LayananDasarTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_pengaturan_membuat_kunci_awal_dan_tidak_menimpa_perubahan(): void
    {
        $this->seed(PengaturanSeeder::class);
        $this->assertSame(250000.0, app(PengaturanService::class)->ambil('spp_nominal_bawaan'));
        $this->assertSame(30.0, app(PengaturanService::class)->ambil('persen_ditahan'));
        $this->assertSame(10, app(PengaturanService::class)->ambil('absensi_radius_meter'));
        $this->assertSame('07:00', app(PengaturanService::class)->ambil('absensi_jam_masuk'));

        app(PengaturanService::class)->ubah('persen_ditahan', 25);
        $this->seed(PengaturanSeeder::class);

        $this->assertSame(25.0, app(PengaturanService::class)->ambil('persen_ditahan'));
        $this->assertDatabaseCount('profil_sekolah', 1);
    }

    public function test_perubahan_pengaturan_tercatat_di_riwayat_dan_audit(): void
    {
        $this->seed(PengaturanSeeder::class);
        $admin = Pengguna::factory()->create();

        app(PengaturanService::class)->ubah('spp_nominal_bawaan', 300000, $admin);

        $riwayat = RiwayatPengaturanSistem::query()->where('kunci', 'spp_nominal_bawaan')->sole();
        $this->assertSame('250000', $riwayat->nilai_lama);
        $this->assertSame('300000', $riwayat->nilai_baru);
        $this->assertSame($admin->id_pengguna, $riwayat->id_pengguna);
        $this->assertSame($admin->id_pengguna, PengaturanSistem::query()->find('spp_nominal_bawaan')->id_pengguna_pengubah);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'pengaturan.ubah', 'objek_id' => 'spp_nominal_bawaan']);
    }

    public function test_nilai_sama_tidak_membuat_riwayat_dan_kunci_tak_dikenal_ditolak(): void
    {
        $this->seed(PengaturanSeeder::class);
        app(PengaturanService::class)->ubah('otp_ttl_menit', 10);
        $this->assertDatabaseCount('riwayat_pengaturan_sistem', 0);

        $this->expectException(InvalidArgumentException::class);
        app(PengaturanService::class)->ubah('kunci_ngawur', 1);
    }

    public function test_boolean_dan_tipe_dikonversi(): void
    {
        $this->seed(PengaturanSeeder::class);
        $s = app(PengaturanService::class);

        $this->assertFalse($s->ambil('ppdb_dibuka'));
        $s->ubah('ppdb_dibuka', true);
        $this->assertTrue($s->ambil('ppdb_dibuka'));
        $this->assertNull($s->ambil('kuota_pendaftaran'));
        $this->assertSame(99, $s->ambil('kuota_pendaftaran', 99));
    }

    public function test_penomoran_berurutan_per_kode_dan_per_tahun(): void
    {
        $n = app(NomorGenerator::class);

        $this->assertSame(1, $n->berikut('pendaftaran', 2026));
        $this->assertSame(2, $n->berikut('pendaftaran', 2026));
        $this->assertSame(1, $n->berikut('pendaftaran', 2027));
        $this->assertSame(1, $n->berikut('siswa'));
        $this->assertSame(3, $n->berikut('pendaftaran', 2026));
        $this->assertSame(3, Penomoran::query()->count());
    }

    public function test_penomoran_unik_per_kode_dan_tahun(): void
    {
        Penomoran::query()->create(['kode' => 'x', 'tahun' => 2026, 'nilai_terakhir' => 0]);

        $this->expectException(QueryException::class);
        Penomoran::query()->create(['kode' => 'x', 'tahun' => 2026, 'nilai_terakhir' => 0]);
    }

    public function test_audit_log_menyaring_rahasia(): void
    {
        $log = app(AuditLogger::class)->catat('uji.aksi', 'objek', 7, AuditLogger::BERHASIL, [
            'password' => 'rahasia123',
            'kata_sandi' => 'x',
            'otp' => '123456',
            'kode' => '999999',
            'token_reset' => 'abc',
            'bersarang' => ['secret_key' => 'zzz', 'nama' => 'aman'],
            'alasan' => 'koreksi data',
        ]);

        $teks = $log->fresh()->ringkasan_perubahan;
        $this->assertStringNotContainsString('rahasia123', $teks);
        $this->assertStringNotContainsString('123456', $teks);
        $this->assertStringNotContainsString('999999', $teks);
        $this->assertStringNotContainsString('abc', $teks);
        $this->assertStringNotContainsString('zzz', $teks);
        $this->assertStringContainsString('koreksi data', $teks);
        $this->assertStringContainsString('aman', $teks);
    }

    public function test_audit_log_append_only(): void
    {
        $log = app(AuditLogger::class)->catat('uji', 'objek');

        try {
            $log->update(['aksi' => 'diubah']);
            $this->fail('update seharusnya ditolak');
        } catch (LogicException) {
            $this->assertSame('uji', $log->fresh()->aksi);
        }

        try {
            $log->delete();
            $this->fail('delete seharusnya ditolak');
        } catch (LogicException) {
            $this->assertSame(1, AuditLog::query()->count());
        }
    }

    public function test_tidak_ada_rute_ubah_atau_hapus_audit_log(): void
    {
        foreach (Route::getRoutes() as $rute) {
            if (str_contains($rute->uri(), 'audit')) {
                $this->assertSame(['GET', 'HEAD'], $rute->methods(), "Rute audit {$rute->uri()} harus baca-saja");
            }
        }
        $this->assertTrue(true);
    }

    public function test_audit_mencatat_pelaku_dan_hasil_ditolak(): void
    {
        $admin = Pengguna::factory()->create();
        app(AuditLogger::class)->catat('role.beri', 'pengguna', 5, AuditLogger::DITOLAK, ['alasan' => 'tidak berwenang'], $admin);

        $this->assertDatabaseHas('audit_log', ['id_pengguna' => $admin->id_pengguna, 'hasil' => 'ditolak', 'aksi' => 'role.beri']);
    }
}
