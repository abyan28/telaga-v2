<?php

use App\Livewire\Ppdb\DaftarAkunPpdb;
use App\Livewire\Ppdb\FormulirPendaftaran;
use App\Livewire\Ppdb\PendaftaranSaya;
use App\Livewire\Ppdb\RincianPendaftaran;
use Illuminate\Support\Facades\Route;

// Halaman publik PPDB (ui 8, alur 5). Pendaftaran akun terbuka untuk tamu. Akun yang sudah masuk dialihkan ke
// menu Pendaftaran portal oleh komponennya sendiri.
Route::livewire('/ppdb/daftar', DaftarAkunPpdb::class)->name('ppdb.daftar');

// Formulir PPDB milik akun yang masuk. Batas data diperiksa PendaftaranPolicy.
Route::middleware(['auth', 'auth.session', 'akun.aktif'])->prefix('ppdb/formulir')->name('ppdb.formulir')->group(function () {
    Route::livewire('/baru', FormulirPendaftaran::class)->name('.baru');
    Route::livewire('/{pendaftaran}', FormulirPendaftaran::class)->whereNumber('pendaftaran')->name('.ubah');
    Route::livewire('/{pendaftaran}/betulkan', FormulirPendaftaran::class)->whereNumber('pendaftaran')->defaults('betulkan', true)->name('.betulkan');
});

// Alamat lama daftar pendaftaran (spec 4.2), masih ada di email yang sudah terkirim.
Route::redirect('/ppdb/formulir', '/portal/pendaftaran');

// Menu Pendaftaran di portal (spec 4.6): daftar dan rincian pendaftaran milik akun.
Route::middleware(['auth', 'auth.session', 'akun.aktif'])->prefix('portal/pendaftaran')->name('portal.pendaftaran')->group(function () {
    Route::livewire('/', PendaftaranSaya::class);
    Route::livewire('/{pendaftaran}', RincianPendaftaran::class)->whereNumber('pendaftaran')->name('.rincian');
});
