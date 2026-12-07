<?php

namespace App\Livewire\Pengumuman;

use App\Models\Sistem\Akun;
use App\Support\Pengumuman\PengumumanWali;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Halaman Pengumuman di portal wali (alur 8, ui 8): daftar pengumuman Terbit untuk akun, terbaru di atas, dengan tanda
 * Baru untuk yang belum dibuka dan Diperbarui untuk yang diubah setelah terbit. Tampil bertahap agar ringan di ponsel.
 */
class DaftarPengumumanWali extends Component
{
    /** Jumlah pengumuman yang tampil per tahap. */
    public const PER_TAHAP = 15;

    /** Jumlah pengumuman yang sedang ditampilkan. */
    public int $batas = self::PER_TAHAP;

    /**
     * Menampilkan tahap berikutnya.
     */
    public function muatLagi(): void
    {
        $this->batas += self::PER_TAHAP;
    }

    /**
     * Menampilkan halaman.
     */
    public function render(PengumumanWali $pembaca): View
    {
        $akun = Auth::user();
        assert($akun instanceof Akun);
        $daftar = $pembaca->untuk($akun)->limit($this->batas + 1)->get();

        return view('livewire.pengumuman.daftar-pengumuman-wali', [
            'daftar' => $daftar->take($this->batas),
            'adaLagi' => $daftar->count() > $this->batas,
        ])->layout('components.layouts.portal', ['judul' => 'Pengumuman']);
    }
}
