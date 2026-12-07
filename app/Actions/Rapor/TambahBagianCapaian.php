<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Rapor\BagianCapaian;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Menambah bagian capaian baru di akhir template rapor satu tahun ajaran (alur 9, Butir capaian dan daftar isian).
 * Kodenya huruf berikutnya (D, E, dan seterusnya, paling banyak 26 bagian). Di PDF, setiap bagian dicetak satu halaman.
 */
class TambahBagianCapaian
{
    /** Banyak bagian paling banyak, sesuai jumlah huruf A sampai Z. */
    public const BATAS = 26;

    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan bagian baru. Tahun ajaran yang Selesai tidak dapat diubah.
     *
     * @param  array<string, mixed>  $data  kunci: tahun_ajaran_id, nama, kalimat_capaian_umum
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, array $data): BagianCapaian
    {
        Gate::forUser($pelaku)->authorize('rapor.atur');

        $isian = Validator::make($data, [
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
            'nama' => ['required', 'string', 'max:150'],
            'kalimat_capaian_umum' => ['required', 'string', 'max:2000'],
        ], [], ['tahun_ajaran_id' => 'Tahun ajaran', 'nama' => 'Nama bagian', 'kalimat_capaian_umum' => 'Kalimat capaian umum'])->validate();

        return DB::transaction(function () use ($pelaku, $isian): BagianCapaian {
            $tahun = TahunAjaran::query()->lockForUpdate()->findOrFail((int) $isian['tahun_ajaran_id']);

            if ($tahun->terkunci()) {
                throw ValidationException::withMessages(['tahun_ajaran_id' => "Tahun ajaran {$tahun->nama} sudah Selesai dan datanya dikunci."]);
            }

            $jumlah = BagianCapaian::query()->where('tahun_ajaran_id', $tahun->id)->count();

            if ($jumlah >= self::BATAS) {
                throw ValidationException::withMessages(['nama' => 'Bagian paling banyak '.self::BATAS.' (A sampai Z).']);
            }

            $bagian = BagianCapaian::query()->create([
                'tahun_ajaran_id' => $tahun->id,
                'kode' => chr(ord('A') + $jumlah),
                'nama' => trim($isian['nama']),
                'kalimat_capaian_umum' => trim($isian['kalimat_capaian_umum']),
                'urutan' => $jumlah + 1,
            ]);

            $this->catat->handle(AksiLog::BagianCapaianTambah, "menambah bagian {$bagian->kode} rapor {$tahun->nama}", $bagian, nilaiBaru: ['kode' => $bagian->kode, 'nama' => $bagian->nama], pelaku: $pelaku);

            return $bagian;
        });
    }
}
