<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\AmbilNomorUrut;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\NomorUrut;
use App\Support\Pengaturan;

/**
 * NIS lanjutan (alur 5 NIS dan menjadi murid aktif): NSM + 2 digit akhir tahun awal tahun ajaran tujuan + 3 digit
 * nomor urut dari penghitung `nis:<tahun>`. NIS yang sudah terbit tidak berubah, dan nomor yang sudah dipakai murid
 * lain (misalnya hasil impor) dilewati.
 */
class BeriNis
{
    public function __construct(private AmbilNomorUrut $nomor, private Pengaturan $pengaturan) {}

    /**
     * Memberi NIS kepada murid yang belum punya. Null jika sudah punya atau NSM belum diisi. Dipanggil di dalam transaksi.
     */
    public function beri(Murid $murid, TahunAjaran $tujuan): ?string
    {
        $nsm = $this->nsm();

        if ($murid->nis !== null || $nsm === null) {
            return null;
        }

        $tahun = $tujuan->tanggal_mulai->year;

        do {
            $nis = self::susun($nsm, $tahun, $this->nomor->handle("nis:{$tahun}"));
        } while (Murid::query()->where('nis', $nis)->exists());

        $murid->forceFill(['nis' => $nis])->save();

        return $nis;
    }

    /**
     * NSM dari pengaturan, atau null jika belum diisi.
     */
    public function nsm(): ?string
    {
        $nsm = trim((string) $this->pengaturan->ambil(KunciPengaturan::Nsm));

        return $nsm === '' ? null : $nsm;
    }

    /**
     * Contoh NIS berikutnya untuk tahun ajaran tujuan, tanpa memakai nomornya. Null jika NSM belum diisi.
     */
    public function contohBerikutnya(TahunAjaran $tujuan): ?string
    {
        $nsm = $this->nsm();
        $tahun = $tujuan->tanggal_mulai->year;
        $terakhir = (int) NomorUrut::query()->where('kunci', "nis:{$tahun}")->value('nomor_terakhir');

        return $nsm === null ? null : self::susun($nsm, $tahun, $terakhir + 1);
    }

    /**
     * Menyusun NIS dari NSM, tahun awal tahun ajaran, dan nomor urut.
     */
    public static function susun(string $nsm, int $tahun, int $urut): string
    {
        return $nsm.sprintf('%02d', $tahun % 100).sprintf('%03d', $urut);
    }
}
