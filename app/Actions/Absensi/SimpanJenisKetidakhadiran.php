<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Menambah atau mengubah jenis ketidakhadiran (alur 10). Izin `absensi_pegawai.atur`.
 */
class SimpanJenisKetidakhadiran
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan jenis dari isian `nama`, `batas_hari_tanpa_bukti`, `urutan`, dan `aktif`.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?JenisKetidakhadiran $jenis = null): JenisKetidakhadiran
    {
        Gate::forUser($pelaku)->authorize('absensi_pegawai.atur');

        $data['nama'] = trim((string) ($data['nama'] ?? ''));
        $isian = Validator::make($data, [
            'nama' => ['required', 'string', 'max:50', Rule::unique('jenis_ketidakhadiran', 'nama')->ignore($jenis?->id)],
            'batas_hari_tanpa_bukti' => ['nullable', 'integer', 'between:0,255'],
            'urutan' => ['required', 'integer', 'between:1,255'],
            'aktif' => ['boolean'],
        ], ['nama.unique' => 'Nama jenis ini sudah dipakai.'], ['nama' => 'Nama', 'batas_hari_tanpa_bukti' => 'Batas hari', 'urutan' => 'Urutan'])->validate();

        $kolom = [
            'nama' => $isian['nama'],
            'batas_hari_tanpa_bukti' => isset($isian['batas_hari_tanpa_bukti']) ? (int) $isian['batas_hari_tanpa_bukti'] : null,
            'urutan' => (int) $isian['urutan'],
            'aktif' => (bool) ($isian['aktif'] ?? ($jenis === null || $jenis->aktif)),
        ];

        return DB::transaction(function () use ($pelaku, $kolom, $jenis): JenisKetidakhadiran {
            if ($jenis === null) {
                $jenis = JenisKetidakhadiran::query()->create($kolom);
                $this->catat->handle(AksiLog::JenisKetidakhadiranSimpan, "menambah jenis ketidakhadiran {$jenis->nama}", $jenis, nilaiBaru: $kolom, pelaku: $pelaku);

                return $jenis;
            }

            $jenis = JenisKetidakhadiran::query()->lockForUpdate()->findOrFail($jenis->id);
            $lama = $jenis->only(array_keys($kolom));
            $jenis->update($kolom);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $jenis->only(array_keys($kolom)));

            if ($nilaiBaru !== []) {
                $this->catat->handle(AksiLog::JenisKetidakhadiranSimpan, "mengubah jenis ketidakhadiran {$jenis->nama}", $jenis, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $jenis;
        });
    }
}
