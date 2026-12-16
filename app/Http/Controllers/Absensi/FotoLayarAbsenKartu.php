<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Models\Absensi\PerangkatAbsen;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Foto pegawai untuk layar absen kartu. Hanya akun perangkat absensi yang aktif yang boleh membukanya, lewat alamat
 * bertanda tangan yang berlaku 60 detik, dan tidak boleh disimpan oleh peramban atau perantara.
 */
class FotoLayarAbsenKartu extends Controller
{
    /**
     * Mengirim foto, atau 404 bila pegawai tidak punya foto.
     */
    public function __invoke(Request $request, Pegawai $pegawai): Response
    {
        $akun = $request->user();
        abort_unless($akun instanceof Akun && PerangkatAbsen::untukAkun($akun) !== null, 403);
        abort_if(blank($pegawai->foto) || ! Storage::disk('local')->exists($pegawai->foto), 404);

        return Storage::disk('local')->response($pegawai->foto, 'foto-pegawai-'.$pegawai->id.'.jpg', [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
