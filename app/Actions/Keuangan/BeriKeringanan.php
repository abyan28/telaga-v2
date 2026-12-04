<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Keringanan (alur 6): mengubah nominal satu tagihan yang belum dibayar menjadi lebih kecil, setelah diputuskan
 * Kepala RA atau Operator. Alasan wajib, dan nilai lama serta nilai baru dicatat di log (spec 3.1 Keputusan 2).
 */
class BeriKeringanan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menurunkan nominal tagihan ke `$nominalBaru` (minimal Rp1, lebih kecil dari nominal sekarang).
     */
    public function handle(Akun $pelaku, Tagihan $tagihan, mixed $nominalBaru, ?string $alasan): Tagihan
    {
        Gate::forUser($pelaku)->authorize('tagihan.keringanan');

        $isian = Validator::make(['nominal' => $nominalBaru, 'alasan' => $alasan], [
            'nominal' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'nominal.min' => 'Nominal baru minimal Rp1. Untuk menghapus tagihan, batalkan tagihannya.',
            'alasan.required' => 'Alasan keringanan wajib diisi.',
        ], ['nominal' => 'Nominal baru', 'alasan' => 'Alasan'])->validate();

        $baru = (int) $isian['nominal'];

        return DB::transaction(function () use ($pelaku, $tagihan, $isian, $baru) {
            $tagihan = Tagihan::query()->with(['murid', 'pendaftaran'])->lockForUpdate()->findOrFail($tagihan->id);

            if ($tagihan->status !== StatusTagihan::BelumDibayar) {
                throw ValidationException::withMessages(['nominal' => "Tagihan {$tagihan->nama} berstatus {$tagihan->status->label()}. Keringanan hanya untuk tagihan yang belum dibayar."]);
            }

            if ($baru >= $tagihan->nominal) {
                throw ValidationException::withMessages(['nominal' => 'Nominal baru harus lebih kecil dari '.Rupiah::format($tagihan->nominal).'.']);
            }

            $lama = $tagihan->nominal;
            $tagihan->update(['nominal' => $baru]);

            $this->catat->handle(
                AksiLog::TagihanKeringanan,
                "mengubah nominal tagihan {$tagihan->nama} {$tagihan->namaAnak()} dari ".Rupiah::format($lama).' menjadi '.Rupiah::format($baru),
                $tagihan,
                nilaiLama: ['nominal' => $lama],
                nilaiBaru: ['nominal' => $baru],
                dataTambahan: ['alasan' => trim((string) $isian['alasan'])],
                pelaku: $pelaku,
            );

            return $tagihan;
        });
    }
}
