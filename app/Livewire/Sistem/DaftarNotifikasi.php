<?php

namespace App\Livewire\Sistem;

use App\Actions\Sistem\KelolaNotifikasiAkun;
use App\Models\Sistem\Akun;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Halaman daftar notifikasi milik akun yang sedang masuk (alur 12), dipakai portal wali dan panel staf.
 * Membuka notifikasi menandainya sudah dibaca dan membawa pengguna ke halaman tujuan.
 */
class DaftarNotifikasi extends Component
{
    use WithPagination;

    /** Peristiwa Livewire saat notifikasi ditandai dibaca, agar lonceng dan daftar memperbarui angkanya. */
    public const PERISTIWA_DIBACA = 'notifikasi-dibaca';

    /**
     * Akun yang sedang masuk.
     */
    private function akun(): Akun
    {
        $akun = Auth::user();
        abort_unless($akun instanceof Akun, 403);

        return $akun;
    }

    /**
     * Menandai semua notifikasi sudah dibaca.
     */
    public function tandaiSemua(KelolaNotifikasiAkun $kelola): void
    {
        $kelola->tandaiSemuaDibaca($this->akun());
        $this->dispatch(self::PERISTIWA_DIBACA)->to(LoncengNotifikasi::class);
    }

    /**
     * Lonceng menandai semua dibaca: daftar digambar ulang.
     */
    #[On(self::PERISTIWA_DIBACA)]
    public function segarkan(): void {}

    /**
     * Membuka satu notifikasi: ditandai dibaca, lalu menuju halaman tujuannya jika ada.
     */
    public function buka(KelolaNotifikasiAkun $kelola, string $id): void
    {
        $url = $kelola->buka($this->akun(), $id);

        if ($url !== null) {
            $this->redirect($url, navigate: false);
        }
    }

    /**
     * Menampilkan daftar.
     */
    public function render(KelolaNotifikasiAkun $kelola): View
    {
        $akun = $this->akun();

        return view('livewire.sistem.daftar-notifikasi', [
            'notifikasi' => $kelola->daftar($akun),
            'jumlahBelumDibaca' => $kelola->jumlahBelumDibaca($akun),
        ]);
    }
}
