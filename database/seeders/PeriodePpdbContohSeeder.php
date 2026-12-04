<?php

namespace Database\Seeders;

use App\Actions\Ppdb\SimpanPeriodePpdb;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use Illuminate\Database\Seeder;

/**
 * Data contoh: satu periode PPDB berstatus Draf untuk tahun ajaran berikutnya, dengan kuota 60 dan tiga dokumen
 * wajib bawaan. Hanya untuk pengembangan.
 */
class PeriodePpdbContohSeeder extends Seeder
{
    /**
     * Membuat periode contoh jika belum ada periode sama sekali dan tahun ajaran berikutnya sudah ada.
     */
    public function run(): void
    {
        $tahun = TahunAjaran::berikutnya();

        if (PeriodePpdb::query()->exists() || $tahun === null) {
            return;
        }

        app(SimpanPeriodePpdb::class)->handle(Akun::query()->where('username', 'admin')->firstOrFail(), [
            'tahun_ajaran_id' => $tahun->id,
            'tanggal_buka' => $tahun->tanggal_mulai->year - 1 .'-10-01',
            'tanggal_tutup' => $tahun->tanggal_mulai->year.'-06-30',
            'kuota' => 60,
            'dokumen_wajib' => JenisDokumen::query()->where('aktif', true)->pluck('id')->all(),
        ]);
    }
}
