<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Rapor\BagianHafalan;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus bagian hafalan yang sudah tidak punya butir, lalu merapikan kode bagian lain di kelompok dan tahun yang sama.
 */
class HapusBagianHafalan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus bagian dan mencatatnya.
     *
     * @throws ValidationException jika bagian masih punya butir atau tahun ajarannya Selesai
     */
    public function handle(Akun $pelaku, BagianHafalan $bagian): void
    {
        Gate::forUser($pelaku)->authorize('rapor.atur');

        DB::transaction(function () use ($pelaku, $bagian): void {
            $bagian = BagianHafalan::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($bagian->id);

            if ($bagian->tahunAjaran->terkunci()) {
                throw ValidationException::withMessages(['bagian_hafalan_id' => "Tahun ajaran {$bagian->tahunAjaran->nama} sudah Selesai dan datanya dikunci."]);
            }

            if ($bagian->butir()->exists()) {
                throw ValidationException::withMessages(['bagian_hafalan_id' => "Bagian {$bagian->kode} masih punya butir. Hapus butirnya lebih dulu (butir yang sudah dinilai tidak dapat dihapus)."]);
            }

            $this->catat->handle(AksiLog::ButirHafalanHapus, "menghapus bagian hafalan {$bagian->kode} {$bagian->tahunAjaran->nama}", $bagian, nilaiLama: ['kode' => $bagian->kode, 'nama' => $bagian->nama], pelaku: $pelaku);
            $sisa = BagianHafalan::query()->where('tahun_ajaran_id', $bagian->tahun_ajaran_id)->where('tingkat_id', $bagian->tingkat_id)
                ->whereKeyNot($bagian->id)->orderBy('urutan')->orderBy('id')->get();
            $bagian->delete();

            foreach ($sisa as $nomor => $lain) {
                $lain->update(['kode' => chr(ord('A') + $nomor), 'urutan' => $nomor + 1]);
            }
        });
    }
}
