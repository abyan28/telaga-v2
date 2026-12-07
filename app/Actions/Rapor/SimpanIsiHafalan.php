<?php

namespace App\Actions\Rapor;

use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\TingkatCapaian;
use App\Models\Rapor\ButirHafalan;
use App\Models\Rapor\Rapor;
use App\Models\Rapor\RaporHafalanNilai;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan isian draf rapor hafalan (alur 9, Rapor hafalan): tingkat setiap butir, baris Qiraati, dan catatan guru.
 * Hanya Guru Qiraati kelas itu. Penyimpanan boleh sebagian: kunci yang tidak dikirim tidak berubah.
 */
class SimpanIsiHafalan
{
    /** Panjang terbanyak baris Qiraati dan catatan guru. */
    public const MAKS_QIRAATI = 100;

    public const MAKS_CATATAN = 1500;

    /**
     * Menyimpan isian rapor hafalan yang masih Draf atau Dikembalikan.
     *
     * @param  array<string, mixed>  $data  kunci (opsional): `nilai` (id butir => tingkat atau null), `qiraati`, `catatan_hafalan`
     *
     * @throws AuthorizationException|ValidationException
     */
    public function handle(Akun $pelaku, Rapor $rapor, array $data): Rapor
    {
        return DB::transaction(function () use ($pelaku, $rapor, $data): Rapor {
            $rapor = Rapor::query()->with(['kelas.tahunAjaran', 'semester'])->lockForUpdate()->findOrFail($rapor->id);

            if ($rapor->jenis !== JenisRapor::Hafalan) {
                throw ValidationException::withMessages(['rapor' => 'Rapor ini bukan rapor hafalan.']);
            }

            AturanRapor::periksaMengisi($pelaku, $rapor->kelas, $rapor->semester, JenisRapor::Hafalan);

            if (! $rapor->dapatDiubah()) {
                throw ValidationException::withMessages(['status' => "Rapor hafalan berstatus {$rapor->status->label()} tidak dapat diubah."]);
            }

            if (array_key_exists('nilai', $data)) {
                $this->simpanNilai($rapor, (array) $data['nilai']);
            }

            foreach (['qiraati' => ['Qiraati', self::MAKS_QIRAATI], 'catatan_hafalan' => ['Catatan guru', self::MAKS_CATATAN]] as $kolom => [$nama, $maks]) {
                if (! array_key_exists($kolom, $data)) {
                    continue;
                }

                $nilai = $data[$kolom];

                if ($nilai !== null && ! is_string($nilai)) {
                    throw ValidationException::withMessages([$kolom => "{$nama} harus berupa teks."]);
                }

                if (is_string($nilai) && mb_strlen($nilai) > $maks) {
                    throw ValidationException::withMessages([$kolom => "{$nama} tidak boleh lebih dari {$maks} karakter."]);
                }

                $rapor->{$kolom} = $nilai === null || trim($nilai) === '' ? null : trim($nilai);
            }

            $rapor->save();

            return $rapor;
        });
    }

    /**
     * Tingkat per butir. Hanya butir aktif kelompok dan tahun ajaran kelas rapor; nilai kosong menghapus penilaiannya.
     *
     * @param  array<int|string, mixed>  $nilai
     */
    private function simpanNilai(Rapor $rapor, array $nilai): void
    {
        $sah = ButirHafalan::query()->aktif()
            ->whereHas('bagian', fn ($b) => $b->where('tahun_ajaran_id', $rapor->semester->tahun_ajaran_id)->where('tingkat_id', $rapor->kelas->tingkat_id))
            ->pluck('id')->all();

        foreach ($nilai as $butirId => $tingkat) {
            if (! in_array((int) $butirId, $sah, true)) {
                throw ValidationException::withMessages(['nilai' => 'Ada butir hafalan yang tidak berlaku untuk rapor ini.']);
            }

            if ($tingkat === null || $tingkat === '') {
                RaporHafalanNilai::query()->where('rapor_id', $rapor->id)->where('butir_hafalan_id', (int) $butirId)->delete();

                continue;
            }

            $pilihan = $tingkat instanceof TingkatCapaian ? $tingkat : TingkatCapaian::tryFrom((string) $tingkat);

            if ($pilihan === null) {
                throw ValidationException::withMessages(['nilai' => 'Tingkat ketercapaian tidak dikenal.']);
            }

            RaporHafalanNilai::query()->updateOrCreate(['rapor_id' => $rapor->id, 'butir_hafalan_id' => (int) $butirId], ['tingkat' => $pilihan]);
        }
    }
}
