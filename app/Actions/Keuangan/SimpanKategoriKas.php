<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\KategoriKas;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah kategori kas manual (alur 7, Kategori; spec 3.5). Nama unik per arah. Kategori otomatis
 * tidak dapat diubah, dan arah kategori yang sudah dipakai tidak dapat diubah.
 */
class SimpanKategoriKas
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan kategori dari isian: nama dan arah.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?KategoriKas $kategori = null): KategoriKas
    {
        Gate::forUser($pelaku)->authorize('kas.atur');

        $isian = Validator::make($data, [
            'nama' => ['required', 'string', 'max:100',
                Rule::unique('kategori_kas', 'nama')->where('arah', (string) ($data['arah'] ?? ''))->ignore($kategori?->id)],
            'arah' => ['required', Rule::in(ArahKategori::kode())],
        ], [
            'nama.unique' => 'Nama kategori sudah dipakai untuk arah yang sama.',
        ], ['nama' => 'Nama', 'arah' => 'Arah'])->validate();

        $kolom = ['nama' => trim((string) $isian['nama']), 'arah' => ArahKategori::from((string) $isian['arah'])];

        return DB::transaction(function () use ($pelaku, $kategori, $kolom) {
            if ($kategori === null) {
                $kategori = KategoriKas::query()->create($kolom);
                $this->catat->handle(AksiLog::KategoriKasSimpan, "menambah kategori kas {$kategori->nama}", $kategori, nilaiBaru: $this->ringkas($kategori), pelaku: $pelaku);

                return $kategori;
            }

            $kategori = KategoriKas::query()->lockForUpdate()->findOrFail($kategori->id);

            if ($kategori->otomatis()) {
                throw ValidationException::withMessages(['nama' => "Kategori {$kategori->nama} dibuat otomatis oleh sistem dan tidak dapat diubah."]);
            }

            if ($kategori->arah !== $kolom['arah'] && $kategori->transaksi()->exists()) {
                throw ValidationException::withMessages(['arah' => "Kategori {$kategori->nama} sudah dipakai, jadi arahnya tidak dapat diubah."]);
            }

            $lama = $this->ringkas($kategori);
            $kategori->update($kolom);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $this->ringkas($kategori));

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::KategoriKasSimpan, "mengubah kategori kas {$kategori->nama}", $kategori, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $kategori;
        });
    }

    /**
     * Kolom kategori yang dicatat di log.
     *
     * @return array<string, scalar|null>
     */
    private function ringkas(KategoriKas $kategori): array
    {
        return ['nama' => $kategori->nama, 'arah' => $kategori->arah->value];
    }
}
