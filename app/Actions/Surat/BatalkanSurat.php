<?php

namespace App\Actions\Surat;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Enums\Surat\StatusSurat;
use App\Models\Sistem\Akun;
use App\Models\Surat\Surat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan surat yang sudah terbit dengan alasan (alur 11). Nomornya tidak dipakai lagi. Izin `surat.kelola`.
 */
class BatalkanSurat
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Membatalkan satu surat.
     */
    public function handle(Akun $pelaku, Surat $surat, string $alasan): Surat
    {
        Gate::forUser($pelaku)->authorize('surat.kelola');

        $alasan = trim($alasan);
        Validator::make(['alasan' => $alasan], ['alasan' => ['required', 'string', 'max:255']], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
        ], ['alasan' => 'Alasan'])->validate();

        return DB::transaction(function () use ($pelaku, $surat, $alasan): Surat {
            $surat = Surat::query()->lockForUpdate()->findOrFail($surat->id);

            if ($surat->status !== StatusSurat::Terbit) {
                throw ValidationException::withMessages(['status' => 'Hanya surat yang sudah terbit yang dapat dibatalkan.']);
            }

            $surat->update(['status' => StatusSurat::Dibatalkan, 'alasan_batal' => $alasan, 'dibatalkan_oleh_id' => $pelaku->id, 'dibatalkan_pada' => now()]);
            $this->catat->handle(AksiLog::SuratBatal, "membatalkan surat {$surat->nomor}", $surat, nilaiBaru: ['alasan' => $alasan], pelaku: $pelaku);

            return $surat;
        });
    }
}
