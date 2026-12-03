<?php

namespace App\Actions\Kesiswaan;

use App\Enums\Kesiswaan\HasilKenaikan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\RencanaKenaikan;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use Illuminate\Database\Eloquent\Collection;

/**
 * Pembaca data alat kenaikan kelas (alur 4, spec 2.6): murid per kelas asal, pilihan hasil dan kelas tujuan,
 * serta ringkasan per kelas. Tidak mengubah apa pun. Izin diperiksa halaman dan action penyimpan.
 */
class DaftarKenaikanKelas
{
    /**
     * Kelas terakhir setiap murid Aktif di tahun asal: murid yang pindah kelas di tengah tahun ikut kelas terakhirnya.
     *
     * @return array<int, int> murid_id => kelas_id
     */
    public function petaKelasAsal(TahunAjaran $asal): array
    {
        $baris = PenempatanKelas::query()
            ->join('kelas', 'kelas.id', '=', 'penempatan_kelas.kelas_id')
            ->join('murid', 'murid.id', '=', 'penempatan_kelas.murid_id')
            ->where('kelas.tahun_ajaran_id', $asal->id)
            ->where('murid.status', StatusMurid::Aktif->value)
            ->orderBy('penempatan_kelas.tanggal_mulai')
            ->orderBy('penempatan_kelas.id')
            ->get(['penempatan_kelas.murid_id', 'penempatan_kelas.kelas_id']);

        $peta = [];

        // Diurutkan dari yang paling awal, sehingga penempatan terakhir menimpa yang sebelumnya.
        foreach ($baris as $penempatan) {
            $peta[(int) $penempatan->murid_id] = (int) $penempatan->kelas_id;
        }

        return $peta;
    }

    /**
     * Murid Aktif yang kelas terakhirnya di tahun asal adalah kelas ini, urut nama, beserta rencananya ke tahun tujuan.
     *
     * @return Collection<int, Murid>
     */
    public function murid(Kelas $asal, ?TahunAjaran $tujuan): Collection
    {
        $peta = $this->petaKelasAsal($asal->tahunAjaran);
        $id = array_keys(array_filter($peta, fn (int $kelasId): bool => $kelasId === $asal->id));

        return Murid::query()
            ->whereIn('id', $id)
            ->with(['rencanaKenaikan' => fn ($q) => $q->where('tahun_ajaran_id', $tujuan->id ?? 0)])
            ->orderBy('nama_lengkap')
            ->get();
    }

    /**
     * Hasil yang boleh dipilih untuk murid kelas asal: tingkat akhir Lulus atau Tinggal kelas, selain itu hanya Naik.
     *
     * @return list<HasilKenaikan>
     */
    public function pilihanHasil(Kelas $asal): array
    {
        return $asal->tingkat->adalahAkhir()
            ? [HasilKenaikan::Lulus, HasilKenaikan::TinggalKelas]
            : [HasilKenaikan::Naik];
    }

    /**
     * Tingkat kelas tujuan untuk murid kelas asal: tingkat yang sama untuk tingkat akhir (tinggal kelas),
     * selain itu tingkat berikutnya (naik).
     */
    public function tingkatTujuan(Kelas $asal): ?Tingkat
    {
        return $asal->tingkat->adalahAkhir() ? $asal->tingkat : $asal->tingkat->berikutnya();
    }

    /**
     * Kelas di tahun tujuan yang boleh dipilih untuk murid kelas asal, urut nama.
     *
     * @return array<int, string> id => nama
     */
    public function pilihanKelasTujuan(Kelas $asal, TahunAjaran $tujuan): array
    {
        $tingkat = $this->tingkatTujuan($asal);

        if ($tingkat === null) {
            return [];
        }

        return Kelas::query()
            ->where('tahun_ajaran_id', $tujuan->id)
            ->where('tingkat_id', $tingkat->id)
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->all();
    }

    /**
     * Ringkasan per kelas tahun asal: jumlah murid, jumlah per hasil rencana, dan yang belum ditentukan.
     *
     * @return array<int, array{murid: int, naik: int, tinggal_kelas: int, lulus: int, belum: int}> kelas_id => ringkasan
     */
    public function ringkasan(TahunAjaran $asal, ?TahunAjaran $tujuan): array
    {
        $peta = $this->petaKelasAsal($asal);
        $hasil = $tujuan === null ? [] : RencanaKenaikan::query()
            ->where('tahun_ajaran_id', $tujuan->id)
            ->whereIn('murid_id', array_keys($peta))
            ->pluck('hasil', 'murid_id')
            ->all();

        $ringkasan = [];

        foreach ($peta as $muridId => $kelasId) {
            $ringkasan[$kelasId] ??= ['murid' => 0, 'naik' => 0, 'tinggal_kelas' => 0, 'lulus' => 0, 'belum' => 0];
            $ringkasan[$kelasId]['murid']++;
            $rencana = $hasil[$muridId] ?? null;
            $ringkasan[$kelasId][$rencana instanceof HasilKenaikan ? $rencana->value : 'belum']++;
        }

        return $ringkasan;
    }
}
