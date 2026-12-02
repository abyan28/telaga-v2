<?php

namespace App\Livewire\Sistem;

use App\Actions\Sistem\AturUlangKataSandi as AturUlang;
use App\Http\SesiAkun;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Halaman pembuat kata sandi baru dari tautan "Lupa kata sandi".
 */
class AturUlangKataSandi extends Component
{
    #[Locked]
    public string $token = '';

    #[Locked, Url]
    public string $email = '';

    public string $kata_sandi = '';

    public string $kata_sandi_confirmation = '';

    /**
     * Menyimpan token dari alamat halaman.
     */
    public function mount(string $token): void
    {
        $this->token = $token;
    }

    /**
     * Mengganti kata sandi, lalu langsung masuk (Keputusan 5 spec 1.3).
     */
    public function simpan(AturUlang $aturUlang): mixed
    {
        $akun = $aturUlang->handle($this->token, $this->email, $this->only(['kata_sandi', 'kata_sandi_confirmation']));

        Auth::guard('web')->login($akun);
        session()->regenerate();

        return $this->redirect(SesiAkun::halamanAwal($akun));
    }

    /**
     * Menampilkan halaman.
     */
    public function render(): View
    {
        return view('livewire.sistem.atur-ulang-kata-sandi')->layout('components.layouts.publik', ['judul' => 'Kata sandi baru']);
    }
}
