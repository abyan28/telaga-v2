<?php

namespace App\Actions\Keuangan;

use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Notifications\Keuangan\TagihanBaru;
use App\Support\Rupiah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Mengirim kabar tagihan baru ke wali (alur 6, Email ke wali). Dipanggil di dalam transaksi pembuat tagihan:
 * notifikasi di sistem ikut transaksi, dan email baru diantrekan setelah transaksi selesai.
 */
class KabariTagihanBaru
{
    /**
     * Mengelompokkan tagihan per akun wali dan per nama tagihan, lalu mengirim satu notifikasi per kelompok.
     * Hanya akun wali Aktif atau Belum aktif yang dikabari.
     *
     * @param  iterable<Tagihan>  $tagihan
     */
    public function handle(iterable $tagihan): void
    {
        $kelompok = [];
        $akun = [];

        foreach ($tagihan as $satu) {
            $satu->loadMissing('murid.wali');

            foreach ($satu->murid->wali as $wali) {
                if (! in_array($wali->status, [Akun::STATUS_AKTIF, Akun::STATUS_BELUM_AKTIF], true)) {
                    continue;
                }

                $akun[$wali->id] = $wali;
                $kelompok[$wali->id][$satu->nama][] = $satu;
            }
        }

        foreach ($kelompok as $idWali => $perNama) {
            foreach ($perNama as $nama => $daftar) {
                $daftar = collect($daftar);

                Notification::send($akun[$idWali], new TagihanBaru(
                    (string) $nama,
                    $daftar->map(fn (Tagihan $t): array => ['nama' => $t->murid->nama_lengkap, 'nominal' => Rupiah::format($t->nominal)])->values()->all(),
                    $this->jatuhTempo($daftar),
                ));
            }
        }
    }

    /**
     * Jatuh tempo kelompok: yang paling awal (biasanya semua tagihan satu kelompok sama).
     *
     * @param  Collection<int, Tagihan>  $daftar
     */
    private function jatuhTempo(Collection $daftar): string
    {
        /** @var Tagihan $awal */
        $awal = $daftar->sortBy(fn (Tagihan $t): string => $t->jatuh_tempo->toDateString())->first();

        return $awal->jatuh_tempo->format('d/m/Y');
    }
}
