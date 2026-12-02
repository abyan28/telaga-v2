<?php

namespace App\Livewire\Sistem;

use App\Actions\Sistem\KonfirmasiGantiEmail;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Halaman konfirmasi email baru dari tautan yang dikirim ke email baru (alur 3).
 */
class KonfirmasiEmail extends Component
{
    #[Locked]
    public string $token = '';

    #[Locked]
    public bool $berlaku = false;

    #[Locked]
    public string $emailBaru = '';

    public bool $selesai = false;

    /**
     * Membaca tautan. Tautan yang tidak berlaku menampilkan pesan, bukan tombol.
     */
    public function mount(string $token, KonfirmasiGantiEmail $konfirmasi): void
    {
        $this->token = $token;
        $tautan = $konfirmasi->tautanBerlaku($token);

        $this->berlaku = $tautan !== null;
        $this->emailBaru = (string) $tautan?->email_tujuan;
    }

    /**
     * Mengganti email akun.
     */
    public function konfirmasi(KonfirmasiGantiEmail $konfirmasi): void
    {
        $konfirmasi->handle($this->token);

        $this->selesai = true;
    }

    /**
     * Menampilkan halaman.
     */
    public function render(): View
    {
        return view('livewire.sistem.konfirmasi-email')->layout('components.layouts.publik', ['judul' => 'Konfirmasi email']);
    }
}
