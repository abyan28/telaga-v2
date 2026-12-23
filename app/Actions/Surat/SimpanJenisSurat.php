<?php

namespace App\Actions\Surat;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Enums\Surat\SumberDataSurat;
use App\Models\Sistem\Akun;
use App\Models\Surat\JenisSurat;
use App\Support\Surat\BerkasWord;
use App\Support\Surat\PenandaSurat;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Menambah atau mengubah jenis surat beserta template Word-nya (alur 11, Task 14.31). Izin `surat.atur`. Template tidak
 * wajib; bila ada, wajib memuat `${nomor}` dan hanya memakai penanda milik sumber datanya.
 */
class SimpanJenisSurat
{
    public function __construct(private CatatLog $catat, private BerkasWord $word) {}

    /**
     * Menyimpan dari isian `nama`, `kode`, `sumber_data`, `aktif`, `berkas_template` (unggahan Word, tidak wajib), dan
     * `hapus_template`.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?JenisSurat $jenis = null): JenisSurat
    {
        Gate::forUser($pelaku)->authorize('surat.atur');

        $data['nama'] = trim((string) ($data['nama'] ?? ''));
        $data['kode'] = mb_strtoupper(trim((string) ($data['kode'] ?? '')));
        $isian = Validator::make($data, [
            'nama' => ['required', 'string', 'max:100', Rule::unique('jenis_surat', 'nama')->ignore($jenis?->id)],
            'kode' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9.\-]+$/', Rule::unique('jenis_surat', 'kode')->ignore($jenis?->id)],
            'sumber_data' => ['required', Rule::enum(SumberDataSurat::class)],
            'aktif' => ['boolean'],
        ], [
            'nama.unique' => 'Nama jenis surat ini sudah dipakai.',
            'kode.unique' => 'Kode ini sudah dipakai jenis surat lain.',
            'kode.regex' => 'Kode hanya berisi huruf, angka, titik, dan tanda hubung.',
        ], ['nama' => 'Nama', 'kode' => 'Kode', 'sumber_data' => 'Sumber data'])->validate();

        $sumber = SumberDataSurat::from($isian['sumber_data']);
        $unggahan = $data['berkas_template'] ?? null;
        $hapus = (bool) ($data['hapus_template'] ?? false);

        // Template baru diperiksa dan disimpan lebih dulu; template lama yang tetap dipakai diperiksa ulang terhadap
        // sumber data yang mungkin berubah.
        $baru = null;
        $penanda = $jenis?->penanda;
        if ($unggahan instanceof UploadedFile) {
            $isi = $this->word->bacaUnggahan($unggahan, 'berkas_template');
            $penanda = $this->word->penanda($isi);
            $this->periksaPenanda($penanda, $sumber);
            $baru = $this->word->simpan($isi, 'template');
        } elseif ($hapus) {
            $penanda = null;
        } elseif ($jenis?->template !== null) {
            $this->periksaPenanda($penanda ?? [], $sumber);
        }

        $kolom = [
            'nama' => $isian['nama'],
            'kode' => $isian['kode'],
            'sumber_data' => $sumber,
            'aktif' => (bool) ($isian['aktif'] ?? ($jenis === null || $jenis->aktif)),
        ] + ($baru !== null ? ['template' => $baru, 'penanda' => $penanda] : ($hapus ? ['template' => null, 'penanda' => null] : []));

        try {
            return DB::transaction(function () use ($pelaku, $kolom, $jenis): JenisSurat {
                if ($jenis === null) {
                    $jenis = JenisSurat::query()->create($kolom);
                    $this->catat->handle(AksiLog::JenisSuratSimpan, "menambah jenis surat {$jenis->nama}", $jenis, nilaiBaru: $this->ringkasan($jenis), pelaku: $pelaku);

                    return $jenis;
                }

                $jenis = JenisSurat::query()->lockForUpdate()->findOrFail($jenis->id);
                if ($kolom['sumber_data'] !== $jenis->sumber_data && $jenis->sudahDipakai()) {
                    throw ValidationException::withMessages(['sumber_data' => 'Sumber data tidak dapat diganti karena jenis ini sudah dipakai. Buat jenis surat baru.']);
                }

                $lama = $this->ringkasan($jenis);
                $templateLama = $jenis->template;
                $jenis->update($kolom);
                if ($templateLama !== null && $templateLama !== $jenis->template) {
                    DB::afterCommit(fn () => $this->word->hapus($templateLama));
                }

                [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $this->ringkasan($jenis));
                if ($nilaiBaru !== []) {
                    $this->catat->handle(AksiLog::JenisSuratSimpan, "mengubah jenis surat {$jenis->nama}", $jenis, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
                }

                return $jenis;
            });
        } catch (Throwable $e) {
            $this->word->hapus($baru);

            throw $e;
        }
    }

    /**
     * Template wajib memuat `${nomor}` dan hanya memakai penanda sumber datanya.
     *
     * @param  list<string>  $penanda
     */
    private function periksaPenanda(array $penanda, SumberDataSurat $sumber): void
    {
        if (($pesan = PenandaSurat::salah($penanda, $sumber)) !== null) {
            throw ValidationException::withMessages(['berkas_template' => $pesan]);
        }
    }

    /**
     * Isi jenis surat untuk log. Template dicatat sebagai lokasinya, agar penggantian terlihat.
     *
     * @return array<string, mixed>
     */
    private function ringkasan(JenisSurat $jenis): array
    {
        return [
            'nama' => $jenis->nama,
            'kode' => $jenis->kode,
            'sumber_data' => $jenis->sumber_data->value,
            'template' => $jenis->template === null ? 'tidak ada' : basename($jenis->template),
            'aktif' => $jenis->aktif,
        ];
    }
}
