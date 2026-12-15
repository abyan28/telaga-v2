<?php

namespace App\Livewire\Sistem;

use App\Actions\Sistem\BatasFormulirEmail;
use App\Actions\Sistem\KirimTautanAktivasiUlang;
use App\Actions\Sistem\MasukAkun;
use App\Http\SesiAkun;
use App\Models\Sistem\Akun;
use App\Rules\Turnstile;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Halaman login bersama untuk staf dan wali di /login (ui 1, alur 3).
 */
class Login extends Component
{
    /** Kunci sesi yang menyimpan akun nonaktif otomatis yang baru saja memasukkan kata sandi benar. */
    private const KUNCI_AKTIVASI_ULANG = 'login.aktivasi_ulang';

    public string $identitas = '';

    public string $kata_sandi = '';

    public bool $ingat = false;

    /** Tampil jika akun nonaktif otomatis memasukkan kata sandi yang benar. */
    public bool $tawarkanAktivasiUlang = false;

    public bool $aktivasiUlangTerkirim = false;

    public string $turnstile = '';

    /**
     * Memeriksa isian lalu masuk. Pesan galat ditulis oleh action MasukAkun.
     */
    public function masuk(MasukAkun $masuk): mixed
    {
        $this->validate([
            'identitas' => ['required', 'string', 'max:255'],
            'kata_sandi' => ['required', 'string', 'max:255'],
        ], [], ['identitas' => 'email atau username', 'kata_sandi' => 'kata sandi']);

        $berhasil = $masuk->handle($this->identitas, $this->kata_sandi, $this->ingat, request()->ip());
        $this->reset('kata_sandi');

        if (! $berhasil) {
            session()->put(self::KUNCI_AKTIVASI_ULANG, [
                'akun_id' => $masuk->perluAktivasiUlang?->id,
                'sampai' => now()->addMinutes(15)->getTimestamp(),
            ]);
            $this->tawarkanAktivasiUlang = true;

            return null;
        }

        session()->regenerate();

        /** @var Akun $akun */
        $akun = Auth::user();
        SesiAkun::buangTujuanPanelStafBagiNonStaf($akun);

        return $this->redirectIntended(SesiAkun::halamanAwal($akun));
    }

    /**
     * Mengirim tautan aktivasi ulang ke akun nonaktif otomatis yang tadi memasukkan
     * kata sandi benar. Dilindungi Turnstile dan batas formulir email (arsi 4).
     */
    public function mintaAktivasiUlang(KirimTautanAktivasiUlang $kirim, BatasFormulirEmail $batas): void
    {
        $this->validate(['turnstile' => ['required', new Turnstile(request()->ip())]], ['turnstile.required' => Turnstile::PESAN]);

        $simpanan = session()->pull(self::KUNCI_AKTIVASI_ULANG);
        $akun = is_array($simpanan) && ($simpanan['sampai'] ?? 0) >= now()->getTimestamp()
            ? Akun::query()->find($simpanan['akun_id'] ?? null)
            : null;

        if ($akun !== null && $akun->nonaktifOtomatis()) {
            if (! $batas->coba($akun->email, request()->ip())) {
                // Simpanan dikembalikan agar percobaan berikutnya tetap mendapat pesan batas, bukan "cek email".
                session()->put(self::KUNCI_AKTIVASI_ULANG, $simpanan);
                $this->addError('batas', $batas->pesanTerlampaui($akun->email, request()->ip()));
                $this->turnstile = '';
                $this->dispatch('turnstile-ulang');

                return;
            }

            $kirim->handle($akun);
        }

        $this->aktivasiUlangTerkirim = true;
    }

    /**
     * Menampilkan halaman.
     */
    public function render(): View
    {
        return view('livewire.sistem.login')->layout('components.layouts.masuk', ['judul' => 'Masuk']);
    }
}
