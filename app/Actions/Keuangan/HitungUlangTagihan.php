<?php

namespace App\Actions\Keuangan;

use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusPengembalian;
use App\Models\Keuangan\Tagihan;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung ulang `terbayar` dan status tagihan dari database (db tagihan): jumlah bagian pembayaran Sah dikurangi
 * jumlah pengembalian Sah. Dipanggil di dalam transaksi setiap action pembayaran, pembatalan, dan pengembalian,
 * setelah baris tagihannya dikunci. Nilainya dihitung ulang, bukan ditambah atau dikurangi, agar selalu cocok.
 */
class HitungUlangTagihan
{
    /**
     * Menghitung ulang semua tagihan dengan id yang diberikan.
     *
     * @param  iterable<int>  $idTagihan
     */
    public function handle(iterable $idTagihan): void
    {
        $id = collect($idTagihan)->unique()->values()->all();

        if ($id === []) {
            return;
        }

        $dibayar = DB::table('pembayaran_tagihan')
            ->join('pembayaran', 'pembayaran.id', '=', 'pembayaran_tagihan.pembayaran_id')
            ->where('pembayaran.status', StatusPembayaran::Sah->value)
            ->whereIn('pembayaran_tagihan.tagihan_id', $id)
            ->groupBy('pembayaran_tagihan.tagihan_id')
            ->selectRaw('pembayaran_tagihan.tagihan_id AS tagihan_id, SUM(pembayaran_tagihan.jumlah) AS total')
            ->pluck('total', 'tagihan_id');

        $dikembalikan = DB::table('pengembalian')
            ->where('status', StatusPengembalian::Sah->value)
            ->whereIn('tagihan_id', $id)
            ->groupBy('tagihan_id')
            ->selectRaw('tagihan_id, SUM(jumlah) AS total')
            ->pluck('total', 'tagihan_id');

        foreach (Tagihan::query()->whereKey($id)->lockForUpdate()->get() as $tagihan) {
            $tagihan->terbayar = (int) ($dibayar[$tagihan->id] ?? 0) - (int) ($dikembalikan[$tagihan->id] ?? 0);
            $tagihan->perbaruiStatus();
            $tagihan->save();
        }
    }
}
