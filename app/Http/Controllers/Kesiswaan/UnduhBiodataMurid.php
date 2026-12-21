<?php

namespace App\Http\Controllers\Kesiswaan;

use App\Actions\Kesiswaan\BuatBiodataMurid;
use App\Http\Controllers\Controller;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduhan Biodata (PDF) satu murid untuk staf (Task 14.21). Akun tanpa izin atau di luar jangkauan data murid itu
 * mendapat 404, dan setiap unduhan dicatat di log (BuatBiodataMurid).
 */
class UnduhBiodataMurid extends Controller
{
    /**
     * Mengirim PDF Biodata sebagai unduhan.
     */
    public function __invoke(Request $request, Murid $murid, BuatBiodataMurid $buat): Response
    {
        $akun = $request->user();

        abort_unless($akun instanceof Akun && Gate::forUser($akun)->allows('unduhBiodata', $murid), 404);

        try {
            $hasil = $buat->handle($akun, $murid);
        } catch (RuntimeException $galat) {
            abort(422, $galat->getMessage());
        }

        return response($hasil['isi'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$hasil['berkas'].'"',
        ]);
    }
}
