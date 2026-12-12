<?php

namespace App\Livewire\Ppdb;

use App\Actions\Ppdb\DaftarAkunCalonWali;
use App\Actions\Sistem\AturanIsianAkun;
use App\Actions\Sistem\BatasFormulirEmail;
use App\Models\Ppdb\PeriodePpdb;
use App\Rules\Turnstile;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Halaman publik pendaftaran akun PPDB (alur 3 dan 5; spec 4.2). Email yang sudah punya akun Aktif langsung diberi
 * tahu; selain itu diarahkan mengecek email. Akun yang sudah masuk langsung ke daftar pendaftarannya.
 */
class DaftarAkunPpdb extends Component
{
    public string $nama = '';

    public string $email = '';

    public string $no_hp = '';

    public string $turnstile = '';

    public bool $terkirim = false;

    public bool $sudahPunyaAkun = false;

    /**
     * Akun yang sudah masuk tidak perlu mendaftar akun lagi.
     */
    public function mount(): void
    {
        if (Auth::check()) {
            $this->redirectRoute('portal.pendaftaran');
        }
    }

    /**
     * Memeriksa isian dan Turnstile, lalu mendaftarkan akun jika masih di bawah batas formulir email.
     */
    public function kirim(DaftarAkunCalonWali $daftar, BatasFormulirEmail $batas): void
    {
        $this->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'no_hp' => AturanIsianAkun::noHpWajib(),
            'turnstile' => ['required', new Turnstile(request()->ip())],
        ], ['turnstile.required' => Turnstile::PESAN] + AturanIsianAkun::pesanNoHp(), ['nama' => 'nama lengkap', 'email' => 'email', 'no_hp' => 'nomor HP']);

        if (! $batas->coba($this->email, request()->ip())) {
            $this->addError('email', $batas->pesanTerlampaui($this->email, request()->ip()));
            $this->buatUlangTurnstile();

            return;
        }

        try {
            $this->sudahPunyaAkun = $daftar->handle(['nama' => $this->nama, 'email' => $this->email, 'no_hp' => $this->no_hp]);
        } catch (ValidationException $galat) {
            $this->setErrorBag($galat->validator->errors());
            $this->buatUlangTurnstile();

            return;
        }

        $this->terkirim = true;
    }

    /**
     * Membuat ulang Turnstile saat formulir tetap terbuka, karena satu jawabannya hanya berlaku sekali.
     */
    private function buatUlangTurnstile(): void
    {
        $this->turnstile = '';
        $this->dispatch('turnstile-ulang');
    }

    /**
     * Menampilkan halaman.
     */
    public function render(): View
    {
        return view('livewire.ppdb.daftar-akun-ppdb', [
            'periode' => PeriodePpdb::dibuka(),
        ])->layout('components.layouts.masuk', ['judul' => 'Daftar PPDB']);
    }
}
