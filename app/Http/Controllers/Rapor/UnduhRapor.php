<?php

namespace App\Http\Controllers\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Http\Controllers\Controller;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use App\Support\Rapor\IsiCetakRapor;
use App\Support\Rapor\RaporPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * PDF satu rapor untuk staf (alur 9, Cetak; spec 7.5): dibuat saat diunduh. Rapor di luar jangkauan akun menghasilkan
 * 404, dan setiap unduhan dicatat di log (alur 2). Unduhan wali lewat portal (UnduhRaporWali).
 */
class UnduhRapor extends Controller
{
    /**
     * Menampilkan PDF di peramban, atau mengunduhnya jika `?unduh=1`.
     */
    public function __invoke(Request $request, Rapor $rapor, IsiCetakRapor $isiCetak, CatatLog $catat): Response
    {
        $akun = $request->user();
        $rapor->load(['murid', 'kelas', 'semester']);

        abort_unless($akun instanceof Akun && AturanRapor::bolehMelihat($akun, $rapor->kelas), 404);

        $catat->handle(AksiLog::Ekspor, "mengunduh PDF {$rapor->jenis->sebutan()} {$rapor->murid->nama_lengkap} semester {$rapor->semester->jenis->label()}", $rapor, null, null, ['jenis' => 'rapor', 'versi' => $rapor->versi]);

        $pdf = RaporPdf::buat($isiCetak->untuk($rapor));
        $nama = self::namaBerkas($rapor);

        return $request->boolean('unduh') ? $pdf->download($nama) : $pdf->stream($nama);
    }

    /**
     * Nama berkas unduhan, misalnya `rapor-aisyah-putri-ganjil.pdf`.
     */
    public static function namaBerkas(Rapor $rapor): string
    {
        return Str::slug($rapor->jenis->sebutan()).'-'.Str::slug($rapor->murid->nama_lengkap).'-'.Str::slug($rapor->semester->jenis->label()).'.pdf';
    }
}
