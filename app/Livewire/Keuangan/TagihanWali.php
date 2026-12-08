<?php

namespace App\Livewire\Keuangan;

use App\Livewire\Concerns\PilihTahunGrafik;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Support\Grafik\GrafikWali;
use App\Support\Portal\AnakWali;
use App\Support\Portal\KeuanganWali;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Halaman Tagihan portal wali (alur 6, Yang dilihat wali; ui 8; spec 3.9): ringkasan sisa dan tunggakan anak yang
 * dipilih, daftar semua tagihannya, tombol unggah bukti, dan riwayat pembayaran dengan kuitansi.
 */
class TagihanWali extends Component
{
    use PilihTahunGrafik;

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
    public function render(AnakWali $anakWali, KeuanganWali $keuangan, GrafikWali $grafik): View
    {
        $akun = $this->akun();
        $terpilih = $anakWali->terpilih($akun);
        $tagihan = $terpilih === null ? collect() : $keuangan->tagihan($akun, $terpilih['id']);
        [$saringanTahun, $tahun] = $this->tahunGrafik();

        return view('livewire.keuangan.tagihan-wali', [
            'daftarAnak' => $anakWali->daftar($akun),
            'terpilih' => $terpilih,
            'ringkasan' => $terpilih === null ? null : $keuangan->ringkasan($akun, $terpilih['id']),
            'tagihan' => $tagihan,
            'saringanTahun' => $saringanTahun,
            'grafikTagihan' => $tagihan->isEmpty() || $tahun === null ? null : $grafik->tagihan($tagihan->toBase(), $tahun),
            'riwayat' => $terpilih === null ? [] : $keuangan->riwayat($akun, $terpilih['id']),
            'punyaPendaftaran' => $terpilih === null && Pendaftaran::query()->where('akun_id', $akun->id)->exists(),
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
