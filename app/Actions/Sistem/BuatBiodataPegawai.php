<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Support\Sistem\SusunBiodataPegawai;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Membuat PDF Biodata satu pegawai (Task 14.21; docs/prd.md, Biodata): identitas, kepegawaian, alamat dan kontak, serta
 * foto, untuk berkas sekolah. Boleh dibuat oleh pemegang izin data lengkap yang boleh melihat pegawai itu, atau pegawai
 * itu sendiri (`PegawaiPolicy::unduhBiodata`). Setiap unduhan dicatat di log sebagai Ekspor data.
 */
class BuatBiodataPegawai
{
    public function __construct(private readonly SusunBiodataPegawai $susun, private readonly CatatLog $catat) {}

    /**
     * Membuat berkasnya.
     *
     * @return array{berkas: string, isi: string}
     */
    public function handle(Akun $pelaku, Pegawai $pegawai): array
    {
        Gate::forUser($pelaku)->authorize('unduhBiodata', $pegawai);

        File::ensureDirectoryExists(storage_path('fonts'));

        $isi = (string) Pdf::loadView('cetak.biodata-pegawai', ['isi' => $this->susun->isi($pegawai)])
            ->setPaper('a4', 'portrait')->setOption('isFontSubsettingEnabled', true)->output();

        $this->catat->handle(AksiLog::Ekspor, "mengunduh Biodata pegawai {$pegawai->nama}", $pegawai, dataTambahan: ['jenis' => 'biodata_pegawai'], pelaku: $pelaku);

        return ['berkas' => 'biodata-'.Str::slug($pegawai->nama).'.pdf', 'isi' => $isi];
    }
}
