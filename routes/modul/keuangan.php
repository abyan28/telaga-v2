<?php

use App\Http\Controllers\Keuangan\CetakPembagianTabungan;
use Illuminate\Support\Facades\Route;

// Tampilan cetak tanda terima pembagian tabungan akhir tahun (spec 3.7). Izin diperiksa lewat middleware can.
Route::get('/cetak/pembagian-tabungan', CetakPembagianTabungan::class)
    ->middleware(['auth', 'auth.session', 'akun.aktif', 'can:tabungan.pembagian'])
    ->name('tabungan.pembagian.cetak');
