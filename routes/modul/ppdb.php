<?php

use App\Livewire\Ppdb\DaftarAkunPpdb;
use App\Livewire\Ppdb\FormulirPendaftaran;
use App\Livewire\Ppdb\PendaftaranSaya;
use Illuminate\Support\Facades\Route;

// Halaman publik PPDB (ui 8, alur 5). Pendaftaran akun terbuka untuk tamu. Akun yang sudah masuk dialihkan ke
// daftar pendaftarannya oleh komponennya sendiri.
Route::livewire('/ppdb/daftar', DaftarAkunPpdb::class)->name('ppdb.daftar');

// Formulir PPDB milik akun yang masuk. Batas data diperiksa PendaftaranPolicy.
Route::middleware(['auth', 'auth.session', 'akun.aktif'])->prefix('ppdb/formulir')->name('ppdb.formulir')->group(function () {
    Route::livewire('/', PendaftaranSaya::class);
    Route::livewire('/baru', FormulirPendaftaran::class)->name('.baru');
    Route::livewire('/{pendaftaran}', FormulirPendaftaran::class)->whereNumber('pendaftaran')->name('.ubah');
});
