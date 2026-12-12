<?php

namespace App\Support\Portal;

use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;

/**
 * Angka penanda di menu bawah portal (Task 12.15): hanya hal yang perlu ditindak wali. Tagihan yang buktinya sedang
 * menunggu verifikasi tidak dihitung. Penandanya merah jika ada tagihan yang lewat jatuh tempo.
 */
class PenandaMenu
{
    public function __construct(private KeuanganWali $keuangan) {}

    /**
     * Penanda per rute menu. Menu tanpa hal yang perlu ditindak tidak disertakan. Menu PPDB menghitung pendaftaran
     * Perlu perbaikan dan tagihan yang tidak tampil di menu Tagihan: semua tagihan bagi calon wali (tidak punya menu
     * itu), dan tagihan pendaftaran anak yang belum menjadi murid bagi wali.
     *
     * @return array<string, array{jumlah: int, lewat: bool}>
     */
    public function untuk(Akun $akun): array
    {
        $tagihan = $this->keuangan->belumLunasKeluarga($akun)->reject(fn (Tagihan $t): bool => (bool) $t->getAttribute('bukti_menunggu'));
        $calon = $akun->adalahCalonWali();
        [$diPpdb, $diTagihan] = $tagihan->partition(fn (Tagihan $t): bool => $calon || $t->murid_id === null);
        $perbaikan = Pendaftaran::query()->where('akun_id', $akun->id)->where('status', StatusPendaftaran::PerluPerbaikan)->count();
        $hariIni = today()->toDateString();
        $hasil = [];

        foreach (['portal.tagihan' => [$diTagihan, 0], 'portal.pendaftaran' => [$diPpdb, $perbaikan]] as $rute => [$daftar, $tambahan]) {
            $jumlah = $daftar->count() + $tambahan;

            if ($jumlah > 0) {
                $hasil[$rute] = ['jumlah' => $jumlah, 'lewat' => $daftar->contains(fn (Tagihan $t): bool => $t->jatuh_tempo->toDateString() < $hariIni)];
            }
        }

        return $hasil;
    }
}
