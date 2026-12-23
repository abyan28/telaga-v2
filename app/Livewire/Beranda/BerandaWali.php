<?php

namespace App\Livewire\Beranda;

use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Livewire\Rapor\RaporWali;
use App\Models\Kesiswaan\Murid;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Support\Absensi\RekapAbsensi;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Pengumuman\PengumumanWali;
use App\Support\Portal\AnakWali;
use App\Support\Portal\KeuanganWali;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Beranda portal wali: ringkasan anak yang dipilih lewat chip di bilah atas (spec 2.7 dan Task 14.24), sisa tagihan dengan
 * tombol unggah bukti, dan saldo tabungan (spec 3.9). Susunan kartu mengikuti keputusan kelompok 14 (Task 14.25): sambutan,
 * tagihan, grid Kehadiran, Saldo Tabungan, Rapor, dan Pengumuman, lalu Pengumuman Terbaru, Data Tambahan, dan Pendaftaran. Kartu Pendaftaran PPDB tampil selama ada pendaftaran yang belum selesai, dan menjadi isi
 * Beranda calon wali (spec 4.6). Banner pengingat Data Tambahan tampil per anak yang diterima lewat PPDB sampai datanya
 * lengkap (spec 4A.3). Kartu Pengumuman menampilkan tiga pengumuman terbaru (spec 6.5). Kartu Kehadiran menampilkan rekap bulan ini (Task 6.4). Kartu Rapor menampilkan rapor terbaru yang sudah dibagikan (spec 7.7).
 */
class BerandaWali extends Component
{
    /**
     * Menampilkan halaman.
     */
    public function render(AnakWali $anakWali, KeuanganWali $keuangan, BukuTabungan $tabungan, PengumumanWali $pengumuman, RekapAbsensi $rekap): View
    {
        $akun = $this->akun();
        $terpilih = $anakWali->terpilih($akun);
        $murid = $terpilih === null ? null : $anakWali->murid($akun);

        $calon = $akun->adalahCalonWali();
        $periode = $calon ? PeriodePpdb::dibuka() : null;

        return view('livewire.beranda.beranda-wali', [
            'calon' => $calon,
            'pengumuman' => $pengumuman->untuk($akun)->limit(3)->get(),
            'pengumumanBelumDibaca' => $pengumuman->belumDibaca($akun),
            'pendaftaran' => $this->pendaftaran($akun, $calon),
            'perluDataTambahan' => $this->perluDataTambahan($akun),
            'periodeDibuka' => $periode !== null,
            // Hanya nama depan, tanpa Bu atau Pak, karena akun tidak menyimpan jenis kelamin (keputusan pemilik projek).
            'sapaan' => AnakWali::namaDepan((string) $akun->nama),
            'terpilih' => $terpilih,
            'namaAnak' => $terpilih === null ? '' : AnakWali::namaDepan($terpilih['nama']),
            'murid' => $murid instanceof Murid ? $murid : null,
            'ringkasan' => $terpilih === null ? null : $keuangan->ringkasan($akun, $terpilih['id']),
            'saldo' => $murid instanceof Murid ? $tabungan->saldo($murid) : null,
            'kehadiran' => $murid instanceof Murid ? $rekap->perMuridBulan($murid, today()) : null,
            'rapor' => $murid instanceof Murid ? RaporWali::daftarRapor($murid)->first() : null,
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
     * Anak Calon atau Aktif yang diterima lewat PPDB dan datanya belum lengkap, untuk banner Data Tambahan (spec 4A.3).
     * Murid lama tanpa pendaftaran PPDB tidak mendapat banner. Banner tidak memblokir halaman lain.
     *
     * @return Collection<int, Murid>
     */
    private function perluDataTambahan(Akun $akun): Collection
    {
        return $akun->anak()
            ->whereIn('murid.status', [StatusMurid::Calon->value, StatusMurid::Aktif->value])
            ->whereNull('murid.data_tambahan_lengkap_pada')
            ->whereHas('pendaftaran', fn ($kueri) => $kueri->where('status', StatusPendaftaran::Diterima->value))
            ->orderBy('murid.nama_lengkap')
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
