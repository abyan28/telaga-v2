<?php

namespace App\Enums\Sistem;

use Carbon\CarbonInterval;

/**
 * Jenis tautan yang dikirim lewat email dan disimpan di token_akun.
 * Lupa kata sandi memakai tabel bawaan Laravel, password_reset_tokens.
 */
enum JenisToken: string
{
    case Aktivasi = 'aktivasi';
    case AktivasiUlang = 'aktivasi_ulang';
    case GantiEmail = 'ganti_email';

    /**
     * Masa berlaku tautan (arsi 4). Aktivasi lebih lama karena email massal
     * dapat tertunda dan wali sering tidak langsung membuka email.
     */
    public function masaBerlaku(): CarbonInterval
    {
        return match ($this) {
            self::Aktivasi => CarbonInterval::days(7),
            self::AktivasiUlang, self::GantiEmail => CarbonInterval::hours(24),
        };
    }
}
