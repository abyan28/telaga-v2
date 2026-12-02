<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisToken;
use App\Models\Sistem\Akun;
use App\Models\Sistem\TokenAkun;
use App\Notifications\Sistem\TautanAktivasi;
use Illuminate\Validation\ValidationException;

/**
 * Mengirim tautan aktivasi ulang ke akun wali yang nonaktif otomatis (alur 3, Penonaktifan).
 * Akun nonaktif manual tidak dapat diaktifkan lewat email.
 */
class KirimTautanAktivasiUlang
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Membuat tautan aktivasi ulang 24 jam, lalu mengirimnya lewat antrean penting.
     */
    public function handle(Akun $akun): void
    {
        if (! $akun->nonaktifOtomatis()) {
            throw ValidationException::withMessages(['akun' => 'Tautan aktivasi ulang hanya untuk akun yang nonaktif otomatis.']);
        }

        $url = route('aktivasi', ['token' => TokenAkun::buat($akun, JenisToken::AktivasiUlang)]);

        $akun->notify(new TautanAktivasi($url, JenisToken::AktivasiUlang));

        $this->catat->handle(
            AksiLog::TautanAktivasiKirim,
            "mengirim tautan aktivasi ulang ke akun {$akun->nama}",
            $akun,
            dataTambahan: ['jenis' => JenisToken::AktivasiUlang->value],
        );
    }
}
