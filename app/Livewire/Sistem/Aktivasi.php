<?php

namespace App\Livewire\Sistem;

use App\Actions\Sistem\AktifkanAkun;
use App\Enums\Sistem\JenisToken;
use App\Http\SesiAkun;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Halaman aktivasi akun dan aktivasi ulang dari tautan email (alur 3, Tautan aktivasi).
 */
class Aktivasi extends Component
{
    #[Locked]
    public string $token = '';

    #[Locked]
    public bool $berlaku = false;

    #[Locked]
    public bool $ulang = false;

    #[Locked]
    public bool $punyaKataSandi = false;

    #[Locked]
    public string $nama = '';

    #[Locked]
    public string $email = '';

    public string $username = '';

    public string $kata_sandi = '';

    public string $kata_sandi_confirmation = '';

    /**
     * Membaca tautan. Tautan yang tidak berlaku menampilkan pesan, bukan formulir.
     */
    public function mount(string $token, AktifkanAkun $aktifkan): void
    {
        $this->token = $token;
        $tautan = $aktifkan->tautanBerlaku($token);

        if ($tautan === null) {
            return;
        }

        $this->berlaku = true;
        $this->ulang = $tautan->jenis === JenisToken::AktivasiUlang;
        $this->punyaKataSandi = $tautan->akun->password !== null;
        $this->nama = $tautan->akun->nama;
        $this->email = $tautan->akun->email;
        $this->username = (string) $tautan->akun->username;
    }

    /**
     * Mengaktifkan akun, lalu langsung masuk (Keputusan 5 spec 1.3).
     */
    public function aktifkan(AktifkanAkun $aktifkan): mixed
    {
        $akun = $aktifkan->handle($this->token, $this->only(['username', 'kata_sandi', 'kata_sandi_confirmation']));

        Auth::guard('web')->login($akun);
        session()->regenerate();

        return $this->redirect(SesiAkun::halamanAwal($akun));
    }

    /**
     * Menampilkan halaman.
     */
    public function render(): View
    {
        return view('livewire.sistem.aktivasi')->layout('components.layouts.publik', ['judul' => 'Aktivasi akun']);
    }
}
