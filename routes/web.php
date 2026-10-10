<?php

use App\Http\Controllers\DokumenController;
use App\Http\Controllers\NotifikasiController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/auth.php';
require __DIR__.'/settings.php';
require __DIR__.'/admin.php';

// Dokumen privat: semua akses lewat otorisasi; tidak ada URL publik ke berkas.
Route::middleware(['auth', 'verified'])->prefix('dokumen')->group(function () {
    Route::post('/', [DokumenController::class, 'unggah'])
        ->middleware(['can:dokumen.dokumen.unggah', 'throttle:30,1'])->name('dokumen.dokumen.unggah');
    Route::get('versi/{versi}/unduh', [DokumenController::class, 'unduh'])->name('dokumen.versi.unduh');
    Route::post('versi/{versi}/verifikasi', [DokumenController::class, 'verifikasi'])
        ->middleware('can:dokumen.versi.verifikasi')->name('dokumen.versi.verifikasi');
});

Route::middleware(['auth', 'verified', 'can:komunikasi.notifikasi.lihat'])->prefix('notifikasi')->group(function () {
    Route::get('/', [NotifikasiController::class, 'index'])->name('komunikasi.notifikasi.lihat');
    Route::post('baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('komunikasi.notifikasi.baca_semua');
    Route::post('{notifikasi}/baca', [NotifikasiController::class, 'baca'])->name('komunikasi.notifikasi.baca');
});
