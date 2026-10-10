<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Services\Notifikasi\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Notifikasi portal milik pengguna yang sedang login. Hanya milik sendiri; akses ke notifikasi orang
 * lain diperlakukan sebagai tidak ada (404) agar keberadaannya tidak bocor.
 */
class NotifikasiController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasi) {}

    public function index(Request $request): Response
    {
        $pengguna = $request->user();
        $filter = $request->validate(['hanya_belum_dibaca' => ['nullable', 'boolean']]);

        $kueri = Notifikasi::query()->where('id_pengguna', $pengguna->getKey())->orderByDesc('id_notifikasi');
        if (! empty($filter['hanya_belum_dibaca'])) {
            $kueri->whereNull('dibaca_pada');
        }

        $halaman = $kueri->paginate(20)->withQueryString();

        return Inertia::render('notifikasi/index', [
            'data' => $halaman->getCollection()->map(fn (Notifikasi $n) => [
                'id_notifikasi' => $n->id_notifikasi,
                'jenis' => $n->jenis,
                'judul' => $n->judul,
                'isi' => $n->isi,
                'tautan' => $n->tautan,
                'dibaca' => $n->dibaca_pada !== null,
                'waktu' => $n->created_at?->toIso8601String(),
            ])->values(),
            'meta' => ['halaman' => $halaman->currentPage(), 'per_halaman' => $halaman->perPage(), 'total' => $halaman->total()],
            'filter' => ['hanya_belum_dibaca' => (bool) ($filter['hanya_belum_dibaca'] ?? false)],
            'izin' => ['dapat_tandai_dibaca' => true],
            'belum_dibaca' => $this->notifikasi->jumlahBelumDibaca($pengguna),
        ]);
    }

    public function baca(Request $request, Notifikasi $notifikasi): RedirectResponse
    {
        abort_unless($notifikasi->id_pengguna === $request->user()->getKey(), 404);

        $this->notifikasi->tandaiDibaca($notifikasi);

        return back();
    }

    public function bacaSemua(Request $request): RedirectResponse
    {
        $this->notifikasi->tandaiSemuaDibaca($request->user());

        return back();
    }
}
