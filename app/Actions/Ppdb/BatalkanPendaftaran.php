<?php

namespace App\Actions\Ppdb;

use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan pendaftaran yang belum diterima (alur 5; spec 4.3): pengunduran diri sebelum diterima, atau biaya
 * pendaftaran yang lewat batas bayar. Pembatalan setelah diterima adalah pengunduran diri (Task 4.5).
 */
class BatalkanPendaftaran
{
    public function __construct(private TolakPendaftaran $tolak) {}

    /**
     * Mengubah status menjadi Dibatalkan dengan alasan. Boleh oleh pemegang `ppdb.terima` atau `ppdb.pengunduran_diri`.
     *
     * @throws ValidationException
     * @throws AuthorizationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran, ?string $alasan): Pendaftaran
    {
        if (! $pelaku->can('ppdb.terima') && ! $pelaku->can('ppdb.pengunduran_diri')) {
            throw new AuthorizationException;
        }

        return $this->tolak->akhiri($pelaku, $pendaftaran, $alasan, StatusPendaftaran::Dibatalkan, self::bolehDibatalkan($pendaftaran->jenis));
    }

    /**
     * Status yang boleh dibatalkan: belum diterima. Draf hanya untuk peralihan, yang sudah menahan kursi; draf PPDB
     * masih milik wali dan dihapusnya sendiri.
     *
     * @return list<StatusPendaftaran>
     */
    public static function bolehDibatalkan(JenisPendaftaran $jenis): array
    {
        $status = [StatusPendaftaran::Dikirim, StatusPendaftaran::PerluPerbaikan, StatusPendaftaran::DaftarTunggu];

        return $jenis === JenisPendaftaran::Peralihan ? [StatusPendaftaran::Draf, ...$status] : $status;
    }
}
