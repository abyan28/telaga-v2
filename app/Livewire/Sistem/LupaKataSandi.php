<?php

namespace App\Livewire\Sistem;

use App\Actions\Sistem\BatasFormulirEmail;
use App\Actions\Sistem\MintaAturUlangKataSandi;
use App\Rules\Turnstile;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Halaman "Lupa kata sandi". Pesan setelah dikirim selalu sama, apa pun status emailnya (alur 3).
 */
class LupaKataSandi extends Component
{
    public string $email = '';

    public string $turnstile = '';

    public bool $terkirim = false;

    /**
     * Memeriksa isian dan Turnstile, lalu mengirim email jika masih di bawah batas.
     */
    public function kirim(MintaAturUlangKataSandi $minta, BatasFormulirEmail $batas): void
    {
        $this->validate([
            'email' => ['required', 'email', 'max:255'],
            'turnstile' => ['required', new Turnstile(request()->ip())],
        ], ['turnstile.required' => Turnstile::PESAN], ['email' => 'email']);

        if ($batas->coba($this->email, request()->ip())) {
            $minta->handle($this->email);
        }

        $this->terkirim = true;
    }

    /**
     * Menampilkan halaman.
     */
    public function render(): View
    {
        return view('livewire.sistem.lupa-kata-sandi')->layout('components.layouts.publik', ['judul' => 'Lupa kata sandi']);
    }
}
