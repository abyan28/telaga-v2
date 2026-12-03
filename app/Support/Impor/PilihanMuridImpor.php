<?php

namespace App\Support\Impor;

use App\Enums\Kesiswaan\StatusMurid;
use App\Models\Kesiswaan\Murid;
use Illuminate\Support\Collection;

/**
 * Pilihan murid di template impor keuangan (spec 3.8): satu teks per murid, "Nama Lengkap · Kelas · #id", agar nama
 * kembar tetap dapat dibedakan. Saat dibaca, murid dicari dari id di ujung teks lalu namanya dicocokkan.
 */
class PilihanMuridImpor
{
    /**
     * Murid yang dapat dipilih: semua kecuali Calon (biaya Calon lewat PPDB, alur 6), urut nama.
     *
     * @return Collection<int, Murid>
     */
    public static function murid(): Collection
    {
        return Murid::query()
            ->where('status', '!=', StatusMurid::Calon)
            ->with('penempatanHariIni.kelas')
            ->orderBy('nama_lengkap')
            ->orderBy('id')
            ->get();
    }

    /**
     * Teks pilihan satu murid. Kelas hari ini, atau status jika tidak sedang di kelas.
     */
    public static function label(Murid $murid): string
    {
        $kelas = $murid->penempatanHariIni->kelas->nama ?? $murid->status->label();

        return "{$murid->nama_lengkap} · {$kelas} · #{$murid->id}";
    }

    /**
     * Murid dari teks pilihan, atau pesan kesalahan jika tidak ditemukan, berstatus Calon, atau namanya tidak cocok.
     */
    public static function cari(?string $teks): Murid|string
    {
        if ($teks === null || $teks === '') {
            return 'Murid wajib diisi.';
        }

        if (preg_match('/#\s*(\d+)\s*$/u', $teks, $cocok) !== 1) {
            return "Murid \"{$teks}\" tidak dikenal. Pilih dari daftar pilihan.";
        }

        $murid = Murid::query()->find((int) $cocok[1]);
        $nama = trim(explode('·', $teks)[0]);

        if ($murid === null || mb_strtolower($murid->nama_lengkap) !== mb_strtolower($nama)) {
            return "Murid \"{$teks}\" tidak dikenal. Pilih dari daftar pilihan.";
        }

        if ($murid->status === StatusMurid::Calon) {
            return "{$murid->nama_lengkap} masih Calon. Biaya Calon dibuat lewat PPDB, tidak diimpor.";
        }

        return $murid;
    }
}
