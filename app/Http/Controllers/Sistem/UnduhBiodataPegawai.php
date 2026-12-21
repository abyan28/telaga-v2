<?php

namespace App\Http\Controllers\Sistem;

use App\Actions\Sistem\BuatBiodataPegawai;
use App\Http\Controllers\Controller;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduhan Biodata (PDF) satu pegawai (Task 14.21): untuk pemegang izin data lengkap yang boleh melihat pegawai itu,
 * dan untuk pegawai itu sendiri. Selain itu 404, dan setiap unduhan dicatat di log (BuatBiodataPegawai).
 */
class UnduhBiodataPegawai extends Controller
{
    /**
     * Mengirim PDF Biodata sebagai unduhan.
     */
    public function __invoke(Request $request, Pegawai $pegawai, BuatBiodataPegawai $buat): Response
    {
        $akun = $request->user();

        abort_unless($akun instanceof Akun && Gate::forUser($akun)->allows('unduhBiodata', $pegawai), 404);

        $hasil = $buat->handle($akun, $pegawai);

        return response($hasil['isi'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$hasil['berkas'].'"',
        ]);
    }
}
