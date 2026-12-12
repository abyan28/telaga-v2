<?php

namespace App\Livewire\Sistem;

use App\Actions\Sistem\BatasFormulirEmail;
use App\Actions\Sistem\MintaAturUlangKataSandi;
use App\Rules\Turnstile;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Halaman "Lupa kata sandi" (alur 3). Layar memberi tahu apakah email terdaftar, tetapi tidak status akunnya.
 */
class LupaKataSandi extends Component
{
    public string $email = '';

    public string $turnstile = '';

    public bool $terkirim = false;

    /**
     * Memeriksa isian dan Turnstile, lalu mengirim email jika masih di bawah batas. Email yang tidak terdaftar dan
     * permintaan yang melewati batas ditampilkan di isian email, dan formulirnya tetap terbuka.
     */
    public function kirim(MintaAturUlangKataSandi $minta, BatasFormulirEmail $batas): void
    {
        $this->validate([
            'email' => ['required', 'email', 'max:255'],
            'turnstile' => ['required', new Turnstile(request()->ip())],
        ], ['turnstile.required' => Turnstile::PESAN], ['email' => 'email']);

        if (! $batas->coba($this->email, request()->ip())) {
            $this->tolak($batas->pesanTerlampaui($this->email, request()->ip()));

            return;
        }

        if (! $minta->handle($this->email)) {
            $this->tolak('Email ini belum terdaftar. Periksa ejaannya, atau hubungi sekolah jika lupa email yang dipakai.');

            return;
        }

        $this->terkirim = true;
    }

    /**
     * Menampilkan pesan di isian email dan membuat ulang Turnstile, karena satu jawabannya hanya berlaku sekali.
     */
    private function tolak(string $pesan): void
    {
        $this->addError('email', $pesan);
        $this->turnstile = '';
        $this->dispatch('turnstile-ulang');
    }

    /**
     * Menampilkan halaman.
     */
    public function render(): View
    {
        return view('livewire.sistem.lupa-kata-sandi')->layout('components.layouts.masuk', ['judul' => 'Lupa kata sandi']);
    }
}
