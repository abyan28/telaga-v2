<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah kelas (alur 4): nama dan tingkat. Kelas terikat pada satu tahun ajaran
 * yang tidak dapat diganti setelah dibuat.
 */
class SimpanKelas
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan kelas dari isian (kunci: tahun_ajaran_id, tingkat_id, nama).
     * Pada perubahan, `tahun_ajaran_id` diabaikan. Tahun ajaran yang Selesai mengunci kelasnya.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?Kelas $kelas = null): Kelas
    {
        Gate::forUser($pelaku)->authorize('akademik.kelola');

        $tahun = $kelas->tahunAjaran ?? TahunAjaran::query()->find($data['tahun_ajaran_id'] ?? null);

        if ($tahun === null) {
            throw ValidationException::withMessages(['tahun_ajaran_id' => 'Pilih tahun ajaran.']);
        }

        if ($tahun->terkunci()) {
            throw ValidationException::withMessages(['tahun_ajaran_id' => "Tahun ajaran {$tahun->nama} sudah Selesai dan datanya dikunci."]);
        }

        $isian = Validator::make($data, [
            'tingkat_id' => ['required', 'integer', Rule::exists('tingkat', 'id')],
            'nama' => [
                'required', 'string', 'max:50',
                Rule::unique('kelas', 'nama')->where('tahun_ajaran_id', $tahun->id)->ignore($kelas?->id),
            ],
        ], [
            'nama.unique' => "Nama kelas sudah dipakai di tahun ajaran {$tahun->nama}.",
        ], [
            'tingkat_id' => 'Tingkat',
            'nama' => 'Nama kelas',
        ])->validate();

        $isian['nama'] = trim($isian['nama']);

        return DB::transaction(function () use ($pelaku, $tahun, $isian, $kelas) {
            if ($kelas === null) {
                $kelas = Kelas::query()->create([
                    'tahun_ajaran_id' => $tahun->id,
                    'tingkat_id' => $isian['tingkat_id'],
                    'nama' => $isian['nama'],
                ]);

                $this->catat->handle(
                    AksiLog::Tambah,
                    "menambah kelas {$kelas->nama} di tahun ajaran {$tahun->nama}",
                    $kelas,
                    nilaiBaru: ['nama' => $kelas->nama, 'tingkat_id' => $kelas->tingkat_id],
                    pelaku: $pelaku,
                );

                return $kelas;
            }

            $lama = $kelas->only(['nama', 'tingkat_id']);
            $kelas->update(['nama' => $isian['nama'], 'tingkat_id' => $isian['tingkat_id']]);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $kelas->only(['nama', 'tingkat_id']));

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::Ubah, "mengubah kelas {$kelas->nama} di tahun ajaran {$tahun->nama}", $kelas, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $kelas;
        });
    }
}
