<?php

namespace App\Actions\Rapor;

use App\Enums\Rapor\JenisDaftarRapor;
use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\TingkatCapaian;
use App\Models\Rapor\ButirCapaian;
use App\Models\Rapor\DaftarRapor;
use App\Models\Rapor\FotoKegiatan;
use App\Models\Rapor\Rapor;
use App\Models\Rapor\RaporCapaian;
use App\Models\Rapor\RaporLampiran;
use App\Models\Rapor\RaporPancaCinta;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan isian draf rapor (alur 9, Penyusunan): tingkat butir, capaian kokurikuler anak, refleksi guru, predikat dan
 * deskripsi Panca Cinta, serta capaian dan foto lampiran. Penyimpanan boleh sebagian: kunci yang tidak dikirim tidak
 * berubah, dan isian boleh kosong sampai rapor diajukan (Task 7.4 memeriksanya lewat KelengkapanRapor).
 */
class SimpanIsiRapor
{
    /**
     * Menyimpan isian. Hanya butir dan isian yang aktif di tahun ajaran rapor yang diterima, dan foto hanya dari galeri
     * kelas dan semester rapor itu. Rapor yang bukan Draf atau Dikembalikan tidak dapat diubah.
     *
     * @param  array<string, mixed>  $data  kunci (semuanya opsional): `capaian` (id butir => tingkat atau null),
     *                                      `capaian_kokurikuler`, `refleksi_guru`, `panca_cinta` (id aspek =>
     *                                      [`predikat_id`, `deskripsi`]), `lampiran` (id dimensi => [`capaian`, `foto_kegiatan_id`])
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Rapor $rapor, array $data): Rapor
    {
        return DB::transaction(function () use ($pelaku, $rapor, $data): Rapor {
            $rapor = Rapor::query()->with(['kelas.tahunAjaran', 'semester'])->lockForUpdate()->findOrFail($rapor->id);

            if ($rapor->jenis !== JenisRapor::Utama) {
                throw ValidationException::withMessages(['status' => 'Rapor hafalan diisi lewat halaman rapor hafalan.']);
            }

            AturanRapor::periksaMengisi($pelaku, $rapor->kelas, $rapor->semester);

            if (! $rapor->dapatDiubah()) {
                throw ValidationException::withMessages(['status' => "Rapor berstatus {$rapor->status->label()} tidak dapat diubah."]);
            }

            $tahunId = $rapor->semester->tahun_ajaran_id;

            if (array_key_exists('capaian', $data)) {
                $this->simpanCapaian($rapor, (array) $data['capaian'], $tahunId);
            }

            if (array_key_exists('panca_cinta', $data)) {
                $this->simpanPancaCinta($rapor, (array) $data['panca_cinta'], $tahunId);
            }

            if (array_key_exists('lampiran', $data)) {
                $this->simpanLampiran($rapor, (array) $data['lampiran'], $tahunId);
            }

            foreach (['capaian_kokurikuler' => 'Capaian kokurikuler', 'refleksi_guru' => 'Refleksi guru'] as $kolom => $nama) {
                if (array_key_exists($kolom, $data)) {
                    $nilai = $data[$kolom];

                    if ($nilai !== null && ! is_string($nilai)) {
                        throw ValidationException::withMessages([$kolom => "{$nama} harus berupa teks."]);
                    }

                    if (is_string($nilai) && mb_strlen($nilai) > 5000) {
                        throw ValidationException::withMessages([$kolom => "{$nama} tidak boleh lebih dari 5.000 karakter."]);
                    }

                    $rapor->{$kolom} = $nilai === null || trim($nilai) === '' ? null : trim($nilai);
                }
            }

            $rapor->save();

            return $rapor;
        });
    }

    /**
     * Tingkat per butir. Nilai kosong menghapus penilaian butir itu.
     *
     * @param  array<int|string, mixed>  $capaian
     */
    private function simpanCapaian(Rapor $rapor, array $capaian, int $tahunId): void
    {
        $sah = ButirCapaian::query()->aktif()->whereHas('bagian', fn ($b) => $b->where('tahun_ajaran_id', $tahunId))->pluck('id')->all();

        foreach ($capaian as $butirId => $tingkat) {
            if (! in_array((int) $butirId, $sah, true)) {
                throw ValidationException::withMessages(['capaian' => 'Ada butir capaian yang tidak dikenal atau sudah nonaktif.']);
            }

            if ($tingkat === null || $tingkat === '') {
                RaporCapaian::query()->where('rapor_id', $rapor->id)->where('butir_capaian_id', (int) $butirId)->delete();

                continue;
            }

            $nilai = is_string($tingkat) ? TingkatCapaian::tryFrom($tingkat) : null;

            if ($nilai === null) {
                throw ValidationException::withMessages(['capaian' => 'Tingkat ketercapaian harus BB, MB, BSH, atau BSB.']);
            }

            RaporCapaian::query()->updateOrCreate(['rapor_id' => $rapor->id, 'butir_capaian_id' => (int) $butirId], ['tingkat' => $nilai]);
        }
    }

