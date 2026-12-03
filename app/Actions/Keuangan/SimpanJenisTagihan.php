<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Keuangan\SifatTagihan;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\KategoriKas;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah jenis tagihan (alur 6, Jenis tagihan). Jenis baru buatan Bendahara selalu dibayar
 * penuh (tidak boleh dicicil). Jenis bawaan hanya dapat diubah nama dan nominal bawaannya. Sifat jenis yang
 * sudah punya tagihan tidak dapat diubah.
 */
class SimpanJenisTagihan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan jenis dari isian (kunci: nama, sifat, nominal_bawaan).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?JenisTagihan $jenis = null): JenisTagihan
    {
        Gate::forUser($pelaku)->authorize('tagihan.kelola');

        $isian = Validator::make($data, [
            'nama' => ['required', 'string', 'max:100', Rule::unique('jenis_tagihan', 'nama')->ignore($jenis?->id)],
            'sifat' => ['nullable', Rule::in(SifatTagihan::kode())],
            'nominal_bawaan' => ['nullable', 'integer', 'min:1', 'max:999999999999'],
        ], [
            'nama.unique' => 'Nama jenis tagihan sudah dipakai.',
            'nominal_bawaan.min' => 'Nominal bawaan minimal Rp1, atau kosongkan jika diisi per tagihan.',
        ], [
            'nama' => 'Nama',
            'sifat' => 'Sifat',
            'nominal_bawaan' => 'Nominal bawaan',
        ])->validate();

        $nama = trim((string) $isian['nama']);
        $nominal = filled($isian['nominal_bawaan'] ?? null) ? (int) $isian['nominal_bawaan'] : null;
        $sifat = SifatTagihan::tryFrom((string) ($isian['sifat'] ?? '')) ?? $jenis->sifat ?? SifatTagihan::Sekali;

        return DB::transaction(function () use ($pelaku, $jenis, $nama, $nominal, $sifat) {
            $this->periksaNamaKategori($nama, $jenis);

            if ($jenis === null) {
                $jenis = JenisTagihan::query()->create([
                    'nama' => $nama,
                    'sifat' => $sifat,
                    'nominal_bawaan' => $nominal,
                    'boleh_dicicil' => false,
                    'aktif' => true,
                ]);

                KategoriKas::untukJenis($jenis);
                $this->catat->handle(AksiLog::Tambah, "menambah jenis tagihan {$jenis->nama}", $jenis, nilaiBaru: $this->ringkas($jenis), pelaku: $pelaku);

                return $jenis;
            }

            $jenis = JenisTagihan::query()->lockForUpdate()->findOrFail($jenis->id);

            if ($sifat !== $jenis->sifat) {
                if ($jenis->bawaan()) {
                    throw ValidationException::withMessages(['sifat' => "Sifat jenis bawaan {$jenis->nama} tidak dapat diubah."]);
                }

                if ($jenis->tagihan()->exists()) {
                    throw ValidationException::withMessages(['sifat' => "Jenis {$jenis->nama} sudah punya tagihan, jadi sifatnya tidak dapat diubah."]);
                }
            }

            $lama = $this->ringkas($jenis);
            $jenis->update(['nama' => $nama, 'sifat' => $sifat, 'nominal_bawaan' => $nominal]);
            // Nama kategori kas otomatis mengikuti nama jenisnya (spec 3.5).
            KategoriKas::untukJenis($jenis)->update(['nama' => $nama]);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $this->ringkas($jenis));

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::Ubah, "mengubah jenis tagihan {$jenis->nama}", $jenis, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $jenis;
        });
    }

    /**
     * Menolak nama yang sudah dipakai kategori uang masuk lain, karena kategori otomatis jenis ini memakai nama yang
     * sama dan nama kategori unik per arah.
     */
    private function periksaNamaKategori(string $nama, ?JenisTagihan $jenis): void
    {
        $bentrok = KategoriKas::query()
            ->where('arah', ArahKategori::Masuk)
            ->where('nama', $nama)
            ->where(fn ($q) => $q->whereNull('jenis_tagihan_id')->orWhere('jenis_tagihan_id', '<>', $jenis->id ?? 0))
            ->exists();

        if ($bentrok) {
            throw ValidationException::withMessages(['nama' => "Nama {$nama} sudah dipakai kategori kas uang masuk. Pakai nama lain, atau ubah nama kategori itu lebih dulu."]);
        }
    }

    /**
     * Kolom jenis yang dicatat di log.
     *
     * @return array<string, scalar|null>
     */
    private function ringkas(JenisTagihan $jenis): array
    {
        return [
            'nama' => $jenis->nama,
            'sifat' => $jenis->sifat->value,
            'nominal_bawaan' => $jenis->nominal_bawaan,
            'boleh_dicicil' => $jenis->boleh_dicicil,
        ];
    }
}
