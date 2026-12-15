<?php

namespace App\Http;

use App\Models\Sistem\Akun;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

/**
 * Bantuan sesi untuk halaman yang mengganti kata sandi atau mengeluarkan perangkat lain.
 */
class SesiAkun
{
    /**
     * Menjaga perangkat yang sedang dipakai tetap masuk setelah kata sandi atau
     * remember_token akun berubah. Tanpa ini, AuthenticateSession ikut mengeluarkan
     * perangkat ini, dan cookie "ingat saya" di perangkat ini tidak berlaku lagi.
     */
    public static function pertahankanPerangkatIni(Akun $akun): void
    {
        /** @var SessionGuard $guard */
        $guard = Auth::guard('web');

        session()->put('password_hash_web', $guard->hashPasswordForCookie($akun->getAuthPassword()));

        if (request()->hasCookie($guard->getRecallerName())) {
            Cookie::queue(Cookie::make(
                $guard->getRecallerName(),
                $akun->getAuthIdentifier().'|'.$akun->getRememberToken().'|'.$guard->hashPasswordForCookie($akun->getAuthPassword()),
                $akun->lamaIngatSaya(),
            ));
        }
    }

    /**
     * Membuang tujuan tersimpan (url.intended) yang pasti ditolak untuk akun ini: alamat di bawah panel staf
     * (/staf) bagi akun tanpa peran staf. Tujuan itu dapat tertinggal dari pengguna sebelumnya di peramban yang sama,
     * misalnya staf yang keluar lalu menekan Back. Tanpa ini, wali yang masuk sesudahnya melihat galat 403.
     * Setelah dibuang, redirectIntended() jatuh ke halamanAwal().
     */
    public static function buangTujuanPanelStafBagiNonStaf(Akun $akun): void
    {
        $tujuan = session('url.intended');

        if (! is_string($tujuan) || $akun->punyaPeranStaf()) {
            return;
        }

        $jalur = (string) parse_url($tujuan, PHP_URL_PATH);

        if ($jalur === '/staf' || str_starts_with($jalur, '/staf/')) {
            session()->forget('url.intended');
        }
    }

    /**
     * Ke mana akun diarahkan setelah masuk: panel staf jika punya peran staf, formulir PPDB jika belum punya peran apa pun
     * (calon wali yang mendaftar lewat PPDB, spec 4.2), selain itu portal.
     */
    public static function halamanAwal(Akun $akun): string
    {
        return match (true) {
            $akun->punyaPeranStaf() => url('/staf'),
            ! $akun->peran()->exists() => route('portal.pendaftaran'),
            default => route('portal.beranda'),
        };
    }
}
