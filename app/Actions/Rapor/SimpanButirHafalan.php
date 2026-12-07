<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Rapor\BagianHafalan;
use App\Models\Rapor\ButirHafalan;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah butir hafalan, termasuk menonaktifkannya (alur 9, Rapor hafalan). Hanya pemegang `rapor.atur`.
 */
class SimpanButirHafalan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan butir. Butir baru wajib membawa bagiannya. Urutan kosong berarti di akhir bagian.
     *
     * @param  array<string, mixed>  $data  kunci: bagian_hafalan_id (butir baru), teks, urutan, aktif
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, array $data, ?ButirHafalan $butir = null): ButirHafalan
    {
        Gate::forUser($pelaku)->authorize('rapor.atur');

        $isian = Validator::make($data, [
            'bagian_hafalan_id' => [$butir === null ? 'required' : 'nullable', 'integer', 'exists:bagian_hafalan,id'],
            'teks' => ['required', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'aktif' => ['boolean'],
        ], [], ['bagian_hafalan_id' => 'Bagian', 'teks' => 'Teks butir', 'urutan' => 'Urutan'])->validate();

        return DB::transaction(function () use ($pelaku, $isian, $butir): ButirHafalan {
            if ($butir !== null) {
                $butir = ButirHafalan::query()->lockForUpdate()->findOrFail($butir->id);
            }

            $bagian = BagianHafalan::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($butir->bagian_hafalan_id ?? $isian['bagian_hafalan_id']);

            if ($bagian->tahunAjaran->terkunci()) {
                throw ValidationException::withMessages(['teks' => "Tahun ajaran {$bagian->tahunAjaran->nama} sudah Selesai dan datanya dikunci."]);
            }

            $kolom = [
                'teks' => trim($isian['teks']),
                'urutan' => (int) ($isian['urutan'] ?? 0) ?: ($butir !== null ? $butir->urutan : ((int) ButirHafalan::query()->where('bagian_hafalan_id', $bagian->id)->max('urutan') + 1)),
                'aktif' => (bool) ($isian['aktif'] ?? true),
            ];

            if ($butir === null) {
                $butir = ButirHafalan::query()->create($kolom + ['bagian_hafalan_id' => $bagian->id]);
                $this->catat->handle(AksiLog::ButirHafalanSimpan, "menambah butir hafalan bagian {$bagian->kode} {$bagian->tahunAjaran->nama}", $butir, nilaiBaru: $kolom, pelaku: $pelaku);

                return $butir;
            }

            $lama = ['teks' => $butir->teks, 'urutan' => $butir->urutan, 'aktif' => $butir->aktif];
            $butir->update($kolom);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, ['teks' => $butir->teks, 'urutan' => $butir->urutan, 'aktif' => $butir->aktif]);

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::ButirHafalanSimpan, "mengubah butir hafalan bagian {$bagian->kode} {$bagian->tahunAjaran->nama}", $butir, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $butir;
        });
    }
}
