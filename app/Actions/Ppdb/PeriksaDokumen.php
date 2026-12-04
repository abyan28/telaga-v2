<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\DokumenPendaftaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Menandai satu dokumen pendaftaran Diterima atau Ditolak (alur 5 langkah 1 dan 2; spec 4.3). Hanya saat pendaftaran
 * Dikirim dan biaya pendaftarannya Lunas. Setelah dokumen Diterima, penerimaan otomatis dicoba.
 */
class PeriksaDokumen
{
    public function __construct(private CatatLog $catat, private TerimaPendaftaran $terima) {}

    /**
     * Menyimpan hasil pemeriksaan, pemeriksa, dan waktunya. Catatan wajib jika Ditolak. Hasilnya true jika pendaftaran
     * menjadi Diterima karena dokumen ini.
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, DokumenPendaftaran $dokumen, string $status, ?string $catatan = null): bool
    {
        Gate::forUser($pelaku)->authorize('ppdb.terima');

        $isian = Validator::make(['status' => $status, 'catatan' => $catatan], [
            'status' => ['required', Rule::in([StatusDokumen::Diterima->value, StatusDokumen::Ditolak->value])],
            'catatan' => [Rule::requiredIf($status === StatusDokumen::Ditolak->value), 'nullable', 'string', 'max:255'],
        ], [
            'catatan.required' => 'Tulis alasan dokumen ditolak agar wali tahu yang harus diganti.',
        ], ['status' => 'Hasil', 'catatan' => 'Catatan'])->validate();

        $baru = StatusDokumen::from($isian['status']);

        return DB::transaction(function () use ($pelaku, $dokumen, $baru, $isian): bool {
            $pendaftaran = Pendaftaran::query()->with('periode.tahunAjaran')->lockForUpdate()->findOrFail($dokumen->pendaftaran_id);
            $dokumen = DokumenPendaftaran::query()->with('jenisDokumen')->lockForUpdate()->findOrFail($dokumen->id);

            if ($pendaftaran->status !== StatusPendaftaran::Dikirim) {
                throw ValidationException::withMessages(['status' => "Dokumen hanya diperiksa saat pendaftaran Dikirim. Status sekarang {$pendaftaran->status->label()}."]);
            }

            if (! $pendaftaran->biayaPendaftaranLunas()) {
                throw ValidationException::withMessages(['status' => 'Berkas diperiksa setelah biaya pendaftaran Lunas.']);
            }

            $lama = $dokumen->status;

            $dokumen->update([
                'status' => $baru,
                'catatan' => $baru === StatusDokumen::Ditolak ? trim((string) $isian['catatan']) : null,
                'diperiksa_oleh_id' => $pelaku->id,
                'diperiksa_pada' => now(),
            ]);

            $this->catat->handle(
                AksiLog::PpdbPeriksaDokumen,
                "menandai dokumen {$dokumen->jenisDokumen->nama} {$pendaftaran->label()} {$baru->label()}",
                $pendaftaran,
                nilaiLama: ['dokumen' => $dokumen->jenisDokumen->nama, 'status' => $lama->value],
                nilaiBaru: ['dokumen' => $dokumen->jenisDokumen->nama, 'status' => $baru->value, 'catatan' => $dokumen->catatan],
                pelaku: $pelaku,
            );

            return $baru === StatusDokumen::Diterima && $this->terima->coba($pelaku, $pendaftaran);
        });
    }
}
