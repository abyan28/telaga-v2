<?php

namespace App\Http\Controllers\Sistem;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Tombol Keluar di portal wali. Panel staf memakai tombol keluar Filament,
 * yang juga diarahkan ke halaman login bersama (KeluarFilament).
 */
class KeluarController
{
    /**
     * Mengakhiri sesi, lalu kembali ke halaman login.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
