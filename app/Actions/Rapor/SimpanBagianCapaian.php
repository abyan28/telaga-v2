<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Rapor\BagianCapaian;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah nama dan kalimat capaian umum bagian A, B, atau C rapor (alur 9). Bagian tidak ditambah atau dihapus.
 */
class SimpanBagianCapaian
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan nama dan kalimat capaian umum. Tahun ajaran yang Selesai tidak dapat diubah.
     *
     * @param  array<string, mixed>  $data  kunci: nama, kalimat_capaian_umum
     */
    public function handle(Akun $pelaku, BagianCapaian $bagian, array $data): BagianCapaian
    {
        Gate::forUser($pelaku)->authorize('rapor.atur');

        $isian = Validator::make($data, [
            'nama' => ['required', 'string', 'max:150'],
            'kalimat_capaian_umum' => ['required', 'string', 'max:2000'],
        ], [], ['nama' => 'Nama bagian', 'kalimat_capaian_umum' => 'Kalimat capaian umum'])->validate();

        return DB::transaction(function () use ($pelaku, $bagian, $isian): BagianCapaian {
            $bagian = BagianCapaian::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($bagian->id);

            if ($bagian->tahunAjaran->terkunci()) {
                throw ValidationException::withMessages(['nama' => "Tahun ajaran {$bagian->tahunAjaran->nama} sudah Selesai dan datanya dikunci."]);
            }

            $lama = ['nama' => $bagian->nama, 'kalimat_capaian_umum' => $bagian->kalimat_capaian_umum];
            $bagian->update(['nama' => trim($isian['nama']), 'kalimat_capaian_umum' => trim($isian['kalimat_capaian_umum'])]);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, ['nama' => $bagian->nama, 'kalimat_capaian_umum' => $bagian->kalimat_capaian_umum]);

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::TemplateRaporSimpan, "mengubah bagian {$bagian->kode} rapor {$bagian->tahunAjaran->nama}", $bagian, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $bagian;
        });
    }
}
