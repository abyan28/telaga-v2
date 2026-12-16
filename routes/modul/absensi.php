<?php

use App\Http\Controllers\Absensi\FotoLayarAbsenKartu;
use App\Http\Controllers\Absensi\UnduhRekapAbsensi;
use App\Http\Controllers\Absensi\UnduhRekapPegawai;
use Illuminate\Support\Facades\Route;

// Unduhan rekap absensi kelas Excel dan PDF (spec 6.2). Jangkauan kelas diperiksa di controller.
Route::get('/unduh/rekap-absensi/{format}', UnduhRekapAbsensi::class)
    ->middleware(['auth', 'auth.session', 'akun.aktif'])
    ->name('rekap-absensi.unduh');

// Unduhan rekap absensi pegawai (spec 8.2). Izin diperiksa di controller.
Route::get('/unduh/rekap-absensi-pegawai/{format}', UnduhRekapPegawai::class)
    ->middleware(['auth', 'auth.session', 'akun.aktif'])
    ->name('rekap-absensi-pegawai.unduh');

// Foto pegawai di layar absen kartu (spec 13.3): alamat bertanda tangan 60 detik, hanya akun perangkat absensi aktif.
Route::get('/staf/absen-kartu/foto/{pegawai}', FotoLayarAbsenKartu::class)
    ->middleware(['auth', 'auth.session', 'akun.aktif', 'signed'])
    ->name('absen-kartu.foto');
