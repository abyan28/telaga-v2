<?php

namespace App\Http\Controllers;

use App\Exceptions\AturanDilanggar;
use App\Models\Dokumen;
use App\Models\JenisDokumen;
use App\Models\VersiDokumen;
use App\Services\Dokumen\DokumenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unggah, unduh terotorisasi, dan verifikasi dokumen privat. Berkas tidak pernah dilayani dari URL publik.
 */
class DokumenController extends Controller
{
    public function __construct(private readonly DokumenService $dokumen) {}

    public function unggah(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_jenis' => ['required', 'string', Rule::exists('jenis_dokumen', 'kode')],
            'berkas' => ['required', 'file'],
            'id_dokumen' => ['nullable', 'integer', Rule::exists('dokumen', 'id_dokumen')],
            'judul' => ['nullable', 'string', 'max:150'],
        ]);

        $jenis = JenisDokumen::query()->where('kode', $data['kode_jenis'])->firstOrFail();
        $dokumen = null;

        if (! empty($data['id_dokumen'])) {
            $dokumen = Dokumen::query()->findOrFail((int) $data['id_dokumen']);
            $this->authorize('tambahVersi', $dokumen);
        }

        try {
            $versi = $this->dokumen->unggah($request->user(), $jenis, $request->file('berkas'), $dokumen, $data['judul'] ?? null);
        } catch (AturanDilanggar $e) {
            throw ValidationException::withMessages(['berkas' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Berkas berhasil diunggah.')->with('id_versi_dokumen', $versi->getKey());
    }

    public function unduh(VersiDokumen $versi): StreamedResponse
    {
        $this->authorize('view', $versi->dokumen);

        $disk = Storage::disk($versi->disk);
        abort_unless($disk->exists($versi->kunci_penyimpanan), 404);

        $nama = preg_replace('/[^A-Za-z0-9._-]+/', '_', $versi->nama_asli) ?: 'berkas';

        return $disk->download($versi->kunci_penyimpanan, $nama, [
            'Content-Type' => $versi->mime_terdeteksi,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function verifikasi(Request $request, VersiDokumen $versi): RedirectResponse
    {
        $this->authorize('verifikasi', $versi->dokumen);

        $data = $request->validate([
            'status' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->dokumen->verifikasi($request->user(), $versi, $data['status'], $data['catatan'] ?? null);
        } catch (AturanDilanggar $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Hasil verifikasi disimpan.');
    }
}
