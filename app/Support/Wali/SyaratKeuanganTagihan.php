<?php

namespace App\Support\Wali;

use App\Enums\Keuangan\StatusTagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Syarat keuangan penonaktifan otomatis wali dari sisi tagihan (alur 3, spec 3.1 Keputusan 1): tidak ada tagihan
 * anak yang Belum dibayar atau Sebagian, walaupun belum jatuh tempo. Saldo tabungan ditambahkan Task 3.7.
 */
class SyaratKeuanganTagihan implements SyaratKeuanganWali
{
    /**
     * Kosong jika masih ada tagihan anak yang belum lunas. Selain itu, tanggal tagihan terakhir selesai:
     * Lunas memakai `updated_at` (sementara, sampai Task 3.3 menyediakan tanggal pembayaran yang melunasinya),
     * Dibatalkan memakai `dibatalkan_pada`. Awal waktu jika anak tidak pernah punya tagihan.
     */
    public function terpenuhiSejak(Akun $wali): ?CarbonInterface
    {
        $tagihan = Tagihan::query()->whereIn('murid_id', $wali->anak()->select('murid.id'));

        if ((clone $tagihan)->belumLunas()->exists()) {
            return null;
        }

        $lunas = (clone $tagihan)->where('status', StatusTagihan::Lunas)->max('updated_at');
        $batal = (clone $tagihan)->where('status', StatusTagihan::Dibatalkan)->max('dibatalkan_pada');
        $terakhir = collect([$lunas, $batal])->filter()->map(fn (string $waktu): Carbon => Carbon::parse($waktu))->max();

        return $terakhir ?? Carbon::create(1970, 1, 1)->startOfDay();
    }
}
