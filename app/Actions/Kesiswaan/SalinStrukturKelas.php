<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menyalin struktur kelas (nama dan tingkat) dari satu tahun ajaran ke tahun lain, tanpa murid dan guru (alur 4).
 */
class SalinStrukturKelas
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyalin kelas dari tahun sumber ke tahun tujuan. Kelas yang namanya sudah ada di tahun tujuan dilewati.
     * Mengembalikan jumlah kelas yang tersalin.
     */
    public function handle(Akun $pelaku, TahunAjaran $sumber, TahunAjaran $tujuan): int
    {
        Gate::forUser($pelaku)->authorize('akademik.kelola');

        if ($sumber->is($tujuan)) {
            throw ValidationException::withMessages(['tahun_ajaran_id' => 'Tahun ajaran sumber dan tujuan harus berbeda.']);
        }

        if ($tujuan->terkunci()) {
            throw ValidationException::withMessages(['tahun_ajaran_id' => "Tahun ajaran {$tujuan->nama} sudah Selesai dan datanya dikunci."]);
        }

        return DB::transaction(function () use ($pelaku, $sumber, $tujuan) {
            $sudahAda = Kelas::query()->where('tahun_ajaran_id', $tujuan->id)->pluck('nama')->all();
            $kelompok = (string) Str::uuid();
            $jumlah = 0;

            foreach (Kelas::query()->where('tahun_ajaran_id', $sumber->id)->orderBy('id')->get() as $kelas) {
                if (in_array($kelas->nama, $sudahAda, true)) {
                    continue;
                }

                $baru = Kelas::query()->create([
                    'tahun_ajaran_id' => $tujuan->id,
                    'tingkat_id' => $kelas->tingkat_id,
                    'nama' => $kelas->nama,
                ]);

                $this->catat->handle(
                    AksiLog::Tambah,
                    "menyalin kelas {$baru->nama} dari tahun ajaran {$sumber->nama} ke {$tujuan->nama}",
                    $baru,
                    nilaiBaru: ['nama' => $baru->nama, 'tingkat_id' => $baru->tingkat_id, 'tahun_ajaran_id' => $tujuan->id],
                    pelaku: $pelaku,
                    kodeKelompok: $kelompok,
                );

                $jumlah++;
            }

            return $jumlah;
        });
    }
}
