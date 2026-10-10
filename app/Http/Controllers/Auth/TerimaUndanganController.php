<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\AturanDilanggar;
use App\Http\Controllers\Controller;
use App\Services\Auth\UndanganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TerimaUndanganController extends Controller
{
    public function __construct(private readonly UndanganService $undangan) {}

    public function tampil(string $token): Response|RedirectResponse
    {
        $undangan = $this->undangan->cari($token);
        if ($undangan === null) {
            return redirect()->route('login')->withErrors(['email' => 'Undangan tidak valid atau sudah kedaluwarsa. Minta undangan baru ke pihak sekolah.']);
        }

        return Inertia::render('auth/terima-undangan', [
            'token' => $token,
            'nama' => $undangan->orang->nama_lengkap,
            'email' => $undangan->email,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function simpan(Request $request, string $token): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        try {
            $this->undangan->terima($token, $data['password']);
        } catch (AturanDilanggar $e) {
            throw ValidationException::withMessages(['password' => $e->getMessage()]);
        }

        return redirect()->route('login')->with('sukses', 'Akun berhasil dibuat. Silakan masuk.');
    }
}
