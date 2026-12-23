<?php

namespace App\Livewire\Sistem;

use App\Actions\Sistem\GantiKataSandi;
use App\Actions\Sistem\GantiUsername;
use App\Actions\Sistem\KeluarDariPerangkatLain;
use App\Actions\Sistem\MintaGantiEmail;
use App\Actions\Sistem\UsernameAkun;
use App\Http\SesiAkun;
use App\Models\Sistem\Akun;
use App\Support\Portal\AnakWali;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Halaman Akun di portal wali (spec 2.7, Task 14.26): Data Akun (termasuk nomor HP dan status), Anak Tertaut yang menaut ke
 * Profil Anak, dan Keamanan: ganti username, ubah kata sandi, ganti email, dan keluar dari semua perangkat. Semua perubahan lewat action Task 1.3, sama seperti Profil staf.
 * Nama dan nomor HP diubah sekolah lewat Akun Wali.
 */
class AkunPortal extends Component
{
    /** Dialog yang boleh dibuka dari halaman ini. */
    private const DIALOG = ['ganti-username', 'ganti-kata-sandi', 'ganti-email', 'keluar-perangkat'];

    public string $username = '';

    /** Hasil pengecekan username yang sedang diketik, lihat UsernameAkun. */
    public string $statusUsername = '';

    public string $kata_sandi_lama = '';

    public string $kata_sandi = '';

    public string $kata_sandi_confirmation = '';

    public string $email_baru = '';

    public string $kata_sandi_email = '';

    public string $kata_sandi_keluar = '';

    /**
     * Mengisi username dengan yang tersimpan.
     */
    public function mount(): void
    {
        $this->username = (string) $this->akun()->username;
    }

    /**
     * Mengecek ketersediaan username setiap kali isian berubah (live, ditunda 400 ms).
     */
    public function updatedUsername(UsernameAkun $pemeriksa): void
    {
        $this->resetErrorBag('username.username');
        $this->statusUsername = trim($this->username) === '' ? '' : $pemeriksa->status($this->username, $this->akun());
    }

    /**
     * Membuka dialog dengan isian dan galat yang bersih.
     */
    public function buka(string $dialog): void
    {
        abort_unless(in_array($dialog, self::DIALOG, true), 404);

        $this->resetErrorBag();
        $this->reset('kata_sandi_lama', 'kata_sandi', 'kata_sandi_confirmation', 'email_baru', 'kata_sandi_email', 'kata_sandi_keluar', 'statusUsername');
        $this->username = (string) $this->akun()->username;
        $this->dispatch('buka-dialog', id: $dialog);
    }

    /**
     * Mengganti username.
     */
    public function gantiUsername(GantiUsername $ganti): void
    {
        $this->jalankan('username', 'ganti-username', 'Username disimpan.', fn () => $ganti->handle($this->akun(), $this->username));
    }

    /**
     * Mengganti kata sandi, lalu mengeluarkan perangkat lain. Perangkat ini tetap masuk.
     */
    public function gantiKataSandi(GantiKataSandi $ganti): void
    {
        $this->jalankan('sandi', 'ganti-kata-sandi', 'Kata sandi diganti.', function () use ($ganti): void {
            $ganti->handle($this->akun(), [
                'kata_sandi_lama' => $this->kata_sandi_lama,
                'kata_sandi' => $this->kata_sandi,
                'kata_sandi_confirmation' => $this->kata_sandi_confirmation,
            ], session()->getId());
            SesiAkun::pertahankanPerangkatIni($this->akun()->refresh());
        });
    }

    /**
     * Meminta ganti email. Email baru berlaku setelah tautan konfirmasi di email baru ditekan.
     */
    public function gantiEmail(MintaGantiEmail $minta): void
    {
        $this->jalankan('email', 'ganti-email', 'Silakan cek email baru Anda untuk konfirmasi.', fn () => $minta->handle($this->akun(), [
            'email_baru' => $this->email_baru,
            'kata_sandi' => $this->kata_sandi_email,
        ]));
    }

    /**
     * Mengeluarkan akun dari semua perangkat lain. Perangkat ini tetap masuk.
     */
    public function keluarDariPerangkatLain(KeluarDariPerangkatLain $keluar): void
    {
        $this->jalankan('keluar', 'keluar-perangkat', 'Perangkat lain sudah dikeluarkan.', function () use ($keluar): void {
            $keluar->handle($this->akun(), $this->kata_sandi_keluar, session()->getId());
            SesiAkun::pertahankanPerangkatIni($this->akun()->refresh());
        });
    }

    /**
     * Menampilkan halaman.
     */
    public function render(AnakWali $anakWali): View
    {
        return view('livewire.sistem.akun-portal', [
            'akun' => $this->akun()->loadMissing('peran'),
            'daftarAnak' => $anakWali->daftar($this->akun()),
            'nomorHp' => $this->akun()->nomorHp(),
            'statusAkun' => match ($this->akun()->status) {
                Akun::STATUS_AKTIF => 'Aktif',
                Akun::STATUS_BELUM_AKTIF => 'Belum aktif',
                default => 'Nonaktif',
            },
        ]);
    }

    /**
     * Menjalankan action satu dialog. Galat aturan ditampilkan di bawah isian dialog itu saja (kunci diberi
     * awalan nama dialog agar galat dialog lain tidak ikut tampil), dan dialog tetap terbuka. Jika berhasil,
     * isian dikosongkan, dialog ditutup, dan pesan tampil sebagai toast.
     *
     * @param  Closure(): mixed  $kerja
     */
    private function jalankan(string $awalan, string $dialog, string $pesanBerhasil, Closure $kerja): void
    {
        $this->resetErrorBag();

        try {
            $kerja();
        } catch (ValidationException $galat) {
            foreach ($galat->errors() as $kunci => $pesan) {
                $this->addError("{$awalan}.{$kunci}", (string) $pesan[0]);
            }

            return;
        }

        $this->reset('kata_sandi_lama', 'kata_sandi', 'kata_sandi_confirmation', 'email_baru', 'kata_sandi_email', 'kata_sandi_keluar', 'statusUsername');
        $this->username = (string) $this->akun()->username;
        $this->dispatch('tutup-dialog', id: $dialog);
        $this->dispatch('toast', pesan: $pesanBerhasil, jenis: 'sukses');
    }

    /**
     * Akun yang sedang masuk.
     */
    private function akun(): Akun
    {
        $akun = Auth::user();
        assert($akun instanceof Akun);

        return $akun;
    }
}
