<?php

namespace App\Actions\Surat;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Enums\Surat\SumberDataSurat;
use App\Enums\Surat\UkuranKertas;
use App\Models\Sistem\Akun;
use App\Models\Surat\JenisSurat;
use App\Support\Surat\HtmlSurat;
use App\Support\Surat\IsianSurat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah jenis surat beserta templatenya (alur 11). Izin `surat.atur`. HTML template dibersihkan, hanya
 * boleh memakai isian milik sumber datanya, dan wajib memuat isian Nomor Surat.
 */
class SimpanJenisSurat
{
    /** Panjang HTML template terbanyak. */
    private const BATAS_HURUF = 100000;

    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan dari isian `nama`, `kode`, `sumber_data`, `ukuran_kertas`, `template`, dan `aktif`.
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
            'ukuran_kertas' => ['required', Rule::enum(UkuranKertas::class)],
            'template' => ['required', 'string', 'max:'.self::BATAS_HURUF],
            'aktif' => ['boolean'],
        ], [
            'nama.unique' => 'Nama jenis surat ini sudah dipakai.',
            'kode.unique' => 'Kode ini sudah dipakai jenis surat lain.',
            'kode.regex' => 'Kode hanya berisi huruf, angka, titik, dan tanda hubung.',
            'template.required' => 'Isi template wajib diisi.',
            'template.max' => 'Isi template terlalu panjang.',
        ], ['nama' => 'Nama', 'kode' => 'Kode', 'sumber_data' => 'Sumber data', 'ukuran_kertas' => 'Ukuran kertas'])->validate();

        $sumber = SumberDataSurat::from($isian['sumber_data']);
        $template = HtmlSurat::bersihkan($isian['template']);
        $this->periksaTemplate($template, $sumber);

        $kolom = [
            'nama' => $isian['nama'],
            'kode' => $isian['kode'],
            'sumber_data' => $sumber,
            'ukuran_kertas' => UkuranKertas::from($isian['ukuran_kertas']),
            'template' => $template,
            'aktif' => (bool) ($isian['aktif'] ?? ($jenis === null || $jenis->aktif)),
        ];

        return DB::transaction(function () use ($pelaku, $kolom, $jenis): JenisSurat {
            if ($jenis === null) {
                $jenis = JenisSurat::query()->create($kolom);
                $this->catat->handle(AksiLog::JenisSuratSimpan, "menambah jenis surat {$jenis->nama}", $jenis, nilaiBaru: ['nama' => $jenis->nama, 'kode' => $jenis->kode], pelaku: $pelaku);

                return $jenis;
            }

            $jenis = JenisSurat::query()->lockForUpdate()->findOrFail($jenis->id);

            if ($kolom['sumber_data'] !== $jenis->sumber_data && $jenis->sudahDipakai()) {
                throw ValidationException::withMessages(['sumber_data' => 'Sumber data tidak dapat diganti karena jenis ini sudah dipakai. Buat jenis surat baru.']);
            }

            $lama = $this->ringkasan($jenis);
            $jenis->update($kolom);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $this->ringkasan($jenis));

            if ($nilaiBaru !== []) {
                $this->catat->handle(AksiLog::JenisSuratSimpan, "mengubah jenis surat {$jenis->nama}", $jenis, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $jenis;
        });
    }

    /**
     * Template harus berisi tulisan, memuat Nomor Surat, dan hanya memakai isian sumber datanya.
     */
    private function periksaTemplate(string $template, SumberDataSurat $sumber): void
    {
        $tanda = HtmlSurat::tanda($template);
        $asing = array_diff($tanda, array_keys(IsianSurat::daftar($sumber)));

        if ($asing !== []) {
            $nama = implode(', ', array_map(IsianSurat::label(...), $asing));

            throw ValidationException::withMessages(['template' => "Isian {$nama} tidak tersedia untuk sumber data ".mb_strtolower($sumber->label()).'.']);
        }

        if (! in_array(IsianSurat::NOMOR, $tanda, true)) {
            throw ValidationException::withMessages(['template' => 'Sisipkan isian Nomor Surat, agar surat yang terbit bernomor.']);
        }
    }

    /**
     * Isi jenis surat untuk log. Template dicatat sebagai sidik, agar log tidak membengkak.
     *
     * @return array<string, mixed>
     */
    private function ringkasan(JenisSurat $jenis): array
    {
        return [
            'nama' => $jenis->nama,
            'kode' => $jenis->kode,
            'sumber_data' => $jenis->sumber_data->value,
            'ukuran_kertas' => $jenis->ukuran_kertas->value,
            'template' => md5($jenis->template),
            'aktif' => $jenis->aktif,
        ];
    }
}
