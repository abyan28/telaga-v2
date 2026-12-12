<?php

use App\Http\Controllers\Rapor\LihatContohRapor;
use App\Http\Controllers\Rapor\UnduhBukuInduk;
use App\Http\Controllers\Rapor\UnduhRapor;
use App\Http\Controllers\Rapor\UnduhRaporKelas;
use Illuminate\Support\Facades\Route;

// Unduhan PDF rapor untuk staf (spec 7.5). Jangkauan kelas diperiksa di controller.
Route::middleware(['auth', 'auth.session', 'akun.aktif'])->group(function () {
    Route::get('/unduh/rapor/{rapor}', UnduhRapor::class)->whereNumber('rapor')->name('rapor.unduh');
    Route::get('/unduh/rapor-kelas/{kelas}/{semester}', UnduhRaporKelas::class)
        ->whereNumber(['kelas', 'semester'])->name('rapor-kelas.unduh');
    // Contoh rapor menurut template satu tahun ajaran; izin diperiksa di controller.
    Route::get('/unduh/contoh-rapor/{tahun}', LihatContohRapor::class)->whereNumber('tahun')->name('rapor.contoh');
    Route::get('/unduh/contoh-rapor/{tahun}/hafalan/{tingkat}', LihatContohRapor::class)->whereNumber(['tahun', 'tingkat'])->name('rapor.contoh-hafalan');
    Route::get('/unduh/buku-induk/{tahun}', UnduhBukuInduk::class)->whereNumber('tahun')->name('buku-induk.unduh');
});
