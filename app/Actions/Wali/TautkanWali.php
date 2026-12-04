<?php

namespace App\Actions\Wali;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\KirimTautanAktivasiUlang;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Menautkan akun wali ke anak (alur 3, Wali dan anak): satu anak boleh punya beberapa wali, dan satu wali beberapa anak.
 * Peran Wali diberikan otomatis pada tautan pertama.
 */
class TautkanWali
{
    public function __construct(private CatatLog $catat, private KirimTautanAktivasiUlang $aktivasiUlang) {}

    /**
     * Menambah tautan jika belum ada (tidak ganda), memberi peran Wali jika belum punya, dan mencatatnya di log.
     * Wali yang nonaktif otomatis mendapat tautan aktivasi ulang, kecuali `$kirimAktivasiUlang` dimatikan
     * (dipakai BuatAkunWali, yang mengirimnya sendiri satu kali). `$kodeKelompok` menyatukan log satu tindakan massal.
     * Mengembalikan true jika tautannya baru.
     */
    public function handle(Akun $pelaku, Akun $wali, Murid $murid, bool $kirimAktivasiUlang = true, ?string $kodeKelompok = null): bool
    {
        Gate::forUser($pelaku)->authorize('akun_wali.kelola');

        return $this->tautkan($pelaku, $wali, $murid, $kirimAktivasiUlang, $kodeKelompok);
    }

    /**
     * Menautkan tanpa memeriksa izin `akun_wali.kelola`, untuk alur yang sudah memeriksa izinnya sendiri, misalnya
     * penerimaan PPDB yang menautkan akun pendaftar ke murid barunya (spec 4.3).
     */
    public function tautkan(?Akun $pelaku, Akun $wali, Murid $murid, bool $kirimAktivasiUlang = true, ?string $kodeKelompok = null): bool
    {
        return DB::transaction(function () use ($pelaku, $wali, $murid, $kirimAktivasiUlang, $kodeKelompok): bool {
            $wali = Akun::query()->with('peran')->lockForUpdate()->findOrFail($wali->id);
            $murid = Murid::query()->findOrFail($murid->id);

            if ($wali->anak()->whereKey($murid->id)->exists()) {
                return false;
            }

            $wali->anak()->attach($murid->id);

            $peranBaru = ! $wali->adalahWali();

            if ($peranBaru) {
                $wali->peran()->syncWithoutDetaching([Peran::bawaan(PeranBawaan::Wali)->id]);
                $wali->lupakanIzin();
            }

            $this->catat->handle(
                AksiLog::WaliTautkan,
                "menautkan {$wali->nama} ke anak {$murid->nama_lengkap}",
                $wali,
                nilaiBaru: ['murid_id' => $murid->id, 'murid' => $murid->nama_lengkap],
                dataTambahan: $peranBaru ? ['peran_wali_diberikan' => true] : null,
                pelaku: $pelaku,
                kodeKelompok: $kodeKelompok,
            );

            if ($kirimAktivasiUlang && $wali->nonaktifOtomatis()) {
                $this->aktivasiUlang->handle($wali);
            }

            return true;
        });
    }
}
