<?php

namespace App\Livewire\Beranda;

use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Portal\AnakWali;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Beranda portal wali: pemilih anak dan ringkasan anak yang dipilih (spec 2.7). Isi lain (tagihan, kehadiran,
 * tabungan, rapor, pengumuman) ditambahkan task modulnya.
 */
class BerandaWali extends Component
{
    /**
     * Memilih anak yang ditampilkan. Id yang bukan anak akun ini ditolak oleh AnakWali.
     */
    public function pilihAnak(int $id, AnakWali $anakWali): void
    {
        $anakWali->pilih($this->akun(), $id);
    }

    /**
     * Menampilkan halaman.
     */
    public function render(AnakWali $anakWali): View
    {
        $akun = $this->akun();
        $terpilih = $anakWali->terpilih($akun);
        $murid = $terpilih === null ? null : $anakWali->murid($akun);

        return view('livewire.beranda.beranda-wali', [
            'daftarAnak' => $anakWali->daftar($akun),
            'terpilih' => $terpilih,
            'murid' => $murid instanceof Murid ? $murid : null,
        ]);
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
