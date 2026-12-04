<?php

namespace App\Livewire\Ppdb;

use App\Actions\Ppdb\DaftarAkunCalonWali;
use App\Actions\Ppdb\SyaratUsiaPpdb;
use App\Actions\Sistem\BatasFormulirEmail;
use App\Models\Ppdb\PeriodePpdb;
use App\Rules\Turnstile;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Halaman publik pendaftaran akun PPDB (alur 3 dan 5; spec 4.2). Pesan setelah dikirim selalu sama, apa pun keadaan
 * emailnya. Akun yang sudah masuk langsung ke daftar pendaftarannya.
 */
class DaftarAkunPpdb extends Component
{
    public string $nama = '';

    public string $email = '';

    public string $turnstile = '';

    public bool $terkirim = false;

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
            'turnstile' => ['required', new Turnstile(request()->ip())],
        ], ['turnstile.required' => Turnstile::PESAN], ['nama' => 'nama lengkap', 'email' => 'email']);

        if ($batas->coba($this->email, request()->ip())) {
            try {
                $daftar->handle(['nama' => $this->nama, 'email' => $this->email]);
            } catch (ValidationException $galat) {
                $this->setErrorBag($galat->validator->errors());

                return;
            }
        }

        $this->terkirim = true;
    }

    /**
     * Menampilkan halaman.
     */
    public function render(): View
    {
        $periode = PeriodePpdb::dibuka();
        $periode?->load(['tahunAjaran', 'dokumenWajib']);

        return view('livewire.ppdb.daftar-akun-ppdb', [
            'periode' => $periode,
            'syaratUsia' => $periode === null ? null : SyaratUsiaPpdb::kalimat($periode->tahunAjaran),
        ])->layout('components.layouts.masuk', ['judul' => 'Daftar PPDB']);
    }
}
