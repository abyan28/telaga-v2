<?php

namespace Database\Seeders;

use App\Actions\Keuangan\BeriKeringanan;
use App\Actions\Keuangan\BuatPenagihan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Penagihan;
use App\Models\Sistem\Akun;
use Illuminate\Database\Seeder;

/**
 * Data contoh: satu penagihan biaya kegiatan untuk semua murid Aktif, dan satu tagihan di antaranya diberi keringanan.
 * Hanya untuk pengembangan, dijalankan lewat action agar log dan kabar ke wali ikut terbentuk.
 */
class TagihanContohSeeder extends Seeder
{
    /**
     * Membuat penagihan contoh jika belum ada penagihan dan sudah ada murid Aktif.
     */
    public function run(): void
    {
        $murid = Murid::query()->where('status', StatusMurid::Aktif)->orderBy('nama_lengkap')->pluck('id')->all();
        $bendahara = Akun::query()->where('username', 'bendahara')->first();

        if (Penagihan::query()->exists() || $murid === [] || $bendahara === null) {
            return;
        }

        $penagihan = app(BuatPenagihan::class)->handle($bendahara, [
            'jenis_tagihan_id' => JenisTagihan::berkode(KodeJenisTagihan::BiayaKegiatan)->id,
            'nama' => 'Outbound Contoh',
            'nominal' => 75000,
            'jatuh_tempo' => now()->addDays(30)->toDateString(),
            'sasaran' => BuatPenagihan::SASARAN_MURID,
            'murid_id' => $murid,
        ]);

        $tagihan = $penagihan->tagihan()->orderBy('id')->firstOrFail();
        app(BeriKeringanan::class)->handle($bendahara, $tagihan, 50000, 'Contoh keringanan yang diputuskan Kepala RA.');
    }
}
