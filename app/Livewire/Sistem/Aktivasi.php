<?php

namespace App\Livewire\Sistem;

use App\Actions\Sistem\AktifkanAkun;
use App\Actions\Sistem\UsernameAkun;
use App\Enums\Sistem\JenisToken;
use App\Http\SesiAkun;
use App\Models\Sistem\Akun;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Halaman aktivasi akun dan aktivasi ulang dari tautan email (alur 3, Tautan aktivasi).
 */
class Aktivasi extends Component
{
    /** Status isian username yang dikosongkan: username awal tetap dipakai. */
    public const USERNAME_KOSONG = 'kosong';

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

    /** Username awal dari email, dipakai jika isian dikosongkan. */
    #[Locked]
    public string $usernameAwal = '';

    #[Locked]
    public int $akunId = 0;

    public string $username = '';

    /** Hasil pengecekan username yang sedang diketik, lihat UsernameAkun. Kosong sebelum diketik. */
    public string $statusUsername = '';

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
        $this->akunId = $tautan->akun->id;
        $this->usernameAwal = $tautan->akun->username;
        $this->username = $tautan->akun->username;
    }

    /**
     * Mengecek ketersediaan username setiap kali isian berubah (Livewire live, ditunda 400 ms).
     */
    public function updatedUsername(UsernameAkun $pemeriksa): void
    {
        $this->statusUsername = trim($this->username) === ''
            ? self::USERNAME_KOSONG
            : $pemeriksa->status($this->username, Akun::query()->find($this->akunId));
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
