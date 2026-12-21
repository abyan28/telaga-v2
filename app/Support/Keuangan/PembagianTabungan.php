<?php

namespace App\Support\Keuangan;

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
        $hariIni = today()->toDateString();

        return self::tagihanAnak($murid)
            ->filter(fn (Tagihan $t): bool => $t->jatuh_tempo->toDateString() < $hariIni)
            ->modelKeys();
    }

    /**
     * Tagihan anak yang dapat dipilih sebagai potongan (aturannya di Murid::tagihanDipotong).
     *
     * @return Builder<Tagihan>
     */
    public static function dapatDipotong(Murid $murid): Builder
    {
        return $murid->tagihanDipotong()->getQuery()->with(['jenis', 'murid']);
    }

    /**
     * Tagihan potongan anak: dari relasi yang sudah dimuat daftar, atau dibaca dari database.
     *
     * @return Collection<int, Tagihan>
     */
    private static function tagihanAnak(Murid $murid): Collection
    {
        return $murid->relationLoaded('tagihanDipotong') ? $murid->tagihanDipotong : self::dapatDipotong($murid)->get();
    }

    /**
     * Potongan per tagihan dari tagihan terpilih dan saldo, mengikuti aturan bayar dari tabungan: dari tagihan paling
     * lama, dan tagihan terakhir yang terjangkau dibayar sebagian sebesar sisa saldo, termasuk tagihan yang tidak boleh
     * dicicil (keputusan 185). Hasilnya id tagihan ke jumlah.
     *
     * @param  list<int>  $idTagihan
     * @return array<int, int>
     */
    public static function potongan(Murid $murid, array $idTagihan, int $saldo): array
    {
        if ($idTagihan === [] || $saldo <= 0) {
            return [];
        }

        $tagihan = self::tagihanAnak($murid)->only($idTagihan)->values();

        return PembagianPembayaran::usulan($tagihan, min($saldo, (int) $tagihan->sum(fn (Tagihan $t): int => $t->sisa())), true);
    }
}
