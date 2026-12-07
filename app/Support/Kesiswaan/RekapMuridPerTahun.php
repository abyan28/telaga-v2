<?php

namespace App\Support\Kesiswaan;

use App\Models\Kesiswaan\TahunAjaran;
use Illuminate\Support\Facades\DB;

/**
 * Rekap murid per tahun ajaran untuk tabel B papan data sekolah (alur 4, spec 5.6): jumlah murid Kelompok A dan B menurut
 * jenis kelamin, jumlah seluruhnya, jumlah rombel, dan jumlah anak. Sumbernya penempatan kelas pada kelas tahun ajaran
 * itu, jadi murid yang pernah ditempatkan dihitung sekali per tingkat dan sekali di jumlah tahun itu, apa pun status
 * sekarang. Hanya tahun ajaran yang ada di sistem, berurutan dari yang terlama.
 */
class RekapMuridPerTahun
{
    /**
     * Satu baris per tahun ajaran.
     *
     * @return list<array{tahun: string, a_l: int, a_p: int, b_l: int, b_p: int, jumlah_l: int, jumlah_p: int, rombel_a: int, rombel_b: int, anak: int}>
     */
    public function handle(): array
    {
        $dasar = fn () => DB::table('penempatan_kelas as p')
            ->join('kelas as k', 'k.id', '=', 'p.kelas_id')
            ->join('tingkat as t', 't.id', '=', 'k.tingkat_id')
            ->join('murid as m', 'm.id', '=', 'p.murid_id');

        $perTingkat = [];

        foreach ($dasar()->groupBy('k.tahun_ajaran_id', 't.kode', 'm.jenis_kelamin')
            ->selectRaw('k.tahun_ajaran_id AS tahun, t.kode AS kode, m.jenis_kelamin AS jk, COUNT(DISTINCT m.id) AS jumlah')->get() as $baris) {
            $perTingkat[$baris->tahun][$baris->kode][$baris->jk] = (int) $baris->jumlah;
        }

        $semua = [];

        foreach ($dasar()->groupBy('k.tahun_ajaran_id', 'm.jenis_kelamin')
            ->selectRaw('k.tahun_ajaran_id AS tahun, m.jenis_kelamin AS jk, COUNT(DISTINCT m.id) AS jumlah')->get() as $baris) {
            $semua[$baris->tahun][$baris->jk] = (int) $baris->jumlah;
        }

        $rombel = [];

        foreach (DB::table('kelas as k')->join('tingkat as t', 't.id', '=', 'k.tingkat_id')->groupBy('k.tahun_ajaran_id', 't.kode')
            ->selectRaw('k.tahun_ajaran_id AS tahun, t.kode AS kode, COUNT(*) AS jumlah')->get() as $baris) {
            $rombel[$baris->tahun][$baris->kode] = (int) $baris->jumlah;
        }

        $hasil = [];

        foreach (TahunAjaran::query()->orderBy('tanggal_mulai')->get() as $tahun) {
            $l = $semua[$tahun->id]['L'] ?? 0;
            $p = $semua[$tahun->id]['P'] ?? 0;

            $hasil[] = [
                'tahun' => $tahun->nama,
                'a_l' => $perTingkat[$tahun->id]['A']['L'] ?? 0,
                'a_p' => $perTingkat[$tahun->id]['A']['P'] ?? 0,
                'b_l' => $perTingkat[$tahun->id]['B']['L'] ?? 0,
                'b_p' => $perTingkat[$tahun->id]['B']['P'] ?? 0,
                'jumlah_l' => $l,
                'jumlah_p' => $p,
                'rombel_a' => $rombel[$tahun->id]['A'] ?? 0,
                'rombel_b' => $rombel[$tahun->id]['B'] ?? 0,
                'anak' => $l + $p,
            ];
        }

        return $hasil;
    }
}
