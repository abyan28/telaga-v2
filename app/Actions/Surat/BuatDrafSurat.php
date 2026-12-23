<?php

namespace App\Actions\Surat;

use App\Enums\Surat\SumberDataSurat;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Models\Surat\JenisSurat;
use App\Models\Surat\Surat;
use App\Support\Surat\BerkasWord;
use App\Support\Surat\DataIsianSurat;
use App\Support\Surat\PenandaSurat;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Membuat surat Draf (alur 11, Pembuatan). Izin `surat.kelola`. Berkas Word-nya disalin dari template jenis surat, atau
 * diunggah Operator bila jenisnya tanpa template, lalu penanda datanya diisi dengan data murid atau pegawai yang dipilih.
 */
class BuatDrafSurat
{
    public function __construct(private DataIsianSurat $isian, private BerkasWord $word) {}

    /**
     * Membuat Draf dari `jenis_surat_id`, `murid_id` atau `pegawai_id` sesuai sumber data jenisnya, dan `berkas`
     * (unggahan Word) bila jenisnya tanpa template.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data): Surat
    {
        Gate::forUser($pelaku)->authorize('surat.kelola');

        $jenis = JenisSurat::query()->where('aktif', true)->find((int) ($data['jenis_surat_id'] ?? 0));
        if ($jenis === null) {
            throw ValidationException::withMessages(['jenis_surat_id' => 'Pilih jenis surat yang masih aktif.']);
        }

        $murid = null;
        $pegawai = null;
        if ($jenis->sumber_data === SumberDataSurat::Murid) {
            $murid = Murid::query()->find((int) ($data['murid_id'] ?? 0))
                ?? throw ValidationException::withMessages(['murid_id' => 'Pilih murid untuk surat ini.']);
        }
        if ($jenis->sumber_data === SumberDataSurat::Pegawai) {
            $pegawai = Pegawai::query()->find((int) ($data['pegawai_id'] ?? 0))
                ?? throw ValidationException::withMessages(['pegawai_id' => 'Pilih pegawai untuk surat ini.']);
        }

        [$isi, $penanda] = $this->sumber($jenis, $data['berkas'] ?? null);
        $lokasi = $this->word->simpan($this->word->isi($isi, $this->isian->saatDraf($murid, $pegawai)), 'draf');

        try {
            return Surat::query()->create([
                'jenis_surat_id' => $jenis->id,
                'murid_id' => $murid?->id,
                'pegawai_id' => $pegawai?->id,
                'berkas' => $lokasi,
                'penanda' => $penanda,
                'dibuat_oleh_id' => $pelaku->id,
            ]);
        } catch (Throwable $e) {
            $this->word->hapus($lokasi);

            throw $e;
        }
    }

    /**
     * Isi berkas sumber Draf beserta penandanya: template jenis surat, atau unggahan yang diperiksa lebih dulu.
     *
     * @return array{0: string, 1: list<string>}
     */
    private function sumber(JenisSurat $jenis, mixed $unggahan): array
    {
        if ($jenis->template !== null) {
            $isi = $this->word->baca($jenis->template);

            return [$isi, $this->word->penanda($isi)];
        }

        if (! $unggahan instanceof UploadedFile) {
            throw ValidationException::withMessages(['berkas' => 'Unggah berkas Word surat ini, karena jenis surat ini tidak punya template.']);
        }
        $isi = $this->word->bacaUnggahan($unggahan);
        $penanda = $this->word->penanda($isi);
        if (($pesan = PenandaSurat::salah($penanda, $jenis->sumber_data)) !== null) {
            throw ValidationException::withMessages(['berkas' => $pesan]);
        }

        return [$isi, $penanda];
    }
}
