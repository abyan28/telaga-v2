<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use App\Models\ProfilSekolah;
use App\Services\Notifikasi\NotifikasiService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Props bersama sesuai kontrak `api-contract-conventions.md` §3. Hanya field yang boleh dilihat
     * pengguna; model penuh tidak pernah dikirim (kata sandi/token tersembunyi di model dan tidak dipakai di sini).
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var Pengguna|null $pengguna */
        $pengguna = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'pengguna' => $pengguna === null ? null : [
                    'id_pengguna' => $pengguna->id_pengguna,
                    'nama' => $pengguna->name,
                    'email' => $pengguna->email,
                    'email_terverifikasi' => $pengguna->email_verified_at !== null,
                    'role' => $pengguna->kodeRole(),
                ],
                // Hanya petunjuk tampilan UI; keamanan tetap di backend (BR-ID-014).
                'izin' => $pengguna === null ? [] : array_keys($pengguna->petaIzin()),
                // Kompatibilitas halaman bawaan starter kit; dihapus setelah Task 1.18.
                'user' => $pengguna,
            ],
            'flash' => [
                'sukses' => $request->session()->get('sukses'),
                'galat' => $request->session()->get('galat'),
                'info' => $request->session()->get('info'),
            ],
            'notifikasi' => [
                'belum_dibaca' => $pengguna === null ? 0 : app(NotifikasiService::class)->jumlahBelumDibaca($pengguna),
            ],
            'tahun_ajaran_aktif' => null,
            'profil_sekolah' => [
                'nama' => ProfilSekolah::query()->value('nama_sekolah') ?? config('app.name'),
                'logo' => null,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
