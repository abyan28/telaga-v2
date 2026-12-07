<?php

use App\Http\Controllers\Keuangan\CetakPembagianTabungan;
use App\Http\Controllers\Keuangan\UnduhKuitansi;
use App\Http\Controllers\Keuangan\UnduhLaporanKeuangan;
use Illuminate\Support\Facades\Route;

// Tampilan cetak tanda terima pembagian tabungan akhir tahun (spec 3.7). Izin diperiksa lewat middleware can.
Route::get('/cetak/pembagian-tabungan', CetakPembagianTabungan::class)
    ->middleware(['auth', 'auth.session', 'akun.aktif', 'can:tabungan.pembagian'])
    ->name('tabungan.pembagian.cetak');

// Unduhan laporan keuangan Excel dan PDF (spec 5.3). Izin diperiksa lewat middleware can.
Route::get('/unduh/laporan-keuangan/{jenis}/{format}', UnduhLaporanKeuangan::class)
    ->middleware(['auth', 'auth.session', 'akun.aktif', 'can:laporan_keuangan.lihat'])
    ->name('laporan-keuangan.unduh');

// Kuitansi PDF satu pembayaran untuk staf dan wali (spec 3.4). Izin dan batas data diperiksa PembayaranPolicy::kuitansi.
Route::get('/kuitansi/{pembayaran}', UnduhKuitansi::class)
    ->middleware(['auth', 'auth.session', 'akun.aktif', 'can:kuitansi,pembayaran'])
    ->name('kuitansi');
