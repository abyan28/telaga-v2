<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AturanDilanggar;
use App\Http\Controllers\Controller;
use App\Models\KecocokanOrang;
use App\Services\Auth\KecocokanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class KecocokanOrangController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->validate(['status' => ['nullable', 'in:menunggu,ditautkan,dibiarkan']])['status'] ?? 'menunggu';

        $halaman = KecocokanOrang::query()
            ->with(['orangBaru.pengguna:id_pengguna,id_orang,email', 'orangKandidat.pengguna:id_pengguna,id_orang', 'orangKandidat.siswa:id_siswa,id_orang', 'orangKandidat.pegawai:id_pegawai,id_orang'])
            ->where('status', $status)
            ->orderBy('id_kecocokan_orang')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/kecocokan-orang/index', [
            'data' => $halaman->getCollection()->map(fn (KecocokanOrang $k) => [
                'id_kecocokan_orang' => $k->id_kecocokan_orang,
                'status' => $k->status,
                'alasan' => $k->alasan,
                'orang_baru' => [
                    'id_orang' => $k->orangBaru->id_orang,
                    'nama' => $k->orangBaru->nama_lengkap,
                    'email' => $k->orangBaru->pengguna?->email,
                ],
                'kandidat' => [
                    'id_orang' => $k->orangKandidat->id_orang,
                    'nama' => $k->orangKandidat->nama_lengkap,
                    'punya_akun' => $k->orangKandidat->pengguna !== null,
                    'sebagai' => array_values(array_filter([
                        $k->orangKandidat->siswa !== null ? 'siswa' : null,
                        $k->orangKandidat->pegawai !== null ? 'pegawai' : null,
                    ])),
                ],
            ])->values(),
            'meta' => ['halaman' => $halaman->currentPage(), 'per_halaman' => $halaman->perPage(), 'total' => $halaman->total()],
            'filter' => ['status' => $status],
            'izin' => ['dapat_tinjau' => true],
        ]);
    }

    public function tautkan(Request $request, KecocokanOrang $kecocokan, KecocokanService $service): RedirectResponse
    {
        $catatan = $request->validate(['catatan' => ['nullable', 'string', 'max:255']])['catatan'] ?? null;

        try {
            $service->tautkan($kecocokan, $request->user(), $catatan);
        } catch (AturanDilanggar $e) {
            throw ValidationException::withMessages(['kecocokan' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Akun ditautkan ke orang yang sudah ada.');
    }

    public function biarkan(Request $request, KecocokanOrang $kecocokan, KecocokanService $service): RedirectResponse
    {
        $catatan = $request->validate(['catatan' => ['nullable', 'string', 'max:255']])['catatan'] ?? null;

        try {
            $service->biarkan($kecocokan, $request->user(), $catatan);
        } catch (AturanDilanggar $e) {
            throw ValidationException::withMessages(['kecocokan' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Ditandai sebagai orang berbeda.');
    }
}
