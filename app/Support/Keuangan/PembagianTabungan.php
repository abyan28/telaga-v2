<?php

namespace App\Support\Keuangan;

use App\Enums\Keuangan\StatusPembayaran;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\Tagihan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Hitungan pembagian tabungan akhir tahun (alur 7, Pembagian akhir tahun): potongan untuk tagihan anak dan uang yang
 * diterima orang tua. Tidak disimpan; dihitung setiap halaman dibuka.
 */
class PembagianTabungan
{
    /**
     * Usulan tagihan yang dipotong: tunggakan anak tanpa bukti Menunggu verifikasi.
     *
     * @return list<int>
     */
    public static function usulanTagihan(Murid $murid): array
    {
        return self::dapatDipotong($murid)->tunggakan()->pluck('id')->all();
    }

    /**
     * Tagihan anak yang dapat dipilih sebagai potongan: belum lunas, termasuk yang belum jatuh tempo, tanpa bukti
     * transfer yang Menunggu verifikasi.
     *
     * @return Builder<Tagihan>
     */
    public static function dapatDipotong(Murid $murid): Builder
    {
        return Tagihan::query()
            ->where('murid_id', $murid->id)
            ->belumLunas()
            ->whereDoesntHave('pembagian.pembayaran', fn (Builder $q) => $q->where('status', StatusPembayaran::MenungguVerifikasi));
    }

    /**
     * Potongan per tagihan dari tagihan terpilih dan saldo, mengikuti aturan bayar dari tabungan: dari tagihan paling
     * lama, tagihan yang tidak boleh dicicil hanya jika saldo cukup melunasinya. Hasilnya id tagihan ke jumlah.
     *
     * @param  list<int>  $idTagihan
     * @return array<int, int>
     */
    public static function potongan(Murid $murid, array $idTagihan, int $saldo): array
    {
        if ($idTagihan === [] || $saldo <= 0) {
            return [];
        }

        /** @var Collection<int, Tagihan> $tagihan */
        $tagihan = self::dapatDipotong($murid)->whereKey($idTagihan)->get();

        return PembagianPembayaran::usulan($tagihan, min($saldo, (int) $tagihan->sum(fn (Tagihan $t): int => $t->sisa())));
    }
}
