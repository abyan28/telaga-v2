<?php

namespace App\Livewire\Portal;

use App\Models\Sistem\Akun;
use App\Support\Portal\AnakWali;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Chip anak aktif di pojok kanan bilah atas portal wali (Task 14.24, kelompok 14). Membuka daftar anak: lembar dari bawah
 * di ponsel, menu kecil di bawah chip di PC. Memilih anak lain memuat ulang halaman yang sama, sehingga semua isi
 * berganti ke anak itu. Akun tanpa anak tertaut tidak melihat chip.
 */
class PemilihAnak extends Component
{
    /** Alamat halaman tempat chip ditampilkan, untuk kembali ke sana setelah anak berganti. */
    #[Locked]
    public string $kembali = '';

    /**
     * Mengingat halaman yang sedang dibuka. Hanya halaman portal yang dipakai; selain itu kembali ke Beranda.
     */
    public function mount(): void
    {
        $alamat = request()->fullUrl();
        $this->kembali = Str::startsWith($alamat, url('/portal')) ? $alamat : route('portal.beranda');
    }

    /**
     * Memilih anak lalu memuat ulang halaman. Id yang bukan anak akun ini ditolak oleh AnakWali.
     */
    public function pilih(int $id, AnakWali $anakWali): void
    {
        $anakWali->pilih($this->akun(), $id);

        $this->redirect($this->kembali ?: route('portal.beranda'));
    }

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
     * Menampilkan chip dan daftar anak. Tombol Profil tampil bila halaman Profil Anak sudah tersedia (Task 14.26).
     */
    public function render(AnakWali $anakWali): View
    {
        $akun = $this->akun();

        return view('livewire.portal.pemilih-anak', [
            'daftar' => $anakWali->daftar($akun),
            'terpilih' => $anakWali->terpilih($akun),
            'adaProfil' => Route::has('portal.profil-anak'),
        ]);
    }

    /**
     * Inisial dua huruf dari nama lengkap, misalnya "AP" untuk "Aisyah Putri".
     */
    public static function inisial(string $nama): string
    {
        $kata = preg_split('/\s+/', trim($nama)) ?: [];

        return Str::upper(collect($kata)->filter()->take(2)->map(fn (string $k): string => mb_substr($k, 0, 1))->join(''));
    }
}
