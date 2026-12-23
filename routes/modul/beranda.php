<?php

use App\Http\Controllers\Beranda\HalamanBerita;
use App\Http\Controllers\Beranda\LandingPage;
use App\Http\Controllers\Rapor\UnduhRaporWali;
use App\Livewire\Absensi\AbsensiWali;
use App\Livewire\Absensi\AjukanIzinWali;
use App\Livewire\Pengumuman\DaftarPengumumanWali;
use App\Livewire\Portal\ProfilAnak;
use App\Livewire\Rapor\RaporWali;
use App\Livewire\Wali\DataTambahanMurid;
use Illuminate\Support\Facades\Route;

// Halaman publik.
Route::get('/', LandingPage::class)->name('beranda');
Route::get('/berita', [HalamanBerita::class, 'daftar'])->name('berita.daftar');
Route::get('/berita/{slug}', [HalamanBerita::class, 'isi'])->name('berita.isi');

// Halaman contoh semua komponen buatan sendiri, hanya untuk pengembangan.
if (! app()->isProduction()) {
    Route::view('/komponen', 'beranda.komponen')->name('komponen');
}

// Portal wali.
Route::middleware(['auth', 'auth.session', 'akun.aktif'])->prefix('portal')->name('portal.')->group(function () {
    Route::view('/', 'portal.beranda')->name('beranda');
    Route::view('/tagihan', 'portal.tagihan')->name('tagihan');
    Route::view('/tagihan/unggah', 'portal.unggah-bukti')->name('tagihan.unggah');
    Route::view('/tabungan', 'portal.tabungan')->name('tabungan');
    Route::livewire('/absensi', AbsensiWali::class)->name('absensi');
    Route::livewire('/absensi/ajukan', AjukanIzinWali::class)->name('absensi.ajukan');
    Route::livewire('/rapor', RaporWali::class)->name('rapor');
    Route::get('/rapor/{rapor:slug}/pdf', UnduhRaporWali::class)->where('rapor', '[a-z0-9]{12}')->name('rapor.pdf');
    Route::livewire('/pengumuman', DaftarPengumumanWali::class)->name('pengumuman');
    // Alamat lama satu pengumuman (notifikasi lama): dialihkan ke halaman master-detail (Task 14.27).
    Route::get('/pengumuman/{pengumuman}', fn (string $pengumuman) => redirect()->route('portal.pengumuman', ['baca' => $pengumuman]))->where('pengumuman', '[a-z0-9]{12}')->name('pengumuman.detail');
    Route::view('/akun', 'portal.akun')->name('akun');
    Route::livewire('/anak/{murid}', ProfilAnak::class)->where('murid', '[a-z0-9]{12}')->name('profil-anak');
    Route::view('/notifikasi', 'portal.notifikasi')->name('notifikasi');
    Route::livewire('/data-tambahan/{murid}', DataTambahanMurid::class)->where('murid', '[a-z0-9]{12}')->name('data-tambahan');
});
