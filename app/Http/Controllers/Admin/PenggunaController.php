<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AturanDilanggar;
use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Models\Role;
use App\Services\Auth\AkunService;
use App\Services\Auth\RoleService;
use App\Services\Auth\UndanganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kelola akun: daftar, undangan staf, status akun, dan role. Setiap rute dilindungi permission
 * (middleware `can:`); aturan lanjutan ada di layanan (tidak ada kenaikan role sendiri, minimal dua Admin Utama).
 */
class PenggunaController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([Pengguna::STATUS_AKTIF, Pengguna::STATUS_DITANGGUHKAN, Pengguna::STATUS_DINONAKTIFKAN])],
            'role' => ['nullable', 'string', 'max:50'],
        ]);

        $query = Pengguna::query()->with(['orang:id_orang,nama_lengkap', 'roles:id_role,kode,nama'])->orderBy('id_pengguna');

        if (! empty($filter['q'])) {
            $q = $filter['q'];
            $query->where(fn ($w) => $w->where('email', 'like', "%{$q}%")
                ->orWhereHas('orang', fn ($o) => $o->where('nama_lengkap', 'like', "%{$q}%")));
        }
        if (! empty($filter['status'])) {
            $query->where('status_akun', $filter['status']);
        }
        if (! empty($filter['role'])) {
            $query->whereHas('roles', fn ($r) => $r->where('kode', $filter['role']));
        }

        $halaman = $query->paginate(25)->withQueryString();
        /** @var Pengguna $pelaku */
        $pelaku = $request->user();

        return Inertia::render('admin/pengguna/index', [
            'data' => $halaman->getCollection()->map(fn (Pengguna $p) => [
                'id_pengguna' => $p->id_pengguna,
                'nama' => $p->orang->nama_lengkap,
                'email' => $p->email,
                'status_akun' => $p->status_akun,
                'email_terverifikasi' => $p->email_verified_at !== null,
                'role' => $p->roles->map(fn (Role $r) => ['kode' => $r->kode, 'nama' => $r->nama])->values(),
            ])->values(),
            'meta' => ['halaman' => $halaman->currentPage(), 'per_halaman' => $halaman->perPage(), 'total' => $halaman->total()],
            'filter' => ['q' => $filter['q'] ?? null, 'status' => $filter['status'] ?? null, 'role' => $filter['role'] ?? null],
            'izin' => [
                'dapat_undang' => $pelaku->punyaIzin('identitas.pengguna.undang'),
                'dapat_ubah_status' => $pelaku->punyaIzin('identitas.pengguna.ubah_status'),
                'dapat_kelola_role' => $pelaku->punyaIzin('identitas.role.kelola'),
            ],
            'role_tersedia' => Role::query()->orderBy('id_role')->get(['kode', 'nama'])->map(fn ($r) => ['kode' => $r->kode, 'nama' => $r->nama])->values(),
        ]);
    }

    public function undang(Request $request, UndanganService $undangan): RedirectResponse
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'kode_role' => ['required', 'string', Rule::exists('role', 'kode')],
            'id_orang' => ['nullable', 'integer', Rule::exists('orang', 'id_orang')],
        ]);

        try {
            $undangan->kirim($request->user(), $data['nama_lengkap'], $data['email'], $data['kode_role'], $data['id_orang'] ?? null);
        } catch (AturanDilanggar $e) {
            throw ValidationException::withMessages(['email' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Undangan dikirim.');
    }

    public function ubahStatus(Request $request, Pengguna $pengguna, AkunService $akun): RedirectResponse
    {
        $data = $request->validate([
            'status_akun' => ['required', Rule::in([Pengguna::STATUS_AKTIF, Pengguna::STATUS_DITANGGUHKAN, Pengguna::STATUS_DINONAKTIFKAN])],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        try {
            $akun->ubahStatus($pengguna, $data['status_akun'], $request->user(), $data['alasan']);
        } catch (AturanDilanggar $e) {
            throw ValidationException::withMessages(['status_akun' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Status akun diperbarui.');
    }

    public function beriRole(Request $request, Pengguna $pengguna, RoleService $role): RedirectResponse
    {
        $data = $request->validate(['kode_role' => ['required', 'string', Rule::exists('role', 'kode')]]);

        try {
            $role->beri($pengguna, Role::query()->where('kode', $data['kode_role'])->firstOrFail(), $request->user());
        } catch (AturanDilanggar $e) {
            throw ValidationException::withMessages(['kode_role' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Role diberikan.');
    }

    public function cabutRole(Request $request, Pengguna $pengguna, Role $role, RoleService $service): RedirectResponse
    {
        try {
            $service->cabut($pengguna, $role, $request->user());
        } catch (AturanDilanggar $e) {
            throw ValidationException::withMessages(['kode_role' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Role dicabut.');
    }
}
