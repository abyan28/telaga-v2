<?php

namespace App\Http\Controllers\Auth;

use App\Enums\HasilOtp;
use App\Exceptions\OtpDitahan;
use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\OtpService;
use App\Services\Pengaturan\PengaturanService;
use App\Support\Teks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class VerifikasiEmailController extends Controller
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly PengaturanService $pengaturan,
        private readonly AuditLogger $audit,
    ) {}

    public function tampil(Request $request): Response|RedirectResponse
    {
        $email = $this->emailTertunda($request);
        if ($email === null) {
            return redirect()->route('login');
        }

        return Inertia::render('auth/verifikasi-otp', [
            'email_tersamar' => Teks::samarkanEmail($email),
            'jeda_kirim_ulang_detik' => (int) $this->pengaturan->ambil('otp_jeda_kirim_ulang_detik', 60),
            'ttl_menit' => (int) $this->pengaturan->ambil('otp_ttl_menit', 10),
            'status' => $request->session()->get('info'),
        ]);
    }

    public function verifikasi(Request $request): RedirectResponse
    {
        $data = $request->validate(['kode' => ['required', 'string', 'digits:6']]);

        $email = $this->emailTertunda($request);
        $pengguna = $email === null ? null : Pengguna::query()->where('email', $email)->first();

        $pesan = 'Kode tidak valid atau sudah kedaluwarsa. Minta kode baru bila perlu.';

        if ($pengguna === null) {
            return back()->withErrors(['kode' => $pesan]);
        }

        if ($this->otp->verifikasi($pengguna, 'verifikasi_email', $data['kode']) !== HasilOtp::Valid) {
            return back()->withErrors(['kode' => $pesan]);
        }

        $pengguna->forceFill(['email_verified_at' => Carbon::now()])->save();
        $this->audit->catat('akun.verifikasi_email', 'pengguna', $pengguna->getKey(), AuditLogger::BERHASIL, [], $pengguna);
        $request->session()->forget('verifikasi.email');

        if ($request->user()?->is($pengguna)) {
            return redirect()->intended(route('dashboard', absolute: false))->with('sukses', 'Email berhasil diverifikasi.');
        }

        return redirect()->route('login')->with('sukses', 'Email berhasil diverifikasi. Silakan masuk.');
    }

    public function kirimUlang(Request $request): RedirectResponse
    {
        $email = $this->emailTertunda($request);
        $pengguna = $email === null ? null : Pengguna::query()->where('email', $email)->whereNull('email_verified_at')->first();

        if ($pengguna !== null) {
            try {
                $this->otp->terbitkan($pengguna, 'verifikasi_email');
            } catch (OtpDitahan $e) {
                return back()->withErrors(['kode' => "Mohon tunggu {$e->detikTunggu} detik sebelum meminta kode baru."]);
            }
        }

        return back()->with('info', 'Jika email terdaftar, kode baru telah dikirim.');
    }

    private function emailTertunda(Request $request): ?string
    {
        return $request->session()->get('verifikasi.email') ?? $request->user()?->email;
    }
}
