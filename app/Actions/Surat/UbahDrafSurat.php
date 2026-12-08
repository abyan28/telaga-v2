<?php

namespace App\Actions\Surat;

use App\Enums\Surat\StatusSurat;
use App\Enums\Surat\UkuranKertas;
use App\Models\Sistem\Akun;
use App\Models\Surat\Surat;
use App\Support\Surat\HtmlSurat;
use App\Support\Surat\IsianSurat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah isi dan ukuran kertas surat yang masih Draf. Izin `surat.kelola`.
 */
class UbahDrafSurat
{
    /**
     * Menyimpan `isi` dan `ukuran_kertas`.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, Surat $surat, array $data): Surat
    {
        Gate::forUser($pelaku)->authorize('surat.kelola');

        $isian = Validator::make($data, [
            'isi' => ['required', 'string', 'max:100000'],
            'ukuran_kertas' => ['required', Rule::enum(UkuranKertas::class)],
        ], [
            'isi.required' => 'Isi surat wajib diisi.',
            'isi.max' => 'Isi surat terlalu panjang.',
        ], ['ukuran_kertas' => 'Ukuran kertas'])->validate();

        $isi = HtmlSurat::bersihkan($isian['isi']);

        return DB::transaction(function () use ($surat, $isi, $isian): Surat {
            $surat = Surat::query()->with('jenis')->lockForUpdate()->findOrFail($surat->id);

            if ($surat->status !== StatusSurat::Draf) {
                throw ValidationException::withMessages(['status' => 'Hanya surat Draf yang dapat diubah.']);
            }

            $tanda = HtmlSurat::tanda($isi);
            $asing = array_diff($tanda, array_keys(IsianSurat::daftar($surat->jenis->sumber_data)));

            if ($asing !== []) {
                throw ValidationException::withMessages(['isi' => 'Isian '.implode(', ', array_map(IsianSurat::label(...), $asing)).' tidak tersedia untuk jenis surat ini.']);
            }

            if (! in_array(IsianSurat::NOMOR, $tanda, true)) {
                throw ValidationException::withMessages(['isi' => 'Isian Nomor Surat tidak boleh dihapus. Sisipkan kembali lewat Sisipkan isian.']);
            }

            $surat->update(['isi' => $isi, 'ukuran_kertas' => $isian['ukuran_kertas']]);

            return $surat;
        });
    }
}
