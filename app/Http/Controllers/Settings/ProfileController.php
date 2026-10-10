<?php

namespace App\Http\Controllers\Settings;

use App\Exceptions\OtpDitahan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Services\Auth\OtpService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, OtpService $otp): RedirectResponse
    {
        $pengguna = $request->user();
        $emailBaru = mb_strtolower($request->validated('email'));

        if ($emailBaru !== $pengguna->email) {
            // Email baru wajib diverifikasi ulang dengan OTP sebelum akun dapat dipakai lagi (BR-ID-009).
            $pengguna->forceFill(['email' => $emailBaru, 'email_verified_at' => null])->save();
            $request->session()->put('verifikasi.email', $emailBaru);

            try {
                $otp->terbitkan($pengguna, 'verifikasi_email');
            } catch (OtpDitahan) {
                // kode sebelumnya masih berlaku
            }

            return redirect()->route('verification.notice');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Profil diperbarui.']);

        return to_route('profile.edit');
    }
}
