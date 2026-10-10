<?php

namespace App\Http\Controllers\Auth;

use App\Enums\HasilOtp;
use App\Exceptions\OtpDitahan;
use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Models\TokenResetKataSandi;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\AkunService;
use App\Services\Auth\OtpService;
use App\Services\Pengaturan\PengaturanService;
use App\Support\Teks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pemulihan kata sandi: email -> OTP `reset_kata_sandi` -> token sekali pakai (disimpan di sesi, bukan URL)
 * -> kata sandi baru. Respons tidak membocorkan apakah email terdaftar (BR-AUTH-009, BR-AUTH-011).
 */
class LupaSandiController extends Controller
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly AkunService $akun,
        private readonly PengaturanService $pengaturan,
        private readonly AuditLogger $audit,
    ) {}

    public function tampil(Request $request): Response
    {
        return Inertia::render('auth/lupa-sandi', ['status' => $request->session()->get('info')]);
    }

    public function kirimKode(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:190']]);
        $email = mb_strtolower(trim($data['email']));

        $pengguna = Pengguna::query()->where('email', $email)->first();
        if ($pengguna !== null && $pengguna->aktif()) {
            try {
                $this->otp->terbitkan($pengguna, 'reset_kata_sandi');
            } catch (OtpDitahan) {
                // ditahan diam-diam: respons tetap sama agar tidak membocorkan akun
            }
        }

        $request->session()->put('reset.email', $email);
        $request->session()->forget('reset.token');

        return redirect()->route('password.kode')->with('info', trans('passwords.sent'));
    }

    public function tampilKode(Request $request): Response|RedirectResponse
    {
        $email = $request->session()->get('reset.email');
        if ($email === null) {
            return redirect()->route('password.request');
        }

        return Inertia::render('auth/lupa-sandi-kode', [
            'email_tersamar' => Teks::samarkanEmail($email),
            'jeda_kirim_ulang_detik' => (int) $this->pengaturan->ambil('otp_jeda_kirim_ulang_detik', 60),
            'ttl_menit' => (int) $this->pengaturan->ambil('otp_ttl_menit', 10),
            'status' => $request->session()->get('info'),
        ]);
    }

    public function verifikasiKode(Request $request): RedirectResponse
    {
        $data = $request->validate(['kode' => ['required', 'string', 'digits:6']]);
        $email = $request->session()->get('reset.email');
        $pengguna = $email === null ? null : Pengguna::query()->where('email', $email)->first();

        $pesan = 'Kode tidak valid atau sudah kedaluwarsa.';

        if ($pengguna === null || ! $pengguna->aktif()) {
            return back()->withErrors(['kode' => $pesan]);
        }

        if ($this->otp->verifikasi($pengguna, 'reset_kata_sandi', $data['kode']) !== HasilOtp::Valid) {
            return back()->withErrors(['kode' => $pesan]);
        }

        $token = Str::random(64);
        $ttl = (int) $this->pengaturan->ambil('reset_token_ttl_menit', 30);

        DB::transaction(function () use ($pengguna, $token, $ttl): void {
            TokenResetKataSandi::query()
                ->where('id_pengguna', $pengguna->getKey())
                ->whereNull('digunakan_pada')->whereNull('dibatalkan_pada')
                ->update(['dibatalkan_pada' => Carbon::now()]);

            TokenResetKataSandi::query()->create([
                'id_pengguna' => $pengguna->getKey(),
                'token_hash' => hash('sha256', $token),
                'berlaku_sampai' => Carbon::now()->addMinutes($ttl),
            ]);
        });

        $request->session()->put('reset.token', $token);

        return redirect()->route('password.reset');
    }

    public function tampilAtur(Request $request): Response|RedirectResponse
    {
        if ($this->tokenAktif($request) === null) {
            return redirect()->route('password.request')->withErrors(['email' => trans('passwords.token')]);
        }

        return Inertia::render('auth/atur-sandi', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function atur(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        $token = $this->tokenAktif($request);
        $pengguna = $token === null ? null : Pengguna::query()->find($token->id_pengguna);

        if ($token === null || $pengguna === null || ! $pengguna->aktif()) {
            return redirect()->route('password.request')->withErrors(['email' => trans('passwords.token')]);
        }

        DB::transaction(function () use ($token, $pengguna, $data): void {
            // klaim token secara atomik: hanya satu permintaan yang menang
            $klaim = TokenResetKataSandi::query()
                ->whereKey($token->getKey())
                ->whereNull('digunakan_pada')
                ->update(['digunakan_pada' => Carbon::now()]);

            if ($klaim !== 1) {
                abort(409, 'Token sudah dipakai.');
            }

            $pengguna->password = $data['password'];
            if ($pengguna->email_verified_at === null) {
                $pengguna->email_verified_at = Carbon::now(); // OTP email yang valid membuktikan kendali atas email
            }
            $pengguna->save();

            $this->akun->cabutSemuaSesi($pengguna);
            $this->audit->catat('akun.reset_kata_sandi', 'pengguna', $pengguna->getKey(), AuditLogger::BERHASIL, [], $pengguna);
        });

        $request->session()->forget(['reset.email', 'reset.token']);

        return redirect()->route('login')->with('sukses', trans('passwords.reset'));
    }

    private function tokenAktif(Request $request): ?TokenResetKataSandi
    {
        $token = $request->session()->get('reset.token');
        if (! is_string($token) || $token === '') {
            return null;
        }

        return TokenResetKataSandi::query()
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('digunakan_pada')
            ->whereNull('dibatalkan_pada')
            ->where('berlaku_sampai', '>', Carbon::now())
            ->first();
    }
}
