<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\OtpDitahan;
use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\OtpService;
use App\Services\Pengaturan\PengaturanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function __construct(
        private readonly PengaturanService $pengaturan,
        private readonly AuditLogger $audit,
        private readonly OtpService $otp,
    ) {}

    public function tampil(Request $request): Response
    {
        return Inertia::render('auth/login', [
            'status' => $request->session()->get('sukses'),
            'canResetPassword' => true,
        ]);
    }

    public function masuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $identitas = mb_strtolower(trim($data['email']));
        $kunci = 'login:'.hash('sha256', $identitas.'|'.$request->ip());
        $maks = (int) $this->pengaturan->ambil('login_maks_gagal', 5);

        if (RateLimiter::tooManyAttempts($kunci, $maks)) {
            $detik = RateLimiter::availableIn($kunci);
            $this->audit->catat('login', 'pengguna', null, AuditLogger::DITOLAK, ['sebab' => 'throttle']);

            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', ['seconds' => $detik]),
            ])->status(429);
        }

        $pengguna = $this->cariAkun($identitas);

        // Selalu lakukan satu verifikasi hash agar waktu respons tidak membedakan akun ada/tidak ada.
        if ($pengguna === null) {
            Hash::make($data['password']); // satu operasi hash, sama mahalnya dengan Hash::check
            $cocok = false;
        } else {
            $cocok = Hash::check($data['password'], $pengguna->kata_sandi);
        }

        if ($pengguna === null || ! $cocok) {
            RateLimiter::hit($kunci, 300);
            $this->audit->catat('login', 'pengguna', $pengguna?->getKey(), AuditLogger::GAGAL, ['sebab' => 'kredensial'], $pengguna);

            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        if (! $pengguna->aktif()) {
            $this->audit->catat('login', 'pengguna', $pengguna->getKey(), AuditLogger::DITOLAK, ['sebab' => 'status_akun'], $pengguna);

            throw ValidationException::withMessages([
                'email' => 'Akun Anda tidak dapat digunakan. Hubungi pihak sekolah.',
            ]);
        }

        if ($pengguna->email_verified_at === null) {
            // Kata sandi benar tetapi email belum diverifikasi: arahkan ke verifikasi OTP, bukan login.
            $request->session()->put('verifikasi.email', $pengguna->email);
            try {
                $this->otp->terbitkan($pengguna, 'verifikasi_email');
            } catch (OtpDitahan) {
                // kode sebelumnya masih berlaku; pengguna dapat memakainya atau menunggu jeda
            }

            return redirect()->route('verification.notice');
        }

        RateLimiter::clear($kunci);
        Auth::guard('web')->login($pengguna, $request->boolean('remember'));
        $request->session()->regenerate();

        $pengguna->forceFill(['terakhir_login_at' => Carbon::now()])->save();
        $this->audit->catat('login', 'pengguna', $pengguna->getKey(), AuditLogger::BERHASIL, [], $pengguna);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function keluar(Request $request): RedirectResponse
    {
        $id = $request->user()?->getKey();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($id !== null) {
            $this->audit->catat('logout', 'pengguna', $id, AuditLogger::BERHASIL, [], $id);
        }

        return redirect()->route('home');
    }

    /**
     * Pencarian akun berdasarkan email. Login via no. HP dan username ditambahkan di Task 1.26.
     */
    private function cariAkun(string $identitas): ?Pengguna
    {
        return Pengguna::query()->where('email', $identitas)->first();
    }
}
