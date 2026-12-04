<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\StatusPendaftaranBerubah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Meminta wali memperbaiki formulir atau mengganti dokumen yang ditolak (alur 5 langkah 2; spec 4.3, Keputusan 1).
 * Dikirim menjadi Perlu perbaikan dengan catatan, lalu wali dikabari lewat satu email.
 */
class MintaPerbaikan
{
    public function __construct(private CatatLog $catat, private UbahStatusPendaftaran $ubahStatus, private KabariPendaftaran $kabari) {}

    /**
     * Mengubah status beserta catatan perbaikan. Dokumen yang ditolak ikut disebut di email.
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran, ?string $catatan): Pendaftaran
    {
        Gate::forUser($pelaku)->authorize('ppdb.terima');

        $isian = Validator::make(['catatan' => $catatan], ['catatan' => ['required', 'string', 'max:1000']], [
            'catatan.required' => 'Tulis yang perlu diperbaiki wali.',
        ], ['catatan' => 'Catatan'])->validate();

        return DB::transaction(function () use ($pelaku, $pendaftaran, $isian): Pendaftaran {
            $pendaftaran = Pendaftaran::query()->with('periode.tahunAjaran')->lockForUpdate()->findOrFail($pendaftaran->id);

            if ($pendaftaran->status !== StatusPendaftaran::Dikirim) {
                throw ValidationException::withMessages(['catatan' => "Perbaikan hanya diminta saat pendaftaran Dikirim. Status sekarang {$pendaftaran->status->label()}."]);
            }

            $catatan = trim((string) $isian['catatan']);
            $this->ubahStatus->handle($pendaftaran, StatusPendaftaran::PerluPerbaikan, $pelaku, $catatan);

            $this->catat->handle(
                AksiLog::PpdbMintaPerbaikan,
                "meminta perbaikan formulir {$pendaftaran->label()}",
                $pendaftaran,
                nilaiLama: ['status' => StatusPendaftaran::Dikirim->value],
                nilaiBaru: ['status' => StatusPendaftaran::PerluPerbaikan->value, 'catatan' => $catatan],
                pelaku: $pelaku,
            );

            $ditolak = $pendaftaran->dokumen()->with('jenisDokumen')->where('status', StatusDokumen::Ditolak)->get()
                ->map(fn ($d): string => $d->jenisDokumen->nama.($d->catatan ? " ({$d->catatan})" : ''))
                ->implode(', ');

            $this->kabari->wali($pendaftaran, StatusPendaftaranBerubah::PERLU_PERBAIKAN, $catatan, $ditolak === '' ? [] : ["Dokumen yang perlu diganti: {$ditolak}."]);

            return $pendaftaran;
        });
    }
}
