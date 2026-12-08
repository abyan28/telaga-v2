<?php

use App\Http\Controllers\Surat\PratinjauJenisSurat;
use Illuminate\Support\Facades\Route;

// Pratinjau template surat (spec 8.4). Izin diperiksa di controller.
Route::get('/unduh/jenis-surat/{jenisSurat}/pratinjau', PratinjauJenisSurat::class)
    ->middleware(['auth', 'auth.session', 'akun.aktif'])
    ->name('jenis-surat.pratinjau');
