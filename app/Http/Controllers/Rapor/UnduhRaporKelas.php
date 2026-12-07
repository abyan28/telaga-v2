<?php

namespace App\Http\Controllers\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Rapor\JenisRapor;
use App\Enums\Sistem\AksiLog;
use App\Http\Controllers\Controller;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use App\Support\Rapor\PdfKelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduhan PDF rapor satu kelas yang sudah dibuat di antrean (spec 7.5). Kelas di luar jangkauan akun, atau PDF yang
 * belum siap atau sudah terhapus, menghasilkan 404. Setiap unduhan dicatat di log.
 */
class UnduhRaporKelas extends Controller
{
    /**
     * Mengirim berkas PDF kelas.
     */
    public function __invoke(Request $request, Kelas $kelas, Semester $semester, PdfKelas $pdfKelas, CatatLog $catat): Response
    {
        $akun = $request->user();

        abort_unless($akun instanceof Akun && AturanRapor::bolehMelihat($akun, $kelas), 404);

        $jenis = JenisRapor::tryFrom($request->string('jenis')->toString()) ?? JenisRapor::Utama;
        $keadaan = $pdfKelas->keadaan($kelas->id, $semester->id, $jenis);
        abort_if($keadaan === null || $keadaan['status'] !== 'siap', 404);

        $catat->handle(AksiLog::Ekspor, "mengunduh PDF {$jenis->sebutan()} kelas {$kelas->nama} semester {$semester->jenis->label()}", $kelas, null, null, ['jenis' => 'rapor_kelas', 'jumlah' => $keadaan['jumlah']]);

        return Storage::disk('local')->download((string) $keadaan['berkas'], Str::slug($jenis->sebutan()).'-kelas-'.Str::slug($kelas->nama).'-'.Str::slug($semester->jenis->label()).'.pdf');
    }
}
