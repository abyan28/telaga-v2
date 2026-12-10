<?php

namespace App\Support\Keuangan;

use App\Enums\Keuangan\SasaranKeringanan;
use App\Enums\Keuangan\StatusKeringanan;
use App\Models\Keuangan\KeringananMurid;
use Carbon\CarbonInterface;

/**
 * Hitungan potongan keringanan per murid (alur 6 Keringanan, spec 11.14). Potongan selalu dari nominal penuh dan
 * dibulatkan ke bawah, sehingga wali tidak pernah membayar kurang dari hitungan persen.
 */
final class HitungKeringanan
{
    /**
     * Potongan satu tagihan: ⌊penuh × persen / 100⌋.
     */
    public static function potongan(int $penuh, int $persen): int
    {
        return intdiv($penuh * $persen, 100);
    }

    /**
     * Potongan per tagihan kelompok Biaya Masuk. Total potongan dihitung dari jumlah kelompok, dan sisa pembulatannya
     * masuk ke tagihan berkunci `$kunciUtama` (uang pangkal), atau tagihan pertama jika kunci itu tidak ada.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, int>  $penuh  nominal penuh per tagihan
     * @return array<TKey, int>
     */
    public static function potonganKelompok(array $penuh, int $persen, int|string|null $kunciUtama = null): array
    {
        if ($penuh === []) {
            return [];
        }

        $hasil = array_map(fn (int $nominal): int => self::potongan($nominal, $persen), $penuh);
        $sisa = self::potongan(array_sum($penuh), $persen) - array_sum($hasil);
        $kunci = $kunciUtama !== null && array_key_exists($kunciUtama, $hasil) ? $kunciUtama : array_key_first($hasil);
        $hasil[$kunci] += $sisa;

        return $hasil;
    }

    /**
     * Keringanan SPP yang berlaku pada bulan itu untuk setiap murid, dibaca sekaligus. Kuncinya id murid. Keringanan
     * yang Berakhir (dicabut atau digantikan) tetap dihitung sampai `berlaku_sampai`-nya, agar pencabutan berlaku mulai
     * bulan berikutnya. Masa berlaku yang lama dan yang menggantikannya tidak pernah bertumpuk.
     *
     * @param  list<int>  $idMurid
     * @return array<int, KeringananMurid>
     */
    public static function sppBerlaku(array $idMurid, CarbonInterface $bulan): array
    {
        if ($idMurid === []) {
            return [];
        }

        $tanggal = $bulan->copy()->startOfMonth()->toDateString();

        return KeringananMurid::query()
            ->where('sasaran', SasaranKeringanan::Spp)
            ->whereIn('status', [StatusKeringanan::Berlaku, StatusKeringanan::Berakhir])
            ->whereIn('murid_id', $idMurid)
            ->whereDate('berlaku_mulai', '<=', $tanggal)
            ->where(fn ($q) => $q->whereNull('berlaku_sampai')->orWhereDate('berlaku_sampai', '>=', $tanggal))
            ->get()
            ->keyBy('murid_id')
            ->all();
    }

    /**
     * Keringanan Biaya Masuk yang sedang berlaku untuk murid itu.
     */
    public static function biayaMasukBerlaku(int $idMurid): ?KeringananMurid
    {
        return KeringananMurid::query()->berlaku(SasaranKeringanan::BiayaMasuk)->where('murid_id', $idMurid)->first();
    }

    /**
     * Kolom tagihan baru yang dipotong keringanan: nominal setelah potongan, nominal penuh, rujukan keringanan, dan
     * potongannya. Tanpa keringanan (atau potongan 0), hanya nominal penuh.
     *
     * @return array{nominal: int, nominal_penuh?: int, keringanan_murid_id?: int, potongan_keringanan?: int}
     */
    public static function kolomTagihan(int $penuh, ?KeringananMurid $keringanan, ?int $potongan = null): array
    {
        $potongan ??= $keringanan === null ? 0 : self::potongan($penuh, $keringanan->persen);

        if ($keringanan === null || $potongan <= 0) {
            return ['nominal' => $penuh];
        }

        return [
            'nominal' => $penuh - $potongan,
            'nominal_penuh' => $penuh,
            'keringanan_murid_id' => $keringanan->id,
            'potongan_keringanan' => $potongan,
        ];
    }
}
