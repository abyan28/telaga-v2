<?php

use Illuminate\Support\Facades\Route;

// Halaman publik.
Route::view('/', 'beranda.landing')->name('beranda');

// Halaman contoh semua komponen buatan sendiri, hanya untuk pengembangan.
if (! app()->isProduction()) {
    Route::view('/komponen', 'beranda.komponen')->name('komponen');
}

// Portal wali. Setiap halaman diganti isinya di task modulnya (Task 3.9, 6.4, 7.7).
Route::middleware(['auth', 'auth.session', 'akun.aktif'])->prefix('portal')->name('portal.')->group(function () {
    Route::view('/', 'portal.beranda')->name('beranda');
    Route::view('/tagihan', 'portal.segera', ['judul' => 'Tagihan', 'task' => '3.9'])->name('tagihan');
    Route::view('/absensi', 'portal.segera', ['judul' => 'Absensi', 'task' => '6.4'])->name('absensi');
    Route::view('/rapor', 'portal.segera', ['judul' => 'Rapor', 'task' => '7.7'])->name('rapor');
    Route::view('/akun', 'portal.akun')->name('akun');
    Route::view('/notifikasi', 'portal.notifikasi')->name('notifikasi');
});
