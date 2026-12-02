<?php

namespace Database\Seeders;

use App\Actions\Kesiswaan\SimpanKelas;
use App\Actions\Kesiswaan\SimpanPenugasanGuru;
use App\Actions\Kesiswaan\SimpanTahunAjaran;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Sistem\Akun;
use Illuminate\Database\Seeder;

/**
 * Data contoh: satu tahun ajaran Aktif dengan dua kelas, dan akun Guru contoh sebagai wali kelas Kelompok A.
 * Hanya untuk pengembangan. Tanggalnya mengikuti kebiasaan RA Al Kautsar (alur 4).
 */
class TahunAjaranContohSeeder extends Seeder
{
    /**
     * Membuat tahun ajaran contoh jika belum ada tahun ajaran sama sekali.
     */
    public function run(): void
    {
        if (TahunAjaran::query()->exists()) {
            return;
        }

        $admin = Akun::query()->where('username', 'admin')->firstOrFail();
        $tahun = now()->month >= 7 ? now()->year : now()->year - 1;

        $tahunAjaran = app(SimpanTahunAjaran::class)->handle($admin, [
            'nama' => $tahun.'/'.($tahun + 1),
            'tanggal_mulai' => "{$tahun}-07-08",
            'tanggal_selesai' => ($tahun + 1).'-06-20',
            'ganjil_mulai' => "{$tahun}-07-08",
            'ganjil_selesai' => "{$tahun}-12-19",
            'genap_mulai' => ($tahun + 1).'-01-12',
            'genap_selesai' => ($tahun + 1).'-06-20',
        ]);
        $tahunAjaran->update(['status' => StatusTahunAjaran::Aktif]);

        $kelasA = app(SimpanKelas::class)->handle($admin, [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tingkat_id' => Tingkat::query()->where('kode', 'A')->value('id'),
            'nama' => 'A1',
        ]);
        app(SimpanKelas::class)->handle($admin, [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tingkat_id' => Tingkat::query()->where('kode', 'B')->value('id'),
            'nama' => 'B1',
        ]);

        app(SimpanPenugasanGuru::class)->handle($admin, [
            'kelas_id' => $kelasA->id,
            'akun_id' => Akun::query()->where('username', 'guru')->value('id'),
            'jenis' => JenisPenugasan::WaliKelas->value,
            'tanggal_mulai' => "{$tahun}-07-08",
        ]);
    }
}
