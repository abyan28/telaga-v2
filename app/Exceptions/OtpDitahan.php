<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Permintaan OTP ditahan: jeda kirim ulang belum lewat atau batas per jam tercapai.
 * Pesan ke pengguna harus generik (tidak membocorkan keberadaan akun).
 */
class OtpDitahan extends RuntimeException
{
    public function __construct(public readonly int $detikTunggu, public readonly string $alasan)
    {
        parent::__construct('Permintaan kode ditahan.');
    }
}
