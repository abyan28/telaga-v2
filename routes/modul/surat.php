<?php

use App\Http\Controllers\Surat\UnduhSurat;
use App\Http\Controllers\Surat\UnduhTemplateSurat;
use Illuminate\Support\Facades\Route;

// Unduhan berkas Word surat dan template (alur 11, Task 14.31). Izin diperiksa di controller.
Route::middleware(['auth', 'auth.session', 'akun.aktif'])->group(function (): void {
    Route::get('/unduh/jenis-surat/{jenisSurat}/template', [UnduhTemplateSurat::class, 'template'])->name('jenis-surat.template');
    Route::get('/unduh/contoh-template-surat/{sumber}', [UnduhTemplateSurat::class, 'contoh'])->name('jenis-surat.contoh');
    Route::get('/unduh/surat/{surat}/word', [UnduhSurat::class, 'word'])->name('surat.word');
});
