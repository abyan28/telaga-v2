<?php

namespace App\Support\Rapor;

use App\Enums\Sistem\KunciPengaturan;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\Storage;

/**
 * Gambar latar PDF rapor (alur 9, Cetak): latar halaman rapor dan latar halaman Dokumentasi Kegiatan. Yang dipakai
 * adalah gambar yang diunggah Operator di halaman Tampilan Rapor (disimpan privat di disk `local`), atau gambar bawaan
 * dari `resources/img/rapor/` bila belum ada. Gambar bawaan berasal dari template Word 2026/2027. Logo Qiroati rapor
 * hafalan diunggah di tempat yang sama, tetapi tidak punya gambar bawaan.
 */
class LatarRapor
{
    /** Kunci jenis latar dan pengaturan yang menyimpan lokasinya. */
    public const JENIS = ['rapor' => KunciPengaturan::LatarRapor, 'dokumentasi' => KunciPengaturan::LatarDokumentasi, 'qiroati' => KunciPengaturan::LogoQiroati];

    public function __construct(private Pengaturan $pengaturan) {}

    /**
     * Lokasi berkas latar halaman rapor di komputer (jalur penuh dengan garis miring biasa).
     */
    public function rapor(): string
    {
        return $this->jalur('rapor');
    }

    /**
     * Lokasi berkas latar halaman Dokumentasi Kegiatan.
     */
    public function dokumentasi(): string
    {
        return $this->jalur('dokumentasi');
    }

    /**
     * Logo Qiroati sebagai data URI, atau null jika belum diunggah.
     */
    public function logoQiroati(): ?string
    {
        return $this->diganti('qiroati') ? $this->uriData('qiroati') : null;
    }

    /**
     * Apakah latar jenis ini sudah diganti Operator.
     */
    public function diganti(string $jenis): bool
    {
        return $this->lokasiUnggahan($jenis) !== null;
    }

    /**
     * Jalur berkas latar: unggahan jika ada dan berkasnya masih ada, selain itu bawaan.
     */
    public function jalur(string $jenis): string
    {
        $lokasi = $this->lokasiUnggahan($jenis);

        if ($lokasi !== null) {
            return str_replace(chr(92), '/', Storage::disk('local')->path($lokasi));
        }

        return self::bawaan($jenis === 'dokumentasi' ? 'latar-dokumentasi.jpg' : 'latar-rapor.jpg');
    }

    /**
     * Isi berkas latar sebagai data URI, untuk pratinjau di halaman Tampilan Rapor.
     */
    public function uriData(string $jenis): string
    {
        $isi = (string) file_get_contents($this->jalur($jenis));
        $tipe = (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi) ?: 'image/jpeg';

        return 'data:'.$tipe.';base64,'.base64_encode($isi);
    }

    /**
     * Lokasi unggahan di disk `local`, atau null jika belum ada atau berkasnya hilang.
     */
    private function lokasiUnggahan(string $jenis): ?string
    {
        $kunci = self::JENIS[$jenis] ?? null;
        $lokasi = $kunci === null ? null : $this->pengaturan->tersimpan($kunci);

        return is_string($lokasi) && $lokasi !== '' && Storage::disk('local')->exists($lokasi) ? $lokasi : null;
    }

    /**
     * Jalur gambar bawaan di `resources/img/rapor/`.
     */
    private static function bawaan(string $berkas): string
    {
        return str_replace(chr(92), '/', resource_path('img/rapor/'.$berkas));
    }
}
