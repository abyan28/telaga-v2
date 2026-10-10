<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\OtpDitahan;
use App\Http\Controllers\Controller;
use App\Services\Auth\AkunService;
use App\Services\Auth\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pendaftaran mandiri wali murid. Respons sama persis untuk email baru dan email yang sudah terdaftar
 * (BR-ID-015, BR-AUTH-011); email yang sudah ada tidak diberi tahu keberadaannya.
 */
class DaftarController extends Controller
{
    public function __construct(
        private readonly AkunService $akun,
        private readonly OtpService $otp,
    ) {}

    public function tampil(): Response
    {
        return Inertia::render('auth/daftar', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        $pengguna = $this->akun->daftarWali($data['nama_lengkap'], $data['email'], $data['password']);

        if ($pengguna !== null) {
            try {
                $this->otp->terbitkan($pengguna, 'verifikasi_email');
            } catch (OtpDitahan) {
                // tidak mungkin pada akun baru; abaikan agar respons tetap seragam
            }
        }

        $request->session()->put('verifikasi.email', mb_strtolower(trim($data['email'])));

        return redirect()->route('verification.notice');
    }
}
