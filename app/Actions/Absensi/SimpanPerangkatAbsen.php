<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Absensi\PerangkatAbsen;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah perangkat absensi kartu NFC, termasuk menonaktifkannya (alur 10). Izin `absensi_pegawai.atur`.
 * Akun yang dipilih harus akun khusus: aktif, bukan pegawai, tidak wajib absen, dan hanya berperan yang memegang izin
 * layar absen kartu saja. Perangkat tidak dihapus, hanya dinonaktifkan.
 */
class SimpanPerangkatAbsen
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan perangkat dari isian `nama`, `akun_id`, `titik_absen_id`, dan `aktif`.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?PerangkatAbsen $perangkat = null): PerangkatAbsen
    {
        Gate::forUser($pelaku)->authorize('absensi_pegawai.atur');

        $data['nama'] = trim((string) ($data['nama'] ?? ''));
        $isian = Validator::make($data, [
            'nama' => ['required', 'string', 'max:100', Rule::unique('perangkat_absen', 'nama')->ignore($perangkat?->id)],
            'akun_id' => ['required', 'integer', Rule::exists('akun', 'id'), Rule::unique('perangkat_absen', 'akun_id')->ignore($perangkat?->id)],
            'titik_absen_id' => ['required', 'integer', Rule::exists('titik_absen', 'id')],
            'aktif' => ['boolean'],
        ], [
            'akun_id.unique' => 'Akun ini sudah dipakai perangkat lain.',
            'akun_id.required' => 'Pilih akun perangkat.',
            'titik_absen_id.required' => 'Pilih titik lokasi.',
            'nama.unique' => 'Nama perangkat ini sudah dipakai.',
        ], ['nama' => 'Nama', 'akun_id' => 'Akun', 'titik_absen_id' => 'Titik lokasi'])->validate();

        $isian['aktif'] = (bool) ($isian['aktif'] ?? ($perangkat === null || $perangkat->aktif));

        return DB::transaction(function () use ($pelaku, $isian, $perangkat): PerangkatAbsen {
            $akun = Akun::query()->with('peran.barisIzin')->lockForUpdate()->findOrFail($isian['akun_id']);
            $this->periksaAkun($akun);

            $ringkas = fn (PerangkatAbsen $p): array => ['nama' => $p->nama, 'akun_id' => $p->akun_id, 'titik_absen_id' => $p->titik_absen_id, 'aktif' => $p->aktif];

            if ($perangkat === null) {
                $perangkat = PerangkatAbsen::query()->create($isian);
                $this->catat->handle(AksiLog::PerangkatAbsenSimpan, "menambah perangkat absensi {$perangkat->nama}", $perangkat, nilaiBaru: $ringkas($perangkat), pelaku: $pelaku);

                return $perangkat;
            }

            $perangkat = PerangkatAbsen::query()->lockForUpdate()->findOrFail($perangkat->id);
            $lama = $ringkas($perangkat);
            $perangkat->update($isian);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $ringkas($perangkat->refresh()));

            if ($nilaiBaru !== []) {
                $this->catat->handle(AksiLog::PerangkatAbsenSimpan, "mengubah perangkat absensi {$perangkat->nama}", $perangkat, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $perangkat;
        });
    }

    /**
     * Memastikan akun pantas menjadi akun perangkat: aktif, bukan pegawai, tidak wajib absen, dan perannya hanya
     * memegang izin layar absen kartu.
     */
    private function periksaAkun(Akun $akun): void
    {
        $alasan = match (true) {
            $akun->status !== Akun::STATUS_AKTIF => 'Akun perangkat harus berstatus Aktif.',
            $akun->pegawai()->exists() => 'Akun ini milik seorang pegawai. Akun perangkat harus akun khusus yang bukan milik pegawai.',
            (bool) $akun->wajib_absen => 'Akun ini ditandai wajib absen. Akun perangkat harus akun khusus yang bukan milik pegawai.',
            PerangkatAbsen::izinMelebihiLayarKartu($akun->peran->load('barisIzin')) => 'Peran akun perangkat hanya boleh memegang izin memakai layar absen kartu, tanpa izin lain. Buat peran khusus di halaman Peran, lalu berikan ke akun ini.',
            default => null,
        };

        if ($alasan !== null) {
            throw ValidationException::withMessages(['akun_id' => $alasan]);
        }
    }
}
