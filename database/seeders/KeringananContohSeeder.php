<?php

namespace Database\Seeders;

use App\Actions\Keuangan\AjukanKeringananMurid;
use App\Enums\Kesiswaan\StatusMurid;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\KeringananMurid;
use App\Models\Sistem\Akun;
use Illuminate\Database\Seeder;

/**
 * Data contoh keringanan per murid (spec 11.14): satu keringanan SPP yang sudah berlaku (ditetapkan Kepala RA) dan satu
 * pengajuan Biaya Masuk dari Bendahara yang menunggu persetujuan. Hanya untuk pengembangan, lewat action.
 */
class KeringananContohSeeder extends Seeder
{
    /**
     * Membuat contoh jika belum ada keringanan dan akun contoh tersedia.
     */
    public function run(): void
    {
        $kepala = Akun::query()->where('username', 'kepala')->first();
        $bendahara = Akun::query()->where('username', 'bendahara')->first();
        $aktif = Murid::query()->where('status', StatusMurid::Aktif)->orderBy('nama_lengkap')->first();
        $calon = Murid::query()->where('status', StatusMurid::Calon)->orderBy('id')->first();

        if (KeringananMurid::query()->exists() || $kepala === null || $bendahara === null) {
            return;
        }

        if ($aktif !== null) {
            app(AjukanKeringananMurid::class)->handle($kepala, $aktif, [
                'sasaran' => 'spp',
                'persen' => 50,
                'kategori' => 'yatim',
                'keterangan' => 'Contoh keringanan SPP untuk anak yatim.',
                'berlaku_mulai' => today()->addMonthNoOverflow()->format('Y-m'),
            ]);
        }

        if ($calon !== null) {
            app(AjukanKeringananMurid::class)->handle($bendahara, $calon, [
                'sasaran' => 'biaya_masuk',
                'persen' => 25,
                'kategori' => 'kurang_mampu',
                'keterangan' => 'Contoh pengajuan keringanan Biaya Masuk yang menunggu persetujuan.',
            ]);
        }
    }
}
