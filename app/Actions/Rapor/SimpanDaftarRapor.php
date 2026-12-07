<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Rapor\JenisDaftarRapor;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Rapor\DaftarRapor;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah aspek Panca Cinta, predikat Panca Cinta, atau dimensi profil lulusan, termasuk
 * menonaktifkannya (alur 9, db daftar_rapor). Nama unik per jenis per tahun ajaran.
 */
class SimpanDaftarRapor
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan isian daftar. Isian baru wajib membawa `tahun_ajaran_id` dan `jenis`, yang tidak dapat diubah kemudian.
     * Urutan kosong berarti ditaruh di akhir daftarnya. Tahun ajaran yang Selesai tidak dapat diubah.
     *
     * @param  array<string, mixed>  $data  kunci: tahun_ajaran_id dan jenis (isian baru), nama, urutan, aktif
     */
    public function handle(Akun $pelaku, array $data, ?DaftarRapor $isi = null): DaftarRapor
    {
        Gate::forUser($pelaku)->authorize('rapor.atur');

        $tahunId = $isi !== null ? $isi->tahun_ajaran_id : ($data['tahun_ajaran_id'] ?? null);
        $jenis = $isi !== null ? $isi->jenis->value : ($data['jenis'] ?? null);

        $isian = Validator::make(
            $data + ['tahun_ajaran_id' => $tahunId, 'jenis' => $jenis],
            [
                'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
                'jenis' => ['required', Rule::enum(JenisDaftarRapor::class)],
                'nama' => [
                    'required', 'string', 'max:100',
                    Rule::unique('daftar_rapor', 'nama')->where(fn ($q) => $q->where('tahun_ajaran_id', $tahunId)->where('jenis', $jenis))->ignore($isi?->id),
                ],
                'urutan' => ['nullable', 'integer', 'min:1', 'max:255'],
                'aktif' => ['boolean'],
            ],
            ['nama.unique' => 'Nama itu sudah ada di daftar ini.'],
            ['nama' => 'Nama', 'urutan' => 'Urutan'],
        )->validate();

        return DB::transaction(function () use ($pelaku, $isian, $isi): DaftarRapor {
            $tahun = TahunAjaran::query()->lockForUpdate()->findOrFail($isi !== null ? $isi->tahun_ajaran_id : $isian['tahun_ajaran_id']);

            if ($tahun->terkunci()) {
                throw ValidationException::withMessages(['nama' => "Tahun ajaran {$tahun->nama} sudah Selesai dan datanya dikunci."]);
            }

            $jenis = JenisDaftarRapor::from($isi !== null ? $isi->jenis->value : $isian['jenis']);
            $kolom = [
                'nama' => trim($isian['nama']),
                'urutan' => (int) ($isian['urutan'] ?? 0) ?: ($isi !== null ? $isi->urutan : ((int) DaftarRapor::query()->where('tahun_ajaran_id', $tahun->id)->where('jenis', $jenis->value)->max('urutan') + 1)),
                'aktif' => (bool) ($isian['aktif'] ?? true),
            ];

            if ($isi === null) {
                $isi = DaftarRapor::query()->create($kolom + ['tahun_ajaran_id' => $tahun->id, 'jenis' => $jenis]);
                $this->catat->handle(AksiLog::DaftarRaporSimpan, "menambah {$jenis->label()} {$isi->nama} rapor {$tahun->nama}", $isi, nilaiBaru: $kolom, pelaku: $pelaku);

                return $isi;
            }

            $isi = DaftarRapor::query()->lockForUpdate()->findOrFail($isi->id);
            $lama = ['nama' => $isi->nama, 'urutan' => $isi->urutan, 'aktif' => $isi->aktif];
            $isi->update($kolom);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, ['nama' => $isi->nama, 'urutan' => $isi->urutan, 'aktif' => $isi->aktif]);

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::DaftarRaporSimpan, "mengubah {$jenis->label()} {$isi->nama} rapor {$tahun->nama}", $isi, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $isi;
        });
    }
}
