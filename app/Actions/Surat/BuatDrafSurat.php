<?php

namespace App\Actions\Surat;

use App\Enums\Surat\SumberDataSurat;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Models\Surat\JenisSurat;
use App\Models\Surat\Surat;
use App\Support\Surat\DataIsianSurat;
use App\Support\Surat\HtmlSurat;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Membuat surat Draf dari jenis surat (alur 11, Pembuatan). Izin `surat.kelola`. Template diisi dengan data murid atau
 * pegawai yang dipilih.
 */
class BuatDrafSurat
{
    public function __construct(private DataIsianSurat $isian) {}

    /**
     * Membuat Draf dari `jenis_surat_id` serta `murid_id` atau `pegawai_id` sesuai sumber data jenisnya.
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

        return Surat::query()->create([
            'jenis_surat_id' => $jenis->id,
            'murid_id' => $murid?->id,
            'pegawai_id' => $pegawai?->id,
            'isi' => HtmlSurat::isi($jenis->template, $this->isian->saatDraf($murid, $pegawai)),
            'ukuran_kertas' => $jenis->ukuran_kertas,
            'dibuat_oleh_id' => $pelaku->id,
        ]);
    }
}
