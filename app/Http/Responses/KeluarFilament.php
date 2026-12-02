<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Setelah keluar dari panel staf, pengguna kembali ke halaman login bersama /login.
 */
class KeluarFilament implements LogoutResponse
{
    /**
     * Mengarahkan ke halaman login.
     *
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        return redirect()->route('login');
    }
}
