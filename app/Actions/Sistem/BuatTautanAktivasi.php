<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\JenisToken;
use App\Models\Sistem\Akun;
use App\Models\Sistem\TokenAkun;
use Illuminate\Validation\ValidationException;

/**
 * Membuat tautan aktivasi untuk akun yang belum aktif (alur 3, Tautan aktivasi).
 * Dipakai langsung oleh tombol "salin tautan", misalnya untuk dikirim lewat WhatsApp.
 * Izin pelakunya diperiksa halaman pemanggil (Task 1.8 dan 2.4).
 */
class BuatTautanAktivasi
{
    /**
     * Mengembalikan alamat tautan baru. Tautan yang terkirim sebelumnya ikut batal.
     */
    public function handle(Akun $akun): string
    {
        if ($akun->status !== Akun::STATUS_BELUM_AKTIF) {
            throw ValidationException::withMessages(['akun' => 'Tautan aktivasi hanya untuk akun yang belum aktif.']);
        }

        return route('aktivasi', ['token' => TokenAkun::buat($akun, JenisToken::Aktivasi)]);
    }
}
