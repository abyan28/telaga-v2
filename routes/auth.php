<?php

use App\Http\Controllers\Auth\DaftarController;
use App\Http\Controllers\Auth\KonfirmasiSandiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LupaSandiController;
use App\Http\Controllers\Auth\TerimaUndanganController;
use App\Http\Controllers\Auth\VerifikasiEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'tampil'])->name('login');
    Route::post('login', [LoginController::class, 'masuk'])->middleware('throttle:20,1')->name('login.store');

    Route::get('daftar', [DaftarController::class, 'tampil'])->name('daftar');
    Route::post('daftar', [DaftarController::class, 'simpan'])->middleware('throttle:10,1')->name('daftar.simpan');

    Route::get('lupa-sandi', [LupaSandiController::class, 'tampil'])->name('password.request');
    Route::post('lupa-sandi', [LupaSandiController::class, 'kirimKode'])->middleware('throttle:10,1')->name('password.email');
    Route::get('lupa-sandi/kode', [LupaSandiController::class, 'tampilKode'])->name('password.kode');
    Route::post('lupa-sandi/kode', [LupaSandiController::class, 'verifikasiKode'])->middleware('throttle:10,1')->name('password.kode.verifikasi');
    Route::get('atur-sandi', [LupaSandiController::class, 'tampilAtur'])->name('password.reset');
    Route::post('atur-sandi', [LupaSandiController::class, 'atur'])->middleware('throttle:10,1')->name('password.update');
});

// Verifikasi email: dapat diakses tamu yang baru mendaftar (identitas dari sesi) dan pengguna yang mengganti email.
Route::get('verifikasi-email', [VerifikasiEmailController::class, 'tampil'])->name('verification.notice');
Route::post('verifikasi-email', [VerifikasiEmailController::class, 'verifikasi'])->middleware('throttle:10,1')->name('verification.verify');
Route::post('verifikasi-email/kirim-ulang', [VerifikasiEmailController::class, 'kirimUlang'])->middleware('throttle:6,1')->name('verification.send');

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'keluar'])->name('logout');
    Route::get('konfirmasi-sandi', [KonfirmasiSandiController::class, 'tampil'])->name('password.confirm');
    Route::post('konfirmasi-sandi', [KonfirmasiSandiController::class, 'simpan'])->middleware('throttle:6,1')->name('password.confirm.store');
});

Route::middleware('guest')->group(function () {
    Route::get('undangan/{token}', [TerimaUndanganController::class, 'tampil'])->name('undangan.tampil');
    Route::post('undangan/{token}', [TerimaUndanganController::class, 'simpan'])->middleware('throttle:10,1')->name('undangan.simpan');
});
