<?php

namespace App\Http\Controllers\Sistem;

use App\Http\Controllers\Controller;
use App\Models\Sistem\Akun;
use App\Support\Berkas\PemeriksaBerkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Jalur satu-satunya untuk membuka berkas privat. Izin dan batas data diperiksa di server oleh pemeriksa jenis berkasnya,
 * sebelum berkas dibaca dari disk.
 */
class BerkasController extends Controller
{
    /**
     * Menyajikan berkas jika akun berhak. Jenis tidak dikenal atau berkas tidak ada: 404. Tidak berhak: 403.
     */
    public function __invoke(Request $request, string $jenis, string $id): Response
    {
        $akun = $request->user();
        abort_unless($akun instanceof Akun, 403);

        $pemeriksa = $this->pemeriksa($jenis);
        abort_if($pemeriksa === null, 404);

        // Hak diperiksa lebih dulu daripada berkasnya dibaca dari disk.
        abort_unless($pemeriksa->bolehDibuka($akun, $id), 403);

        $berkas = $pemeriksa->cari($id);
        abort_if($berkas === null, 404);

        return Storage::disk($berkas->disk)->response($berkas->lokasi, $berkas->namaAsli, [
            'Content-Type' => $berkas->jenisIsi,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    /**
     * Mencari pemeriksa untuk kunci jenis di alamat.
     */
    private function pemeriksa(string $jenis): ?PemeriksaBerkas
    {
        foreach (config('berkas.pemeriksa', []) as $kelas) {
            $pemeriksa = app($kelas);

            if ($pemeriksa instanceof PemeriksaBerkas && $pemeriksa->jenis() === $jenis) {
                return $pemeriksa;
            }
        }

        return null;
    }
}
