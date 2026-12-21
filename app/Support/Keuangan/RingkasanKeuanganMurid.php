<?php

namespace App\Support\Keuangan;

use App\Enums\Keuangan\StatusTagihan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\Tagihan;

/**
 * Ringkasan keuangan satu murid untuk tab Keuangan di profil murid (Task 14.20): tagihan yang belum dibayar dan yang
 * sudah lewat jatuh tempo. Tagihan Dibatalkan dan Lunas tidak dihitung. Dua jumlah dihitung dalam satu kueri.
 */
class RingkasanKeuanganMurid
{
    /**
     * Sisa tagihan belum lunas dan sisa yang sudah lewat jatuh tempo, dalam rupiah.
     *
     * @return array{belumDibayar: int, lewatJatuhTempo: int}
     */
    public function hitung(Murid $murid): array
    {
        $hari = today()->toDateString();

        $baris = Tagihan::query()
            ->where('murid_id', $murid->id)
            ->whereIn('status', array_map(fn (StatusTagihan $status): string => $status->value, StatusTagihan::belumLunas()))
            ->toBase()
            ->selectRaw('COALESCE(SUM(nominal - terbayar), 0) AS belum, COALESCE(SUM(CASE WHEN jatuh_tempo < ? THEN nominal - terbayar ELSE 0 END), 0) AS lewat', [$hari])
            ->first();

        return [
            'belumDibayar' => (int) ($baris->belum ?? 0),
            'lewatJatuhTempo' => (int) ($baris->lewat ?? 0),
        ];
    }
}
