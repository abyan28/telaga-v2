<?php

namespace App\Livewire\Pengumuman;

use App\Actions\Pengumuman\BacaPengumuman;
use App\Models\Pengumuman\Pengumuman;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Isi satu pengumuman di portal wali (alur 8): membukanya menandai dibaca. Hanya penerima pengumuman yang Terbit yang
 * dapat membukanya; selain itu halaman tidak ditemukan.
 */
class IsiPengumumanWali extends Component
{
    #[Locked]
    public int $idPengumuman = 0;

    /**
     * Memeriksa penerima dan mencatat waktu baca.
     */
    public function mount(Pengumuman $pengumuman, BacaPengumuman $baca): void
    {
        $akun = Auth::user();
        assert($akun instanceof Akun);

        try {
            $baca->handle($akun, $pengumuman);
        } catch (AuthorizationException) {
            abort(404);
        }

        $this->idPengumuman = $pengumuman->id;
    }

    /**
     * Menampilkan halaman.
     */
    public function render(): View
    {
        $pengumuman = Pengumuman::query()->with(['pembuat', 'lampiran'])->findOrFail($this->idPengumuman);

        return view('livewire.pengumuman.isi-pengumuman-wali', ['pengumuman' => $pengumuman])
            ->layout('components.layouts.portal', ['judul' => 'Pengumuman']);
    }
}