    /**
     * Predikat dan deskripsi per aspek Panca Cinta.
     *
     * @param  array<int|string, mixed>  $panca
     */
    private function simpanPancaCinta(Rapor $rapor, array $panca, int $tahunId): void
    {
        $aspek = $this->idAktif($tahunId, JenisDaftarRapor::AspekPancaCinta);
        $predikat = $this->idAktif($tahunId, JenisDaftarRapor::PredikatPancaCinta);

        foreach ($panca as $aspekId => $isi) {
            if (! in_array((int) $aspekId, $aspek, true) || ! is_array($isi)) {
                throw ValidationException::withMessages(['panca_cinta' => 'Ada aspek Panca Cinta yang tidak dikenal atau sudah nonaktif.']);
            }

            $predikatId = ($isi['predikat_id'] ?? null) === null || $isi['predikat_id'] === '' ? null : (int) $isi['predikat_id'];

            if ($predikatId !== null && ! in_array($predikatId, $predikat, true)) {
                throw ValidationException::withMessages(['panca_cinta' => 'Predikat Panca Cinta tidak dikenal atau sudah nonaktif.']);
            }

            RaporPancaCinta::query()->updateOrCreate(
                ['rapor_id' => $rapor->id, 'aspek_id' => (int) $aspekId],
                ['predikat_id' => $predikatId, 'deskripsi' => $this->teks($isi['deskripsi'] ?? null, 'panca_cinta')],
            );
        }
    }

    /**
     * Capaian dan foto per dimensi lampiran. Foto harus dari galeri kelas dan semester rapor.
     *
     * @param  array<int|string, mixed>  $lampiran
     */
    private function simpanLampiran(Rapor $rapor, array $lampiran, int $tahunId): void
    {
        $dimensi = $this->idAktif($tahunId, JenisDaftarRapor::DimensiProfil);
        $foto = FotoKegiatan::query()->where('kelas_id', $rapor->kelas_id)->where('semester_id', $rapor->semester_id)->pluck('id')->all();

        foreach ($lampiran as $dimensiId => $isi) {
            if (! in_array((int) $dimensiId, $dimensi, true) || ! is_array($isi)) {
                throw ValidationException::withMessages(['lampiran' => 'Ada dimensi lampiran yang tidak dikenal atau sudah nonaktif.']);
            }

            $fotoId = ($isi['foto_kegiatan_id'] ?? null) === null || $isi['foto_kegiatan_id'] === '' ? null : (int) $isi['foto_kegiatan_id'];

            if ($fotoId !== null && ! in_array($fotoId, $foto, true)) {
                throw ValidationException::withMessages(['lampiran' => 'Foto harus dipilih dari galeri kegiatan kelas dan semester ini.']);
            }

            RaporLampiran::query()->updateOrCreate(
                ['rapor_id' => $rapor->id, 'dimensi_id' => (int) $dimensiId],
                ['capaian' => $this->teks($isi['capaian'] ?? null, 'lampiran'), 'foto_kegiatan_id' => $fotoId],
            );
        }
    }

    /**
     * Id isian aktif satu jenis di tahun ajaran.
     *
     * @return list<int>
     */
    private function idAktif(int $tahunId, JenisDaftarRapor $jenis): array
    {
        return DaftarRapor::query()->where('tahun_ajaran_id', $tahunId)->aktif()->where('jenis', $jenis->value)->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    /**
     * Teks dari isian: kosong menjadi null, bukan teks atau terlalu panjang ditolak.
     */
    private function teks(mixed $nilai, string $kunci): ?string
    {
        if ($nilai === null) {
            return null;
        }

        if (! is_string($nilai)) {
            throw ValidationException::withMessages([$kunci => 'Isian harus berupa teks.']);
        }

        if (mb_strlen($nilai) > 5000) {
            throw ValidationException::withMessages([$kunci => 'Teks tidak boleh lebih dari 5.000 karakter.']);
        }

        return trim($nilai) === '' ? null : trim($nilai);
    }
}
