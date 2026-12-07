<?php

namespace App\Http\Controllers\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\Izin;
use App\Http\Controllers\Controller;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Support\Rapor\BerkasBukuInduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduhan buku induk yang sudah dibuat di antrean (spec 7.9). Tanpa izin, atau berkas belum siap atau sudah terhapus,
 * menghasilkan 404. Setiap unduhan dicatat di log.
 */
class UnduhBukuInduk extends Controller
{
    /**
     * Mengirim berkas buku induk.
     */
    public function __invoke(Request $request, TahunAjaran $tahun, BerkasBukuInduk $berkas, CatatLog $catat): Response
    {
        $akun = $request->user();

        abort_unless($akun instanceof Akun && $akun->punyaIzin(Izin::RaporBukuInduk), 404);

        $keadaan = $berkas->baca((string) $tahun->id);
        abort_if($keadaan === null || $keadaan['status'] !== 'siap', 404);

        $catat->handle(AksiLog::Ekspor, "mengunduh buku induk tahun ajaran {$tahun->nama}", $tahun, null, null, ['jenis' => 'buku_induk', 'jumlah' => $keadaan['total']]);

        return Storage::disk('local')->download((string) $keadaan['berkas'], 'buku-induk-'.Str::slug(str_replace('/', '-', $tahun->nama)).'.pdf');
    }
}
