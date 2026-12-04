<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Menambah atau mengubah nama jenis dokumen PPDB (db jenis_dokumen; spec 4.1). Kode jenis baru dibuat dari namanya
 * dan tidak berubah saat nama diganti, karena kode bawaan dipakai alur otomatis (misalnya foto anak).
 */
class SimpanJenisDokumen
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan jenis dari isian (kunci: nama).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?JenisDokumen $jenis = null): JenisDokumen
    {
        Gate::forUser($pelaku)->authorize('ppdb.periode');

        $isian = Validator::make($data, [
            'nama' => ['required', 'string', 'max:100', Rule::unique('jenis_dokumen', 'nama')->ignore($jenis?->id)],
        ], [
            'nama.unique' => 'Nama jenis dokumen sudah dipakai.',
        ], [
            'nama' => 'Nama',
        ])->validate();

        $nama = trim((string) $isian['nama']);

        return DB::transaction(function () use ($pelaku, $jenis, $nama) {
            if ($jenis === null) {
                $jenis = JenisDokumen::query()->create(['kode' => $this->kodeBaru($nama), 'nama' => $nama, 'aktif' => true]);
                $this->catat->handle(AksiLog::Tambah, "menambah jenis dokumen PPDB {$jenis->nama}", $jenis, nilaiBaru: ['nama' => $jenis->nama], pelaku: $pelaku);

                return $jenis;
            }

            $lama = $jenis->nama;

            if ($lama !== $nama) {
                $jenis->update(['nama' => $nama]);
                $this->catat->handle(AksiLog::Ubah, "mengubah jenis dokumen PPDB {$nama}", $jenis, ['nama' => $lama], ['nama' => $nama], pelaku: $pelaku);
            }

            return $jenis;
        });
    }

    /**
     * Kode unik dari nama, misalnya `ktp_orang_tua`. Jika sudah dipakai, diberi angka di belakangnya.
     */
    private function kodeBaru(string $nama): string
    {
        $dasar = Str::limit(Str::slug($nama, '_'), 26, '') ?: 'dokumen';
        $kode = $dasar;

        for ($i = 2; JenisDokumen::query()->where('kode', $kode)->exists(); $i++) {
            $kode = "{$dasar}_{$i}";
        }

        return $kode;
    }
}
