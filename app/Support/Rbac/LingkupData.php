<?php

namespace App\Support\Rbac;

use App\Models\Pengguna;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Lingkup data (BR-ID-005, BR-ID-011, BR-ID-017): izin menentukan tindakan; lingkup menentukan record.
 * - `semua`: seluruh record.
 * - `kelas`: siswa yang kini ditempatkan di kelas yang diampu pegawai tersebut dengan penugasan yang berlaku
 *   pada hari ini (wali kelas maupun guru pendamping, DEC-046).
 * - `anak`: siswa yang hubungannya dengan wali berstatus `terverifikasi` (DEC-033); menebak ID tidak cukup.
 * - lainnya (`sendiri`, `pendaftaran_sendiri`) tidak memberi akses ke data siswa.
 */
class LingkupData
{
    /**
     * @return Builder<Siswa>
     */
    public function kueriSiswa(Pengguna $pengguna, string $izin): Builder
    {
        $kueri = Siswa::query();

        return match ($pengguna->lingkupIzin($izin)) {
            'semua' => $kueri,
            'kelas' => $kueri->whereIn('id_siswa', $this->idSiswaKelasDiampu($pengguna)),
            'anak' => $kueri->whereIn('id_siswa', $this->idSiswaAnak($pengguna)),
            default => $kueri->whereRaw('1 = 0'),
        };
    }

    public function bolehAksesSiswa(Pengguna $pengguna, Siswa $siswa, string $izin): bool
    {
        return $this->kueriSiswa($pengguna, $izin)->whereKey($siswa->getKey())->exists();
    }

    /**
     * Id kelas yang diampu guru pada tanggal tertentu. `$kodeJenis` mempersempit ke `wali_kelas`
     * (rapor dan setoran tabungan hanya wali kelas, BR-ID-017).
     *
     * @return list<int>
     */
    public function idKelasDiampu(Pengguna $pengguna, ?string $kodeJenis = null, ?Carbon $tanggal = null): array
    {
        return array_values($this->kueriPenugasan($pengguna, $kodeJenis, $tanggal)->pluck('pa.id_kelas')->map(fn ($id) => (int) $id)->all());
    }

    public function adalahWaliKelas(Pengguna $pengguna, int $idKelas, ?Carbon $tanggal = null): bool
    {
        return in_array($idKelas, $this->idKelasDiampu($pengguna, 'wali_kelas', $tanggal), true);
    }

    private function idSiswaAnak(Pengguna $pengguna): QueryBuilder
    {
        return DB::table('hubungan_siswa_wali as h')
            ->join('profil_wali as w', 'w.id_profil_wali', '=', 'h.id_profil_wali')
            ->where('w.id_orang', $pengguna->id_orang)
            ->where('h.status_verifikasi', 'terverifikasi')
            ->select('h.id_siswa');
    }

    private function idSiswaKelasDiampu(Pengguna $pengguna): QueryBuilder
    {
        $kelas = $this->kueriPenugasan($pengguna, null, null)->select('pa.id_kelas');

        return DB::table('riwayat_penempatan_siswa as rp')
            ->where('rp.status', 'aktif')
            ->whereIn('rp.id_kelas', $kelas)
            ->select('rp.id_siswa');
    }

    private function kueriPenugasan(Pengguna $pengguna, ?string $kodeJenis, ?Carbon $tanggal): QueryBuilder
    {
        $hari = ($tanggal ?? Carbon::today())->toDateString();

        $kueri = DB::table('penugasan_akademik as pa')
            ->join('pegawai as pg', 'pg.id_pegawai', '=', 'pa.id_pegawai')
            ->where('pg.id_orang', $pengguna->id_orang)
            ->where('pg.status_kerja', 'aktif')
            ->where('pa.tanggal_mulai', '<=', $hari)
            ->where(fn ($w) => $w->whereNull('pa.tanggal_selesai')->orWhere('pa.tanggal_selesai', '>=', $hari));

        if ($kodeJenis !== null) {
            $kueri->join('jenis_penugasan as jp', 'jp.id_jenis_penugasan', '=', 'pa.id_jenis_penugasan')
                ->where('jp.kode', $kodeJenis);
        }

        return $kueri;
    }
}
