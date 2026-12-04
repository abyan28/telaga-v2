<?php

namespace App\Livewire\Beranda;

use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Kesiswaan\Murid;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Portal\AnakWali;
use App\Support\Portal\KeuanganWali;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Beranda portal wali: pemilih anak, ringkasan anak yang dipilih (spec 2.7), sisa tagihan dengan tombol unggah bukti,
 * dan saldo tabungan (spec 3.9). Kartu Pendaftaran PPDB tampil selama ada pendaftaran yang belum selesai, dan menjadi isi
 * Beranda calon wali (spec 4.6). Isi lain (kehadiran, rapor, pengumuman) ditambahkan task modulnya.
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

        $calon = $akun->adalahCalonWali();
        $periode = $calon ? PeriodePpdb::dibuka() : null;

        return view('livewire.beranda.beranda-wali', [
            'calon' => $calon,
            'pendaftaran' => $this->pendaftaran($akun, $calon),
            'periodeDibuka' => $periode !== null,
            'daftarAnak' => $anakWali->daftar($akun),
            'terpilih' => $terpilih,
            'murid' => $murid instanceof Murid ? $murid : null,
            'ringkasan' => $terpilih === null ? null : $keuangan->ringkasan($akun, $terpilih['id']),
            'saldo' => $murid instanceof Murid ? $tabungan->saldo($murid) : null,
        ]);
    }

    /**
     * Pendaftaran PPDB untuk kartu Pendaftaran (spec 4.6): calon wali melihat semua pendaftarannya, wali hanya yang
     * belum selesai (misalnya adik yang sedang didaftarkan). Terbaru di atas.
     *
     * @return Collection<int, Pendaftaran>
     */
    private function pendaftaran(Akun $akun, bool $calon): Collection
    {
        return Pendaftaran::query()
            ->where('akun_id', $akun->id)
            ->when(! $calon, fn ($kueri) => $kueri->whereIn('status', StatusPendaftaran::belumSelesai()))
            ->with('periode.tahunAjaran')
            ->latest('id')
            ->get();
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
