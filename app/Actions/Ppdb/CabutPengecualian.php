<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Mencabut pengecualian syarat pembayaran selama murid masih Calon (spec 4.5), dengan alasan dan log.
 */
class CabutPengecualian
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Mengosongkan kolom pengecualian.
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran, ?string $alasan): Pendaftaran
    {
        Gate::forUser($pelaku)->authorize('ppdb.nis');

        $isian = Validator::make(['alasan' => $alasan], ['alasan' => ['required', 'string', 'max:255']], [
            'alasan.required' => 'Alasan pencabutan wajib diisi.',
        ], ['alasan' => 'Alasan'])->validate();

        return DB::transaction(function () use ($pelaku, $pendaftaran, $isian): Pendaftaran {
            $pendaftaran = Pendaftaran::query()->with('murid')->lockForUpdate()->findOrFail($pendaftaran->id);

            if (! BeriPengecualian::calon($pendaftaran) || $pendaftaran->dikecualikan_pada === null) {
                throw ValidationException::withMessages(['alasan' => 'Dispensasi hanya dapat dicabut dari Calon yang sedang mendapat dispensasi.']);
            }

            $lama = $pendaftaran->alasan_pengecualian;
            $pendaftaran->forceFill(['dikecualikan_pada' => null, 'dikecualikan_oleh_id' => null, 'alasan_pengecualian' => null])->save();

            $this->catat->handle(
                AksiLog::PpdbCabutPengecualian,
                "mencabut dispensasi syarat pembayaran {$pendaftaran->label()}",
                $pendaftaran,
                nilaiLama: ['alasan_pengecualian' => $lama],
                nilaiBaru: ['alasan' => trim((string) $isian['alasan'])],
                pelaku: $pelaku,
            );

            return $pendaftaran;
        });
    }
}
