<?php

namespace App\Support\Pengumuman;

use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Pengumuman\SasaranPengumuman;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Kesiswaan\Kelas;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;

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

        $idKelas = $sasaran === SasaranPengumuman::Kelas
            ? $rincian
            : Kelas::query()->whereIn('tingkat_id', $rincian)->pluck('id')->all();

        $akun->whereHas('anak', fn ($murid) => $murid
            ->where('murid.status', StatusMurid::Aktif->value)
            ->whereHas('penempatan', fn ($p) => $p->berlakuPada(today())->whereIn('kelas_id', $idKelas)));

        return $this->bersih($akun->pluck('id')->all());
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
