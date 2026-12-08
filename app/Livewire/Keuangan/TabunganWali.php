<?php

namespace App\Livewire\Keuangan;

use App\Livewire\Concerns\PilihTahunGrafik;
use App\Models\Sistem\Akun;
use App\Support\Grafik\GrafikWali;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Portal\AnakWali;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Halaman Tabungan portal wali (alur 7, Yang dilihat wali; ui 8; spec 3.9): saldo anak yang dipilih dan mutasinya,
 * terbaru di atas. Mutasi tampil bertahap agar halaman tetap ringan di ponsel.
 */
class TabunganWali extends Component
{
    use PilihTahunGrafik;

    /** Jumlah mutasi yang tampil per tahap. */
    public const PER_TAHAP = 20;

    /** Jumlah mutasi yang sedang ditampilkan. */
    public int $batas = self::PER_TAHAP;

    /**
     * Memilih anak yang ditampilkan dan mengembalikan daftar ke tahap pertama.
     */
    public function pilihAnak(int $id, AnakWali $anakWali): void
    {
        $anakWali->pilih($this->akun(), $id);
        $this->batas = self::PER_TAHAP;
    }

    /**
     * Menampilkan mutasi tahap berikutnya.
     */
    public function muatLagi(): void
    {
        $this->batas += self::PER_TAHAP;
    }

    /**
     * Menampilkan halaman.
     */
    public function render(AnakWali $anakWali, BukuTabungan $buku, GrafikWali $grafik): View
    {
        $akun = $this->akun();
        $murid = $anakWali->murid($akun);
        $riwayat = $murid === null ? [] : $buku->riwayat($murid);
        [$saringanTahun, $tahun] = $this->tahunGrafik();

        return view('livewire.keuangan.tabungan-wali', [
            'saringanTahun' => $saringanTahun,
            'grafikTabungan' => $riwayat === [] || $tahun === null ? null : $grafik->tabungan($riwayat, $tahun),
            'daftarAnak' => $anakWali->daftar($akun),
            'terpilih' => $anakWali->terpilih($akun),
            'saldo' => $murid === null ? 0 : $buku->saldo($murid),
            'mutasi' => array_slice($riwayat, 0, $this->batas),
            'adaLagi' => count($riwayat) > $this->batas,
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
