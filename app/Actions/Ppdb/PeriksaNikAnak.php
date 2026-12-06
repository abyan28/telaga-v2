<?php

namespace App\Actions\Ppdb;

use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Kesiswaan\Murid;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;

/**
 * Pemeriksaan NIK anak saat diketik (AJAX di formulir PPDB dan formulir murid, alur 5). Hasilnya hanya peringatan,
 * tidak pernah menolak simpan. Pemegang `ppdb.daftarkan` atau `murid.ubah` mendapat nama anak yang bentrok. Wali hanya
 * mendapat pesan jika NIK itu milik anaknya sendiri (sudah tertaut ke akunnya, atau pendaftaran buatannya), supaya
 * wali tidak dapat mengetahui anak orang lain terdaftar.
 */
class PeriksaNikAnak
{
    /**
     * Pesan peringatan untuk `$nik`, atau null jika tidak ada yang perlu disampaikan ke `$pelaku`.
     * `$kecualiMuridId` dan `$kecualiPendaftaranId` adalah data yang sedang diubah, agar tidak bentrok dengan dirinya sendiri.
     */
    public function handle(Akun $pelaku, ?string $nik, ?int $kecualiMuridId = null, ?int $kecualiPendaftaranId = null): ?string
    {
        $nik = trim((string) $nik);

        if (preg_match('/^[0-9]{16}$/', $nik) !== 1) {
            return null;
        }

        $staf = $pelaku->can('ppdb.daftarkan') || $pelaku->can('murid.ubah');

        $murid = Murid::query()
            ->where('nik', $nik)
            ->when($kecualiMuridId !== null, fn ($kueri) => $kueri->whereKeyNot($kecualiMuridId))
            ->first();

        $pendaftaran = Pendaftaran::query()
            ->where('nik', $nik)
            ->whereNotIn('status', [StatusPendaftaran::Dibatalkan->value, StatusPendaftaran::Ditolak->value])
            ->when($kecualiPendaftaranId !== null, fn ($kueri) => $kueri->whereKeyNot($kecualiPendaftaranId))
            ->when(! $staf, fn ($kueri) => $kueri->where('akun_id', $pelaku->id))
            ->when($murid !== null, fn ($kueri) => $kueri->where(fn ($q) => $q->whereNull('murid_id')->orWhere('murid_id', '!=', $murid->id)))
            ->first();

        if ($staf) {
            return $this->pesanStaf($murid, $pendaftaran);
        }

        return $this->pesanWali($pelaku, $murid, $pendaftaran);
    }

    /**
     * Pesan untuk staf: menyebut nama anak yang memakai NIK itu.
     */
    private function pesanStaf(?Murid $murid, ?Pendaftaran $pendaftaran): ?string
    {
        if ($murid !== null) {
            return "NIK ini sudah dipakai murid {$murid->nama_lengkap} ({$murid->status->label()}). Periksa apakah NIK salah ketik atau anak yang sama.";
        }

        if ($pendaftaran !== null) {
            return "NIK ini sudah ada di pendaftaran {$pendaftaran->label()} ({$pendaftaran->status->label()}). Periksa apakah NIK salah ketik atau anak yang sama.";
        }

        return null;
    }

    /**
     * Pesan untuk wali: hanya jika NIK itu milik anaknya sendiri.
     */
    private function pesanWali(Akun $pelaku, ?Murid $murid, ?Pendaftaran $pendaftaran): ?string
    {
        if ($murid !== null && $pelaku->anak()->whereKey($murid->id)->exists()) {
            return "NIK ini sudah terdata sebagai anak Anda, {$murid->nama_lengkap}. Jika Anda mendaftarkan adiknya, periksa kembali NIK-nya.";
        }

        if ($pendaftaran !== null) {
            return "Anda sudah membuat pendaftaran dengan NIK ini ({$pendaftaran->label()}). Periksa apakah NIK salah ketik atau pendaftaran ganda.";
        }

        return null;
    }
}
