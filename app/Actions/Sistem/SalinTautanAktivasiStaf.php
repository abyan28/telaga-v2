<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisToken;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Admin membuat tautan aktivasi untuk dikirim manual, misalnya lewat WhatsApp (alur 3).
 */
class SalinTautanAktivasiStaf
{
    public function __construct(private BuatTautanAktivasi $buatTautan, private CatatLog $catat) {}

    /**
     * Membuat tautan baru (tautan lama, termasuk yang sudah terkirim lewat email, batal) dan mengembalikan alamatnya.
     * Hanya untuk akun Belum aktif. Dicatat di log tanpa menyimpan tautannya.
     */
    public function handle(Akun $pelaku, Akun $akun): string
    {
        Gate::forUser($pelaku)->authorize('update', $akun);

        return DB::transaction(function () use ($pelaku, $akun) {
            $url = $this->buatTautan->handle(Akun::query()->lockForUpdate()->findOrFail($akun->id));

            $this->catat->handle(
                AksiLog::TautanAktivasiSalin,
                "membuat tautan aktivasi untuk disalin untuk akun {$akun->nama}",
                $akun,
                dataTambahan: ['jenis' => JenisToken::Aktivasi->value],
                pelaku: $pelaku,
            );

            return $url;
        });
    }
}
