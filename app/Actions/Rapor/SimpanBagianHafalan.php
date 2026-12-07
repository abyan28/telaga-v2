<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Rapor\BagianHafalan;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Menambah bagian hafalan baru di akhir (kode huruf berikutnya), atau mengganti nama bagian yang ada (alur 9, Rapor
 * hafalan). Hanya pemegang `rapor.atur`; tahun ajaran Selesai terkunci.
 */
class SimpanBagianHafalan
{
    /** Banyak bagian paling banyak per kelompok, sesuai huruf A sampai Z. */
    public const BATAS = 26;

    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan bagian. Bagian baru wajib membawa tahun ajaran dan kelompok.
     *
     * @param  array<string, mixed>  $data  kunci: tahun_ajaran_id dan tingkat_id (bagian baru), nama
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, array $data, ?BagianHafalan $bagian = null): BagianHafalan
    {
        Gate::forUser($pelaku)->authorize('rapor.atur');

        $wajib = $bagian === null ? 'required' : 'nullable';
        $isian = Validator::make($data, [
            'tahun_ajaran_id' => [$wajib, 'integer', 'exists:tahun_ajaran,id'],
            'tingkat_id' => [$wajib, 'integer', 'exists:tingkat,id'],
            'nama' => ['required', 'string', 'max:100'],
        ], [], ['tahun_ajaran_id' => 'Tahun ajaran', 'tingkat_id' => 'Kelompok', 'nama' => 'Nama bagian'])->validate();

        return DB::transaction(function () use ($pelaku, $isian, $bagian): BagianHafalan {
            if ($bagian !== null) {
                $bagian = BagianHafalan::query()->lockForUpdate()->findOrFail($bagian->id);
            }

            $tahun = TahunAjaran::query()->lockForUpdate()->findOrFail($bagian->tahun_ajaran_id ?? (int) $isian['tahun_ajaran_id']);

            if ($tahun->terkunci()) {
                throw ValidationException::withMessages(['nama' => "Tahun ajaran {$tahun->nama} sudah Selesai dan datanya dikunci."]);
            }

            $nama = trim($isian['nama']);

            if ($bagian !== null) {
                $lama = $bagian->nama;

                if ($lama !== $nama) {
                    $bagian->update(['nama' => $nama]);
                    $this->catat->handle(AksiLog::ButirHafalanSimpan, "mengganti nama bagian hafalan {$bagian->kode} {$tahun->nama}", $bagian, ['nama' => $lama], ['nama' => $nama], pelaku: $pelaku);
                }

                return $bagian;
            }

            $jumlah = BagianHafalan::query()->where('tahun_ajaran_id', $tahun->id)->where('tingkat_id', (int) $isian['tingkat_id'])->count();

            if ($jumlah >= self::BATAS) {
                throw ValidationException::withMessages(['nama' => 'Bagian paling banyak '.self::BATAS.' (A sampai Z).']);
            }

            $baru = BagianHafalan::query()->create(['tahun_ajaran_id' => $tahun->id, 'tingkat_id' => (int) $isian['tingkat_id'], 'kode' => chr(ord('A') + $jumlah), 'nama' => $nama, 'urutan' => $jumlah + 1]);
            $this->catat->handle(AksiLog::ButirHafalanSimpan, "menambah bagian hafalan {$baru->kode} {$tahun->nama}", $baru, nilaiBaru: ['kode' => $baru->kode, 'nama' => $nama], pelaku: $pelaku);

            return $baru;
        });
    }
}
