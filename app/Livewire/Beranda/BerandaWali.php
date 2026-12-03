<?php

namespace App\Livewire\Beranda;

use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Portal\AnakWali;
use App\Support\Portal\KeuanganWali;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Beranda portal wali: pemilih anak, ringkasan anak yang dipilih (spec 2.7), sisa tagihan dengan tombol unggah bukti,
 * dan saldo tabungan (spec 3.9). Isi lain (kehadiran, rapor, pengumuman) ditambahkan task modulnya.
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
    public function render(AnakWali $anakWali, KeuanganWali $keuangan, BukuTabungan $tabungan): View
    {
        $akun = $this->akun();
        $terpilih = $anakWali->terpilih($akun);
        $murid = $terpilih === null ? null : $anakWali->murid($akun);

        return view('livewire.beranda.beranda-wali', [
            'daftarAnak' => $anakWali->daftar($akun),
            'terpilih' => $terpilih,
            'murid' => $murid instanceof Murid ? $murid : null,
            'ringkasan' => $terpilih === null ? null : $keuangan->ringkasan($akun, $terpilih['id']),
            'saldo' => $murid instanceof Murid ? $tabungan->saldo($murid) : null,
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
