<?php

namespace App\Listeners\Sistem;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Str;

/**
 * Mencatat login, logout, dan login gagal ke log aktivitas (alur 2).
 * Ditemukan otomatis oleh Laravel dari tipe parameter method handle*.
 */
class CatatLogMasuk
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Akun berhasil masuk, termasuk masuk otomatis setelah aktivasi atau atur ulang kata sandi.
     */
    public function handleLogin(Login $event): void
    {
        if ($event->user instanceof Akun) {
            $this->catat->handle(AksiLog::Login, 'masuk ke sistem', pelaku: $event->user);
        }
    }

    /**
     * Akun keluar. Sesi yang sudah habis tidak punya pengguna sehingga tidak dicatat.
     */
    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof Akun) {
            $this->catat->handle(AksiLog::Logout, 'keluar dari sistem', pelaku: $event->user);
        }
    }

    /**
     * Login gagal. Identitas yang diketik ikut dicatat, kata sandinya tidak.
     */
    public function handleFailed(Failed $event): void
    {
        $identitas = $event->credentials['email'] ?? $event->credentials['username'] ?? null;

        $this->catat->handle(
            AksiLog::LoginGagal,
            'gagal masuk ke sistem',
            dataTambahan: ['identitas' => is_string($identitas) ? Str::limit($identitas, 255, '') : null],
            pelaku: $event->user instanceof Akun ? $event->user : null,
        );
    }
}
