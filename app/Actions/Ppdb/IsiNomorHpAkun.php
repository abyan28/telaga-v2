<?php

namespace App\Actions\Ppdb;

use App\Actions\Kesiswaan\AturanIsianMurid;
use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;

/**
 * Nomor HP akun pendaftar diambil dari formulir PPDB (Task 12.24): ibu lebih dulu karena sekolah umumnya
 * berkomunikasi dengan ibu, lalu ayah, lalu wali. Akun calon wali mengikuti formulir yang terakhir dikirim atau
 * dibetulkan. Akun yang sudah berperan atau milik pegawai hanya diisi bila nomornya masih kosong, karena datanya
 * diurus sekolah.
 */
class IsiNomorHpAkun
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Mengisi nomor HP akun pendaftaran ini. Dipanggil di dalam transaksi pengiriman atau pembetulan.
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran): void
    {
        $nomor = self::dariFormulir(AturanFormulirPpdb::isianDari($pendaftaran));
        $akun = Akun::query()->lockForUpdate()->findOrFail($pendaftaran->akun_id);

        if ($nomor === null || $akun->no_hp === $nomor) {
            return;
        }

        $ikutiFormulir = blank($akun->no_hp) || ($akun->peran()->doesntExist() && $akun->pegawai()->doesntExist());

        if (! $ikutiFormulir) {
            return;
        }

        $lama = $akun->no_hp;
        $akun->fill(['no_hp' => $nomor])->save();
        $this->catat->handle(AksiLog::Ubah, "mengisi nomor HP akun {$akun->nama} dari formulir PPDB", $akun, nilaiLama: ['no_hp' => $lama], nilaiBaru: ['no_hp' => $nomor], pelaku: $pelaku);
    }

    /**
     * Nomor HP pertama yang berlaku di formulir: ibu yang masih hidup, ayah yang masih hidup, lalu wali.
     *
     * @param  array<string, mixed>  $isian
     */
    private static function dariFormulir(array $isian): ?string
    {
        foreach (['ibu', 'ayah'] as $orangTua) {
            if (($isian["{$orangTua}_status"] ?? null) === StatusOrangTua::Hidup->value && filled($isian["{$orangTua}_no_hp"] ?? null)) {
                return (string) $isian["{$orangTua}_no_hp"];
            }
        }

        return AturanIsianMurid::perluWali($isian) && filled($isian['wali_no_hp'] ?? null) ? (string) $isian['wali_no_hp'] : null;
    }
}
