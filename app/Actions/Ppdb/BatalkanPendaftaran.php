<?php

namespace App\Actions\Ppdb;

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

        return $this->tolak->akhiri($pelaku, $pendaftaran, $alasan, StatusPendaftaran::Dibatalkan, self::bolehDibatalkan($pendaftaran));
    }

    /**
     * Status yang boleh dibatalkan: belum diterima. Draf hanya untuk pendaftaran yang dibuat sekolah (peralihan,
     * pindahan, atau PPDB atas nama wali, spec 4.4); draf PPDB milik wali dihapusnya sendiri.
     *
     * @return list<StatusPendaftaran>
     */
    public static function bolehDibatalkan(Pendaftaran $pendaftaran): array
    {
        $status = [StatusPendaftaran::Dikirim, StatusPendaftaran::PerluPerbaikan, StatusPendaftaran::DaftarTunggu];

        return $pendaftaran->dibuatSekolah() ? [StatusPendaftaran::Draf, ...$status] : $status;
    }
}
