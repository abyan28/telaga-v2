<?php

namespace App\Support\Wali;

use App\Models\Sistem\Akun;
use Carbon\CarbonInterface;

/**
 * Syarat keuangan penonaktifan otomatis akun wali (alur 3): tidak ada tunggakan dan saldo tabungan nol
 * untuk semua anak yang tertaut. Tabel tagihan dan tabungan baru ada di tahap 3, jadi tahap itu mengganti
 * isinya lewat `App\Providers\AppServiceProvider` (Task 3.1 dan 3.7).
 */
interface SyaratKeuanganWali
{
    /**
     * Tanggal syarat keuangan mulai terpenuhi terus-menerus (tunggakan terakhir lunas atau tabungan terakhir
     * nol, mana yang lebih akhir). Kosong jika sekarang masih ada tunggakan atau saldo tabungan.
     */
    public function terpenuhiSejak(Akun $wali): ?CarbonInterface;
}
