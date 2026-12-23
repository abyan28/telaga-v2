<?php

namespace App\Actions\Rapor;

use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Notifications\Rapor\RaporTerbit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Mengabari wali bahwa rapor anaknya sudah dapat dilihat, lewat notifikasi di sistem dan email (alur 9, Yang dilihat
 * wali; alur 12; spec 7.7). Aman diulang: rapor yang sudah dikabarkan ditandai `email_dikirim_pada`.
 */
class KabariRaporTerbit
{
    /**
     * Mengabari semua rapor yang sudah boleh dilihat wali dan belum dikabarkan, atau hanya yang idnya diberikan.
     * Anak tanpa akun wali tidak ditandai, sehingga dikabarkan setelah wali tertaut. Mengembalikan jumlah rapor yang
     * dikabarkan.
     *
     * @param  list<int>|null  $hanyaId
     */
    public function handle(?array $hanyaId = null): int
    {
        $id = Rapor::query()->dilihatWali()->whereNull('email_dikirim_pada')
            ->when($hanyaId !== null, fn ($kueri) => $kueri->whereKey($hanyaId))
            ->pluck('id');

        return $id->filter(fn (int $satu): bool => $this->kabari($satu))->count();
    }

    /**
     * Mengabari satu rapor. Baris dikunci agar dua proses bersamaan tidak mengirim dua kali.
     */
    private function kabari(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $rapor = Rapor::query()->with(['murid.wali', 'semester.tahunAjaran'])->lockForUpdate()->find($id);

            if ($rapor === null || $rapor->email_dikirim_pada !== null) {
                return false;
            }

            $penerima = $rapor->murid->wali->filter(fn (Akun $akun): bool => in_array($akun->status, [Akun::STATUS_AKTIF, Akun::STATUS_BELUM_AKTIF], true));

            if ($penerima->isEmpty()) {
                return false;
            }

            $rapor->update(['email_dikirim_pada' => now()]);
            Notification::send($penerima, new RaporTerbit(
                $rapor->murid->slug,
                $rapor->murid->nama_lengkap,
                $rapor->semester->jenis->label().' '.$rapor->semester->tahunAjaran->nama,
                $rapor->versi,
                $rapor->jenis,
            ));

            return true;
        });
    }
}
