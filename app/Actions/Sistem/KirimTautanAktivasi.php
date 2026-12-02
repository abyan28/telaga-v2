<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisToken;
use App\Models\Sistem\Akun;
use App\Notifications\Sistem\TautanAktivasi;

/**
 * Mengirim tautan aktivasi ke email akun yang belum aktif.
 */
class KirimTautanAktivasi
{
    /**
     * Dibuat bersama action ini agar urutannya selalu sama: tautan baru, lalu email.
     */
    public function __construct(private BuatTautanAktivasi $buatTautan, private CatatLog $catat) {}

    /**
     * Membuat tautan baru (tautan lama batal), lalu mengirimnya lewat antrean penting.
     * `$pelaku` adalah yang meminta pengiriman, diambil dari akun yang sedang masuk jika kosong.
     */
    public function handle(Akun $akun, ?Akun $pelaku = null): void
    {
        $akun->notify(new TautanAktivasi($this->buatTautan->handle($akun), JenisToken::Aktivasi));

        $this->catat->handle(
            AksiLog::TautanAktivasiKirim,
            "mengirim tautan aktivasi ke akun {$akun->nama}",
            $akun,
            dataTambahan: ['jenis' => JenisToken::Aktivasi->value],
            pelaku: $pelaku,
        );
    }
}
