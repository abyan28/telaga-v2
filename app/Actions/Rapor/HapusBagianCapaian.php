<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Rapor\BagianCapaian;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus bagian capaian yang sudah tidak punya butir (alur 9, Butir capaian dan daftar isian). Butir dihapus atau
 * dinonaktifkan lebih dulu. Setelah dihapus, kode bagian yang tersisa dirapikan menjadi A, B, C, dan seterusnya
 * menurut urutannya.
 */
class HapusBagianCapaian
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus bagian lalu merapikan kode dan urutan bagian lain di tahun ajaran yang sama.
     *
     * @throws ValidationException jika bagian masih punya butir atau tahun ajarannya Selesai
     */
    public function handle(Akun $pelaku, BagianCapaian $bagian): void
    {
        Gate::forUser($pelaku)->authorize('rapor.atur');

        DB::transaction(function () use ($pelaku, $bagian): void {
            $bagian = BagianCapaian::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($bagian->id);

            if ($bagian->tahunAjaran->terkunci()) {
                throw ValidationException::withMessages(['bagian_capaian_id' => "Tahun ajaran {$bagian->tahunAjaran->nama} sudah Selesai dan datanya dikunci."]);
            }

            if ($bagian->butir()->exists()) {
                throw ValidationException::withMessages(['bagian_capaian_id' => "Bagian {$bagian->kode} masih punya butir. Hapus butirnya lebih dulu (butir yang sudah dinilai tidak dapat dihapus)."]);
            }

            $this->catat->handle(AksiLog::BagianCapaianHapus, "menghapus bagian {$bagian->kode} rapor {$bagian->tahunAjaran->nama}", $bagian, nilaiLama: ['kode' => $bagian->kode, 'nama' => $bagian->nama], pelaku: $pelaku);
            $tahunId = $bagian->tahun_ajaran_id;
            $bagian->delete();

            $this->rapikan($tahunId);
        });
    }

    /**
     * Memberi kode huruf berurutan menurut urutan. Kode sementara dipakai dulu karena kode harus unik per tahun.
     */
    private function rapikan(int $tahunId): void
    {
        $sisa = BagianCapaian::query()->where('tahun_ajaran_id', $tahunId)->orderBy('urutan')->orderBy('id')->get();

        foreach ($sisa as $nomor => $bagian) {
            $bagian->update(['kode' => chr(33 + $nomor)]);
        }

        foreach ($sisa as $nomor => $bagian) {
            $bagian->update(['kode' => chr(ord('A') + $nomor), 'urutan' => $nomor + 1]);
        }
    }
}
