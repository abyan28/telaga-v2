<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Rapor\BagianCapaian;
use App\Models\Rapor\ButirCapaian;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah butir capaian rapor, termasuk menonaktifkannya (alur 9, db butir_capaian). Butir tidak
 * dihapus di sini: butir yang sudah dinilai tidak boleh hilang, dan pemeriksaan "sudah dinilai" ada di Task 7.3.
 */
class SimpanButirCapaian
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan butir. Butir baru wajib membawa `bagian_capaian_id` (bagian tidak dapat dipindah). Urutan kosong
     * berarti ditaruh di akhir bagian. Tahun ajaran yang Selesai tidak dapat diubah.
     *
     * @param  array<string, mixed>  $data  kunci: bagian_capaian_id (butir baru), teks, urutan, aktif
     */
    public function handle(Akun $pelaku, array $data, ?ButirCapaian $butir = null): ButirCapaian
    {
        Gate::forUser($pelaku)->authorize('rapor.atur');

        $isian = Validator::make($data, [
            'bagian_capaian_id' => [$butir === null ? 'required' : 'nullable', 'integer', 'exists:bagian_capaian,id'],
            'teks' => ['required', 'string', 'max:1000'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'aktif' => ['boolean'],
        ], [], ['bagian_capaian_id' => 'Bagian', 'teks' => 'Teks butir', 'urutan' => 'Urutan'])->validate();

        return DB::transaction(function () use ($pelaku, $isian, $butir): ButirCapaian {
            if ($butir !== null) {
                $butir = ButirCapaian::query()->lockForUpdate()->findOrFail($butir->id);
                $bagian = $butir->bagian()->with('tahunAjaran')->firstOrFail();
            } else {
                $bagian = BagianCapaian::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($isian['bagian_capaian_id']);
            }

            if ($bagian->tahunAjaran->terkunci()) {
                throw ValidationException::withMessages(['teks' => "Tahun ajaran {$bagian->tahunAjaran->nama} sudah Selesai dan datanya dikunci."]);
            }

            $kolom = [
                'teks' => trim($isian['teks']),
                'urutan' => (int) ($isian['urutan'] ?? 0) ?: ($butir !== null ? $butir->urutan : ((int) ButirCapaian::query()->where('bagian_capaian_id', $bagian->id)->max('urutan') + 1)),
                'aktif' => (bool) ($isian['aktif'] ?? true),
            ];

            if ($butir === null) {
                $butir = ButirCapaian::query()->create($kolom + ['bagian_capaian_id' => $bagian->id]);
                $this->catat->handle(AksiLog::TemplateRaporSimpan, "menambah butir capaian bagian {$bagian->kode} rapor {$bagian->tahunAjaran->nama}", $butir, nilaiBaru: $kolom, pelaku: $pelaku);

                return $butir;
            }

            $lama = ['teks' => $butir->teks, 'urutan' => $butir->urutan, 'aktif' => $butir->aktif];
            $butir->update($kolom);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, ['teks' => $butir->teks, 'urutan' => $butir->urutan, 'aktif' => $butir->aktif]);

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::TemplateRaporSimpan, "mengubah butir capaian bagian {$bagian->kode} rapor {$bagian->tahunAjaran->nama}", $butir, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $butir;
        });
    }
}
