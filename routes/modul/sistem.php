<?php

use App\Http\Controllers\Kesiswaan\UnduhBiodataMurid;
use App\Http\Controllers\Sistem\BerkasController;
use App\Http\Controllers\Sistem\KeluarController;
use App\Http\Controllers\Sistem\UnduhBiodataPegawai;
use App\Livewire\Sistem\Aktivasi;
use App\Livewire\Sistem\AturUlangKataSandi;
use App\Livewire\Sistem\KonfirmasiEmail;
use App\Livewire\Sistem\Login;
use App\Livewire\Sistem\LupaKataSandi;
use Illuminate\Support\Facades\Route;

// Login bersama untuk staf dan wali (ui 1, alur 3).
Route::middleware('guest')->group(function () {
    Route::livewire('/login', Login::class)->name('login');
    Route::livewire('/lupa-kata-sandi', LupaKataSandi::class)->name('lupa-kata-sandi');
    Route::livewire('/atur-ulang-kata-sandi/{token}', AturUlangKataSandi::class)->name('password.reset');
});

Route::post('/logout', KeluarController::class)->middleware('auth')->name('logout');

// Tautan dari email. Halamannya punya tombol, sehingga pemindai tautan di layanan email
// tidak dapat memakai tautan hanya dengan membukanya.
Route::livewire('/aktivasi/{token}', Aktivasi::class)->name('aktivasi');
Route::livewire('/konfirmasi-email/{token}', KonfirmasiEmail::class)->name('konfirmasi-email');

// Alamat login lama dialihkan ke login bersama.
Route::redirect('/staf/login', '/login');
Route::redirect('/portal/login', '/login');

// Satu-satunya jalur membuka berkas privat. Izin dan batas data diperiksa per jenis berkas (config/berkas.php).
Route::get('/berkas/{jenis}/{id}', BerkasController::class)
    ->middleware(['auth', 'auth.session', 'akun.aktif'])
    ->name('berkas');

// Unduhan Biodata (PDF) murid dan pegawai (Task 14.21). Izin dan batas data diperiksa di controller.
Route::middleware(['auth', 'auth.session', 'akun.aktif'])->group(function () {
    Route::get('/unduh/biodata-murid/{murid}', UnduhBiodataMurid::class)->whereNumber('murid')->name('biodata-murid.unduh');
    Route::get('/unduh/biodata-pegawai/{pegawai}', UnduhBiodataPegawai::class)->whereNumber('pegawai')->name('biodata-pegawai.unduh');
});
