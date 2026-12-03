<?php

namespace App\Support\Wali;

use App\Models\Sistem\Akun;
use Carbon\CarbonInterface;

/**
 * Syarat keuangan penonaktifan otomatis akun wali (alur 3): tidak ada tagihan yang belum lunas dan saldo tabungan
 * nol untuk semua anak yang tertaut. Isinya diikat di `App\Providers\AppServiceProvider`: sekarang
 * SyaratKeuanganTagihan (Task 3.1), lalu Task 3.7 menambah saldo tabungan.
 */
interface SyaratKeuanganWali
{
    /**
     * Tanggal syarat keuangan mulai terpenuhi terus-menerus (tunggakan terakhir lunas atau tabungan terakhir
     * nol, mana yang lebih akhir). Kosong jika sekarang masih ada tunggakan atau saldo tabungan.
     */
    public function terpenuhiSejak(Akun $wali): ?CarbonInterface;
}
