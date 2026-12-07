<?php

namespace App\Actions\Ppdb;

use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Kesiswaan\Murid;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Pemeriksaan NIK anak saat diketik (AJAX di formulir PPDB dan formulir murid, alur 5). Hasilnya hanya peringatan,
 * tidak pernah menolak simpan. Pemegang `ppdb.daftarkan` atau `murid.ubah` mendapat nama anak yang bentrok. Wali hanya
 * mendapat nama jika NIK itu milik anaknya sendiri (sudah tertaut ke akunnya, atau pendaftaran buatannya). Jika NIK sudah
 * dipakai anak lain, wali mendapat pesan umum tanpa nama (keputusan pemilik projek, 2026-12-07). Pemeriksaan dibatasi
 * 10 kali per menit untuk setiap akun wali, agar NIK tidak dapat ditebak satu per satu. Staf tidak dibatasi: mereka sudah
 * berhak melihat data murid, dan formulir murid memanggil pemeriksaan ini di setiap penyegaran tampilan.
 */
class PeriksaNikAnak
{
    /** Jumlah pemeriksaan NIK yang diizinkan per akun dalam satu menit. */
    public const BATAS_PER_MENIT = 10;

    /** Pesan untuk wali jika NIK sudah dipakai anak lain, tanpa menyebut siapa. */
    public const PESAN_UMUM = 'NIK ini sudah terdaftar di sekolah. Periksa kembali. Jika sudah benar, formulir tetap dapat dikirim dan petugas akan memeriksanya.';

    /** Pesan saat pemeriksaan melewati batas per menit. */
    public const PESAN_TERLALU_SERING = 'Terlalu banyak pemeriksaan NIK. Tunggu sebentar, lalu ketik ulang NIK-nya.';

    /**
     * Pesan peringatan untuk `$nik`, atau null jika tidak ada yang perlu disampaikan ke `$pelaku`.
     * `$kecualiMuridId` dan `$kecualiPendaftaranId` adalah data yang sedang diubah, agar tidak bentrok dengan dirinya sendiri.
     * NIK yang belum 16 angka tidak diperiksa dan tidak dihitung dalam batas.
     */
    public function handle(Akun $pelaku, ?string $nik, ?int $kecualiMuridId = null, ?int $kecualiPendaftaranId = null): ?string
    {
        $nik = trim((string) $nik);

        if (preg_match('/^[0-9]{16}$/', $nik) !== 1) {
            return null;
        }

        $staf = $pelaku->can('ppdb.daftarkan') || $pelaku->can('murid.ubah');

        if (! $staf && ! RateLimiter::attempt("periksa-nik:{$pelaku->id}", self::BATAS_PER_MENIT, fn (): bool => true, 60)) {
            return self::PESAN_TERLALU_SERING;
        }

        $murid = Murid::query()
            ->where('nik', $nik)
            ->when($kecualiMuridId !== null, fn ($kueri) => $kueri->whereKeyNot($kecualiMuridId))
            ->first();

        $pendaftaran = Pendaftaran::query()
            ->where('nik', $nik)
            ->whereNotIn('status', [StatusPendaftaran::Dibatalkan->value, StatusPendaftaran::Ditolak->value])
            ->when($kecualiPendaftaranId !== null, fn ($kueri) => $kueri->whereKeyNot($kecualiPendaftaranId))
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
     * Pesan untuk wali: nama anak hanya disebut jika NIK itu milik anaknya sendiri. NIK yang dipakai anak lain
     * mendapat pesan umum tanpa nama, status, atau petunjuk lain.
     */
    private function pesanWali(Akun $pelaku, ?Murid $murid, ?Pendaftaran $pendaftaran): ?string
    {
        if ($murid !== null && $pelaku->anak()->whereKey($murid->id)->exists()) {
            return "NIK ini sudah terdata sebagai anak Anda, {$murid->nama_lengkap}. Jika Anda mendaftarkan adiknya, periksa kembali NIK-nya.";
        }

        if ($pendaftaran !== null && $pendaftaran->akun_id === $pelaku->id) {
            return "Anda sudah membuat pendaftaran dengan NIK ini ({$pendaftaran->label()}). Periksa apakah NIK salah ketik atau pendaftaran ganda.";
        }

        return $murid !== null || $pendaftaran !== null ? self::PESAN_UMUM : null;
    }
}
