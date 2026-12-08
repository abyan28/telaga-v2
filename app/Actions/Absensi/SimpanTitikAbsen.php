<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Absensi\TitikAbsen;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Menambah atau mengubah titik lokasi absen (alur 10). Izin `absensi_pegawai.atur`.
 */
class SimpanTitikAbsen
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan titik dari isian `nama`, `lintang`, `bujur`, `radius`, dan `aktif`.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?TitikAbsen $titik = null): TitikAbsen
    {
        Gate::forUser($pelaku)->authorize('absensi_pegawai.atur');

        $data['nama'] = trim((string) ($data['nama'] ?? ''));
        $isian = Validator::make($data, [
            'nama' => ['required', 'string', 'max:100', Rule::unique('titik_absen', 'nama')->ignore($titik?->id)],
            'lintang' => ['required', 'numeric', 'between:-90,90'],
            'bujur' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['required', 'integer', 'between:5,1000'],
            'aktif' => ['boolean'],
        ], [
            'nama.unique' => 'Nama titik ini sudah dipakai.',
            'radius.between' => 'Radius antara 5 dan 1.000 meter.',
        ], ['nama' => 'Nama', 'lintang' => 'Lintang', 'bujur' => 'Bujur', 'radius' => 'Radius'])->validate();

        $isian['aktif'] = (bool) ($isian['aktif'] ?? ($titik === null || $titik->aktif));

        return DB::transaction(function () use ($pelaku, $isian, $titik): TitikAbsen {
            $ringkas = fn (TitikAbsen $t): array => ['nama' => $t->nama, 'lintang' => $t->lintang, 'bujur' => $t->bujur, 'radius' => $t->radius, 'aktif' => $t->aktif];

            if ($titik === null) {
                $titik = TitikAbsen::query()->create($isian);
                $this->catat->handle(AksiLog::TitikAbsenSimpan, "menambah titik absen {$titik->nama}", $titik, nilaiBaru: $ringkas($titik), pelaku: $pelaku);

                return $titik;
            }

            $titik = TitikAbsen::query()->lockForUpdate()->findOrFail($titik->id);
            $lama = $ringkas($titik);
            $titik->update($isian);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $ringkas($titik->refresh()));

            if ($nilaiBaru !== []) {
                $this->catat->handle(AksiLog::TitikAbsenSimpan, "mengubah titik absen {$titik->nama}", $titik, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $titik;
        });
    }
}
