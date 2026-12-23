<?php

namespace App\Support\Pengumuman;

use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Pengumuman\SasaranPengumuman;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Kesiswaan\Kelas;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;

/**
 * Menentukan akun penerima pengumuman menurut sasarannya (alur 8, Sasaran). Hanya akun Aktif atau Belum aktif, tanpa
 * duplikat: wali yang punya beberapa anak dalam sasaran yang sama hanya satu kali.
 */
class PenentuPenerima
{
    /**
     * Id akun penerima untuk sasaran dan rinciannya pada hari ini.
     *
     * @param  list<int>  $rincian  id tingkat, kelas, atau periode PPDB; kosong untuk semua wali
     * @return list<int>
     */
    public function akunId(SasaranPengumuman $sasaran, array $rincian): array
    {
        $bisaMasuk = [Akun::STATUS_AKTIF, Akun::STATUS_BELUM_AKTIF];

        if ($sasaran === SasaranPengumuman::PendaftarPpdb) {
            $pendaftar = Pendaftaran::query()
                ->whereIn('periode_ppdb_id', $rincian)
                ->whereNotIn('status', [StatusPendaftaran::Draf, StatusPendaftaran::Ditolak, StatusPendaftaran::Dibatalkan])
                ->pluck('akun_id')
                ->all();

            return $this->bersih(Akun::query()->whereIn('status', $bisaMasuk)->whereIn('id', $pendaftar)->pluck('id')->all());
        }

        $akun = Akun::query()->whereIn('status', $bisaMasuk);

        if ($sasaran === SasaranPengumuman::Semua) {
            $akun->whereHas('anak', fn ($murid) => $murid->whereIn('murid.status', [StatusMurid::Aktif->value, StatusMurid::Calon->value]));

            return $this->bersih($akun->pluck('id')->all());
        }

        $idKelas = $this->idKelas($sasaran, $rincian);

        $akun->whereHas('anak', fn ($murid) => $murid
            ->where('murid.status', StatusMurid::Aktif->value)
            ->whereHas('penempatan', fn ($p) => $p->berlakuPada(today())->whereIn('kelas_id', $idKelas)));

        return $this->bersih($akun->pluck('id')->all());
    }

    /**
     * Id kelas untuk sasaran Kelas (rincian itu sendiri) atau Tingkat (kelas pada tingkat-tingkat itu).
     *
     * @param  list<int>  $rincian
     * @return list<int>
     */
    private function idKelas(SasaranPengumuman $sasaran, array $rincian): array
    {
        return $sasaran === SasaranPengumuman::Kelas
            ? array_map('intval', $rincian)
            : array_map('intval', Kelas::query()->whereIn('tingkat_id', $rincian)->pluck('id')->all());
    }

    /**
     * Anak yang membuat tiap akun menjadi penerima, untuk daftar pembaca di panel staf (Task 14.27): satu kueri untuk
     * semua akun, dengan saringan status dan kelas yang sama dengan `akunId()`. Hasilnya id akun dipetakan ke daftar
     * teks "Aisyah (A1)"; untuk sasaran Pendaftar PPDB berupa nama pendaftar tanpa kelas.
     *
     * @param  list<int>  $rincian
     * @param  list<int>  $akunId
     * @return array<int, list<string>>
     */
    public function anakPerAkun(SasaranPengumuman $sasaran, array $rincian, array $akunId): array
    {
        if ($akunId === []) {
            return [];
        }

        $hasil = [];

        if ($sasaran === SasaranPengumuman::PendaftarPpdb) {
            $baris = DB::table('pendaftaran')
                ->whereIn('akun_id', $akunId)
                ->whereIn('periode_ppdb_id', $rincian)
                ->whereNotIn('status', [StatusPendaftaran::Draf->value, StatusPendaftaran::Ditolak->value, StatusPendaftaran::Dibatalkan->value])
                ->orderBy('id')
                ->get(['akun_id', 'nama_lengkap']);

            foreach ($baris as $item) {
                $hasil[(int) $item->akun_id][] = (string) $item->nama_lengkap;
            }

            return $hasil;
        }

        $hariIni = today()->toDateString();
        $query = DB::table('wali_murid as wm')
            ->join('murid as m', 'm.id', '=', 'wm.murid_id')
            ->leftJoin('penempatan_kelas as pk', fn ($gabung) => $gabung
                ->on('pk.murid_id', '=', 'm.id')
                ->where('pk.tanggal_mulai', '<=', $hariIni)
                ->where(fn ($selesai) => $selesai->whereNull('pk.tanggal_selesai')->orWhere('pk.tanggal_selesai', '>=', $hariIni)))
            ->leftJoin('kelas as k', 'k.id', '=', 'pk.kelas_id')
            ->whereIn('wm.akun_id', $akunId);

        if ($sasaran === SasaranPengumuman::Semua) {
            $query->whereIn('m.status', [StatusMurid::Aktif->value, StatusMurid::Calon->value]);
        } else {
            $query->where('m.status', StatusMurid::Aktif->value)->whereIn('pk.kelas_id', $this->idKelas($sasaran, $rincian));
        }

        foreach ($query->orderBy('m.nama_lengkap')->get(['wm.akun_id', 'm.nama_panggilan', 'm.nama_lengkap', 'k.nama as kelas']) as $item) {
            $nama = trim((string) $item->nama_panggilan) !== '' ? $item->nama_panggilan : $item->nama_lengkap;
            $hasil[(int) $item->akun_id][] = $item->kelas !== null ? "{$nama} ({$item->kelas})" : (string) $nama;
        }

        return $hasil;
    }

    /**
     * Id unik berupa bilangan bulat.
     *
     * @param  array<int, mixed>  $id
     * @return list<int>
     */
    private function bersih(array $id): array
    {
        return array_values(array_unique(array_map('intval', $id)));
    }
}
