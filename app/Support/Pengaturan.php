<?php

namespace App\Support;

use App\Enums\Sistem\KunciPengaturan;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Pembaca pengaturan sistem. Semua baris dibaca sekali dari cache, karena sebagian pengaturan
 * dipakai di setiap halaman. Cache dihapus setiap kali pengaturan disimpan (SimpanPengaturan),
 * sehingga perubahan langsung terlihat. Nilai yang kosong memakai bawaan dari KunciPengaturan.
 */
class Pengaturan
{
    public const KUNCI_CACHE = 'pengaturan.semua';

    /** @var array<string, mixed>|null Salinan untuk satu permintaan, agar cache tidak dibaca berulang kali. */
    private ?array $salinan = null;

    /**
     * Nilai pengaturan: yang tersimpan, atau bawaan jika belum diisi.
     */
    public function ambil(KunciPengaturan $kunci): mixed
    {
        $nilai = $this->semua()[$kunci->value] ?? null;

        return $nilai ?? $kunci->bawaan();
    }

    /**
     * Nilai yang benar-benar tersimpan di database, tanpa bawaan. Kosong jika belum diisi.
     */
    public function tersimpan(KunciPengaturan $kunci): mixed
    {
        return $this->semua()[$kunci->value] ?? null;
    }

    /**
     * Nama aplikasi yang tampil di judul halaman dan bilah atas.
     */
    public function namaAplikasi(): string
    {
        return (string) $this->ambil(KunciPengaturan::NamaAplikasi);
    }

    /**
     * Kepanjangan nama aplikasi (bawaan: "Teknologi Layanan Akademik & Guru Al Kautsar").
     */
    public function kepanjanganAplikasi(): string
    {
        return (string) $this->ambil(KunciPengaturan::KepanjanganAplikasi);
    }

    /**
     * Nama aplikasi diikuti nama sekolah ("TELAGA RA Al Kautsar"), atau nama aplikasi saja jika nama sekolah kosong.
     */
    public function namaAplikasiLengkap(): string
    {
        return trim($this->namaAplikasi().' '.$this->namaSekolah());
    }

    /**
     * Judul tab peramban: "Nama halaman · TELAGA nama sekolah" (spec 11.1), tanpa awalan jika halamannya tidak bernama.
     */
    public function judulTab(?string $halaman = null): string
    {
        $halaman = trim(strip_tags((string) $halaman));

        return ($halaman !== '' ? $halaman.' · ' : '').$this->namaAplikasiLengkap();
    }

    /**
     * Nama sekolah, atau teks kosong jika belum diisi.
     */
    public function namaSekolah(): string
    {
        return (string) $this->ambil(KunciPengaturan::NamaSekolah);
    }

    /**
     * Alamat publik logo sekolah, atau null jika belum ada. Logo disimpan di disk publik (arsi 5).
     */
    public function urlLogo(): ?string
    {
        $lokasi = $this->ambil(KunciPengaturan::Logo);

        return is_string($lokasi) && $lokasi !== '' ? Storage::disk('public')->url($lokasi) : null;
    }

    /**
     * Alamat mutlak logo untuk email (Task 14.29): logo yang diunggah, atau logo bawaan `public/images/logo-ra.png` bila belum ada.
     * Email dibuka di luar situs, jadi alamatnya harus lengkap dengan alamat dasar dari `APP_URL`.
     */
    public function urlLogoEmail(): string
    {
        $url = $this->urlLogo() ?? '/images/logo-ra.png';

        return str_starts_with($url, 'http') ? $url : rtrim((string) config('app.url'), '/').'/'.ltrim($url, '/');
    }

    /**
     * Nomor WhatsApp sekolah untuk baris bantuan di kaki email, atau null bila belum diisi.
     */
    public function nomorBantuan(): ?string
    {
        $nomor = preg_replace('/\D/', '', (string) $this->ambil(KunciPengaturan::KontakWhatsapp));

        return $nomor === '' ? null : $nomor;
    }

    /**
     * Salinan pembaca yang memakai nilai draf, untuk pratinjau. Tidak menyimpan apa pun; nilai null kembali ke bawaan.
     *
     * @param  array<string, mixed>  $draf  dikunci nama pengaturan
     */
    public function denganDraf(array $draf): self
    {
        $salinan = clone $this;
        $salinan->salinan = array_merge($this->semua(), $draf);

        return $salinan;
    }

    /**
     * Menghapus cache dan salinan. Dipanggil setelah pengaturan disimpan.
     */
    public function lupakan(): void
    {
        Cache::forget(self::KUNCI_CACHE);
        $this->salinan = null;
    }

    /**
     * Semua nilai tersimpan, dengan kunci nama pengaturan.
     *
     * @return array<string, mixed>
     */
    private function semua(): array
    {
        if ($this->salinan !== null) {
            return $this->salinan;
        }

        $dariCache = Cache::get(self::KUNCI_CACHE);

        if (is_array($dariCache)) {
            return $this->salinan = $dariCache;
        }

        try {
            $semua = BarisPengaturan::query()->pluck('nilai', 'kunci')->all();
        } catch (QueryException) {
            // Tabel belum dibuat (misalnya saat `migrate` pertama kali): pakai bawaan dan jangan simpan ke cache.
            return [];
        }

        Cache::forever(self::KUNCI_CACHE, $semua);

        return $this->salinan = $semua;
    }
}
