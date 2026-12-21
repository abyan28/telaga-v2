<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Rapor\SusunBukuInduk;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Membuat PDF Biodata satu murid (Task 14.21; docs/prd.md, Biodata): dua halaman profil buku induk tanpa nomor urut dan
 * lembar rapor, dibuat langsung saat diunduh. Hanya pemegang izin data lengkap yang boleh melihat murid itu, dan setiap
 * unduhan dicatat di log sebagai Ekspor data.
 */
class BuatBiodataMurid
{
    public function __construct(private readonly SusunBukuInduk $susun, private readonly CatatLog $catat) {}

    /**
     * Membuat berkasnya. Melempar RuntimeException bila belum ada satu pun tahun ajaran.
     *
     * @return array{berkas: string, isi: string}
     */
    public function handle(Akun $pelaku, Murid $murid): array
    {
        Gate::forUser($pelaku)->authorize('unduhBiodata', $murid);

        $tahun = $this->susun->tahunBiodata($murid) ?? throw new RuntimeException('Biodata belum dapat dibuat karena belum ada tahun ajaran.');
        $isi = $this->susun->biodata($murid, $tahun);

        $this->catat->handle(AksiLog::Ekspor, "mengunduh Biodata {$murid->nama_lengkap}", $murid, dataTambahan: ['jenis' => 'biodata_murid'], pelaku: $pelaku);

        return ['berkas' => 'biodata-'.Str::slug($murid->nama_lengkap).'.pdf', 'isi' => $isi];
    }
}
