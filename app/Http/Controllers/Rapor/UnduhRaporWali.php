<?php

namespace App\Http\Controllers\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Http\Controllers\Controller;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Rapor\RaporPdf;
use App\Support\Rapor\SusunIsiRapor;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * PDF rapor untuk wali (alur 9, Yang dilihat wali; spec 7.7). Hanya rapor anak sendiri yang sudah boleh dilihat
 * (`Rapor::dilihatWali()`); selain itu 404. Isinya salinan saat terbit, ditambah catatan bahwa tanda tangan dan stempel
 * ada di rapor cetak yang dibagikan sekolah.
 */
class UnduhRaporWali extends Controller
{
    /** Catatan di halaman pengesahan PDF unduhan wali (keputusan pemilik projek, 2026-12-07). */
    public const CATATAN_SALINAN = 'Salinan digital. Rapor resmi bertanda tangan dan berstempel dibagikan sekolah.';

    /**
     * Menampilkan PDF di peramban, atau mengunduhnya jika `?unduh=1`.
     */
    public function __invoke(Request $request, string $rapor, SusunIsiRapor $susun, CatatLog $catat): Response
    {
        $akun = $request->user();
        abort_unless($akun instanceof Akun, 404);

        $data = Rapor::query()->dilihatWali()->whereIn('murid_id', $akun->anak()->select('murid.id'))
            ->with(['murid', 'semester'])->where('slug', $rapor)->first();
        abort_if($data === null || $data->isi_terbit === null, 404);

        $catat->handle(AksiLog::Ekspor, "mengunduh PDF {$data->jenis->sebutan()} {$data->murid->nama_lengkap} semester {$data->semester->jenis->label()} dari portal wali", $data, null, null, ['jenis' => 'rapor', 'versi' => $data->versi]);

        $pdf = RaporPdf::buat([...$susun->siapCetak($data->isi_terbit), 'catatan_salinan' => self::CATATAN_SALINAN]);
        $nama = UnduhRapor::namaBerkas($data);

        return $request->boolean('unduh') ? $pdf->download($nama) : $pdf->stream($nama);
    }
}
