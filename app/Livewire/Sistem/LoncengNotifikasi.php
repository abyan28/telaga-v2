<?php

namespace App\Livewire\Sistem;

use App\Actions\Sistem\KelolaNotifikasiAkun;
use App\Models\Sistem\Akun;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Lonceng notifikasi di bilah atas panel staf dan portal wali (alur 12): jumlah belum dibaca,
 * daftar terbaru, tandai semua dibaca, dan buka notifikasi menuju halaman tujuannya.
 * Menyegarkan diri setiap 60 detik. Tampilannya komponen `x-lonceng-notifikasi`.
 */
class LoncengNotifikasi extends Component
{
    /** Alamat halaman daftar notifikasi. */
    public string $urlSemua = '';

    /**
     * Akun yang sedang masuk, atau null untuk tamu.
     */
    private function akun(): ?Akun
    {
        $akun = Auth::user();

        return $akun instanceof Akun ? $akun : null;
    }

    /**
     * Menandai semua notifikasi akun sudah dibaca.
     */
    public function tandaiSemua(KelolaNotifikasiAkun $kelola): void
    {
        if ($akun = $this->akun()) {
            $kelola->tandaiSemuaDibaca($akun);
            $this->dispatch(DaftarNotifikasi::PERISTIWA_DIBACA)->to(DaftarNotifikasi::class);
        }
    }

    /**
     * Halaman daftar notifikasi menandai semua dibaca: angka lonceng digambar ulang.
     */
    #[On(DaftarNotifikasi::PERISTIWA_DIBACA)]
    public function segarkan(): void {}

    /**
     * Membuka satu notifikasi: ditandai dibaca, lalu menuju halaman tujuannya jika ada.
     */
    public function buka(KelolaNotifikasiAkun $kelola, string $id): void
    {
        $akun = $this->akun();

        if ($akun === null) {
            return;
        }

        $url = $kelola->buka($akun, $id);

        if ($url !== null) {
            $this->redirect($url, navigate: false);
        }
    }

    /**
     * Menampilkan lonceng. Tamu tidak mendapat lonceng.
     */
    public function render(KelolaNotifikasiAkun $kelola): View
    {
        $akun = $this->akun();

        return view('livewire.sistem.lonceng-notifikasi', [
            'jumlah' => $akun === null ? 0 : $kelola->jumlahBelumDibaca($akun),
            'daftar' => $akun === null ? [] : $kelola->terbaru($akun)->map(fn ($n) => [
                'id' => $n->id,
                'judul' => (string) ($n->data['title'] ?? 'Notifikasi'),
                'pesan' => (string) ($n->data['body'] ?? ''),
                'dibaca' => $n->read_at !== null,
                'waktu' => $n->created_at?->diffForHumans(),
            ])->all(),
        ]);
    }
}
