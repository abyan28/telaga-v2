<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\AksiLog;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Notifications\Rapor\RaporDikembalikan;
use App\Support\Rapor\AturanRapor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kepala RA mengembalikan rapor yang Diajukan dengan catatan wajib (alur 9, Persetujuan dan penerbitan; spec 7.4).
 * Rapor menjadi Dikembalikan, dapat diubah guru lagi, dan wali kelas menerima notifikasi.
 */
class KembalikanRapor
{
    /** Panjang catatan terbanyak. */
    public const MAKS_CATATAN = 2000;

    public function __construct(private CatatLog $catat) {}

    /**
     * Mengembalikan satu rapor.
     *
     * @throws ValidationException jika catatan kosong, terlalu panjang, atau rapor tidak berstatus Diajukan
     */
    public function handle(Akun $pelaku, Rapor $rapor, ?string $catatan): Rapor
    {
        $catatan = trim((string) $catatan);

        if ($catatan === '') {
            throw ValidationException::withMessages(['catatan' => 'Catatan pengembalian wajib diisi.']);
        }

        if (mb_strlen($catatan) > self::MAKS_CATATAN) {
            throw ValidationException::withMessages(['catatan' => 'Catatan pengembalian tidak boleh lebih dari 2.000 karakter.']);
        }

        return DB::transaction(function () use ($pelaku, $rapor, $catatan): Rapor {
            $rapor = Rapor::query()->with(['kelas.tahunAjaran', 'semester', 'murid'])->lockForUpdate()->findOrFail($rapor->id);

            AturanRapor::periksaMenyetujui($pelaku, $rapor->kelas);

            if ($rapor->status !== StatusRapor::Diajukan) {
                throw ValidationException::withMessages(['rapor' => "Rapor berstatus {$rapor->status->label()} tidak dapat dikembalikan."]);
            }

            $rapor->update(['status' => StatusRapor::Dikembalikan, 'catatan_pengembalian' => $catatan]);
            $this->catat->handle(AksiLog::RaporKembalikan, "mengembalikan {$rapor->jenis->sebutan()} {$rapor->murid->nama_lengkap} kelas {$rapor->kelas->nama}", $rapor, nilaiLama: ['status' => StatusRapor::Diajukan->value], nilaiBaru: ['status' => StatusRapor::Dikembalikan->value, 'catatan_pengembalian' => $catatan], pelaku: $pelaku);

            $pengaju = $rapor->jenis === JenisRapor::Hafalan ? $rapor->kelas->guruQiraatiPada() : $rapor->kelas->waliKelasPada();

            if ($pengaju !== null && $pengaju->status === Akun::STATUS_AKTIF) {
                $pengaju->notify(new RaporDikembalikan($rapor->id, $rapor->murid->nama_lengkap, $catatan, $rapor->jenis));
            }

            return $rapor;
        });
    }
}
