<?php

namespace App\Actions\Pengumuman;

use App\Enums\Pengumuman\StatusPengumuman;
use App\Models\Pengumuman\Pengumuman;
use App\Models\Sistem\Akun;
use App\Notifications\Pengumuman\PengumumanBaru;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Wali membuka pengumuman (alur 8, Penerbitan): waktu baca pertama dicatat untuk penerima pengumuman yang Terbit, dan
 * notifikasi pengumuman itu di lonceng ikut ditandai terbaca (alur 12). Pembuka yang bukan penerima ditolak.
 */
class BacaPengumuman
{
    /**
     * Menandai dibaca dan mengembalikan pengumumannya. Waktu baca yang sudah ada tidak berubah.
     */
    public function handle(Akun $wali, Pengumuman $pengumuman): Pengumuman
    {
        $penerima = DB::table('penerima_pengumuman')->where('pengumuman_id', $pengumuman->id)->where('akun_id', $wali->id);

        if ($pengumuman->status !== StatusPengumuman::Terbit || ! (clone $penerima)->exists()) {
            throw new AuthorizationException('Pengumuman ini bukan untuk Anda.');
        }

        (clone $penerima)->whereNull('dibaca_pada')->update(['dibaca_pada' => now()]);
        $wali->unreadNotifications()->where('type', PengumumanBaru::class)->where('data->pengumuman_id', $pengumuman->id)->update(['read_at' => now()]);

        return $pengumuman;
    }
}
