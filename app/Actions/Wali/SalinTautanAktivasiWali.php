<?php

namespace App\Actions\Wali;

use App\Actions\Sistem\BuatTautanAktivasi;
use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisToken;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Operator membuat tautan aktivasi untuk dikirim manual ke wali, misalnya lewat WhatsApp (alur 3).
 */
class SalinTautanAktivasiWali
{
    public function __construct(private BuatTautanAktivasi $buatTautan, private CatatLog $catat, private PeriksaAkunWali $periksa) {}

    /**
     * Membuat tautan baru (tautan lama, termasuk yang sudah terkirim lewat email, batal) dan mengembalikan alamatnya.
     * Hanya untuk akun Belum aktif. Dicatat di log tanpa menyimpan tautannya.
     */
    public function handle(Akun $pelaku, Akun $wali): string
    {
        Gate::forUser($pelaku)->authorize('akun_wali.kelola');

        return DB::transaction(function () use ($pelaku, $wali): string {
            $wali = Akun::query()->with('peran')->lockForUpdate()->findOrFail($wali->id);
            $this->periksa->handle($wali);

            $url = $this->buatTautan->handle($wali);

            $this->catat->handle(
                AksiLog::TautanAktivasiSalin,
                "membuat tautan aktivasi untuk disalin untuk akun {$wali->nama}",
                $wali,
                dataTambahan: ['jenis' => JenisToken::Aktivasi->value],
                pelaku: $pelaku,
            );

            return $url;
        });
    }
}
