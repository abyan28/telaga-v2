<?php

namespace App\Livewire\Beranda;

use App\Enums\Beranda\JenisGrafik;
use App\Models\Sistem\Akun;
use App\Support\Grafik\SaringanGrafik;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu kartu grafik beranda panel staf beserta saringannya (spec 7A.2). Dimuat setelah halaman tampil. Peran dan izin
 * diperiksa di setiap permintaan, bukan hanya saat beranda dibuka.
 */
class GrafikBeranda extends Component
{
    /** Nilai `JenisGrafik`. */
    #[Locked]
    public string $jenis;

    /** @var array<string, mixed> Pilihan saringan; disahkan ulang setiap kali ditampilkan. */
    public array $saringan = [];

    /**
     * Rangka kartu selama grafik disusun.
     */
    public function placeholder(): View
    {
        return view('livewire.beranda.grafik-memuat');
    }

    /**
     * Menampilkan kartu.
     */
    public function render(): View
    {
        $akun = Auth::user();
        $jenis = JenisGrafik::tryFrom($this->jenis);

        abort_unless($akun instanceof Akun && $jenis !== null && $jenis->tampilUntuk($akun), 403);

        $penyusun = $jenis->penyusun();
        $daftar = $penyusun->saringan($akun, $this->saringan);
        $nilai = collect($daftar)->mapWithKeys(fn (SaringanGrafik $s): array => [$s->kunci => $s->nilai])->all();
        $this->saringan = $nilai;

        return view('livewire.beranda.grafik-beranda', [
            'kartu' => $jenis,
            'daftarSaringan' => $daftar,
            'panel' => $penyusun->susun($akun, $nilai),
        ]);
    }
}
