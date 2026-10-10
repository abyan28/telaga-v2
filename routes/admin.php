<?php

use App\Http\Controllers\Admin\KecocokanOrangController;
use App\Http\Controllers\Admin\PenggunaController;
use Illuminate\Support\Facades\Route;

// Kelola akun dan identitas. Otorisasi permission di middleware `can:`; aturan lanjutan di layanan.
Route::middleware(['auth', 'verified'])->prefix('admin')->group(function () {
    Route::get('pengguna', [PenggunaController::class, 'index'])
        ->middleware('can:identitas.pengguna.lihat')->name('identitas.pengguna.lihat');
    Route::post('pengguna/undangan', [PenggunaController::class, 'undang'])
        ->middleware(['can:identitas.pengguna.undang', 'throttle:20,1'])->name('identitas.pengguna.undang');
    Route::patch('pengguna/{pengguna}/status', [PenggunaController::class, 'ubahStatus'])
        ->middleware('can:identitas.pengguna.ubah_status')->name('identitas.pengguna.ubah_status');
    Route::post('pengguna/{pengguna}/role', [PenggunaController::class, 'beriRole'])
        ->middleware('can:identitas.role.kelola')->name('identitas.role.beri');
    Route::delete('pengguna/{pengguna}/role/{role}', [PenggunaController::class, 'cabutRole'])
        ->middleware('can:identitas.role.kelola')->name('identitas.role.cabut');

    Route::get('kecocokan-orang', [KecocokanOrangController::class, 'index'])
        ->middleware('can:identitas.orang.tinjau_kecocokan')->name('identitas.orang.tinjau_kecocokan');
    Route::post('kecocokan-orang/{kecocokan}/tautkan', [KecocokanOrangController::class, 'tautkan'])
        ->middleware('can:identitas.orang.tinjau_kecocokan')->name('identitas.orang.tautkan');
    Route::post('kecocokan-orang/{kecocokan}/biarkan', [KecocokanOrangController::class, 'biarkan'])
        ->middleware('can:identitas.orang.tinjau_kecocokan')->name('identitas.orang.biarkan');
});
