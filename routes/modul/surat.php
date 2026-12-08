<?php

use App\Http\Controllers\Surat\PratinjauJenisSurat;
use App\Http\Controllers\Surat\UnduhSurat;
use Illuminate\Support\Facades\Route;

// Pratinjau template (spec 8.4) dan unduhan surat (spec 8.5). Izin diperiksa di controller.
Route::middleware(['auth', 'auth.session', 'akun.aktif'])->group(function (): void {
    Route::get('/unduh/jenis-surat/{jenisSurat}/pratinjau', PratinjauJenisSurat::class)->name('jenis-surat.pratinjau');
    Route::get('/unduh/surat/{surat}/pdf', [UnduhSurat::class, 'pdf'])->name('surat.pdf');
    Route::get('/unduh/surat/{surat}/word', [UnduhSurat::class, 'word'])->name('surat.word');
});
