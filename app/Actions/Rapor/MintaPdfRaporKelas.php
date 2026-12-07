<?php

namespace App\Actions\Rapor;

use App\Enums\Rapor\JenisRapor;
use App\Jobs\Rapor\BuatPdfRaporKelas;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use App\Support\Rapor\PdfKelas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Meminta PDF rapor satu kelas dibuat di antrean (alur 9, Cetak; arsi 6; spec 7.5).
 */
class MintaPdfRaporKelas
{
    public function __construct(private PdfKelas $pdfKelas) {}

    /**
     * Mencatat permintaan lalu mengantrekan pembuatan PDF.
     *
     * @throws AuthorizationException jika pelaku tidak boleh melihat rapor kelas itu
     * @throws ValidationException jika belum ada rapor atau PDF masih dibuat
     */
    public function handle(Akun $pelaku, Kelas $kelas, Semester $semester, JenisRapor $jenis = JenisRapor::Utama): void
    {
        if (! AturanRapor::bolehMelihat($pelaku, $kelas)) {
            throw new AuthorizationException('Anda tidak berhak mengunduh rapor kelas ini.');
        }

        $jumlah = Rapor::query()->jenis($jenis)->where('kelas_id', $kelas->id)->where('semester_id', $semester->id)->distinct()->count('murid_id');

        if ($jumlah === 0) {
            throw ValidationException::withMessages(['rapor' => 'Belum ada rapor di kelas ini pada semester itu.']);
        }

        if ($this->pdfKelas->sedangDibuat($kelas->id, $semester->id, $jenis)) {
            throw ValidationException::withMessages(['rapor' => 'PDF kelas ini sedang dibuat. Tunggu sampai tombol Unduh muncul.']);
        }

        $token = Str::random(32);
        $this->pdfKelas->antre($kelas->id, $semester->id, $token, $jenis, $jumlah);

        BuatPdfRaporKelas::dispatch($kelas->id, $semester->id, $token, $jenis);
    }
}
