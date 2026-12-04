<?php

namespace App\Actions\Ppdb;

use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\RiwayatPendaftaran;
use App\Models\Sistem\Akun;

/**
 * Mengubah status pendaftaran sekaligus menulis riwayatnya (alur 5, Status pendaftaran; db riwayat_pendaftaran).
 * Dipanggil di dalam transaksi pemanggil setelah baris pendaftaran dikunci dan izinnya diperiksa.
 */
class UbahStatusPendaftaran
{
    /**
     * Menyimpan status baru beserta kolom lain yang ikut berubah, lalu mencatat riwayat dengan catatan jika ada.
     *
     * @param  array<string, mixed>  $kolomLain
     */
    public function handle(Pendaftaran $pendaftaran, StatusPendaftaran $baru, ?Akun $pelaku, ?string $catatan = null, array $kolomLain = []): void
    {
        $lama = $pendaftaran->status;

        $pendaftaran->forceFill([...$kolomLain, 'status' => $baru])->save();

        RiwayatPendaftaran::query()->create([
            'pendaftaran_id' => $pendaftaran->id,
            'status_lama' => $lama,
            'status_baru' => $baru,
            'catatan' => $catatan,
            'oleh_id' => $pelaku?->id,
        ]);
    }

    /**
     * Status sebelum keputusan terakhir (Ditolak atau Dibatalkan), dibaca dari riwayat. Dipakai Buka Kembali.
     */
    public static function sebelumKeputusan(Pendaftaran $pendaftaran): ?StatusPendaftaran
    {
        $riwayat = RiwayatPendaftaran::query()
            ->where('pendaftaran_id', $pendaftaran->id)
            ->where('status_baru', $pendaftaran->status)
            ->latest('id')
            ->first();

        return $riwayat?->status_lama;
    }
}
