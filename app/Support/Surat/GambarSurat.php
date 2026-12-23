<?php

namespace App\Support\Surat;

use App\Enums\Sistem\KunciPengaturan;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Gambar tanda tangan Kepala RA dan stempel sekolah (alur 11). Berkasnya privat dan hanya dibaca saat surat diterbitkan
 * serta untuk pratinjau di halaman unggahnya. Gambar tanda tangan menyimpan akun pemiliknya.
 */
class GambarSurat
{
    /** Tinggi gambar gabungan dalam piksel. */
    private const TINGGI = 300;

    public function __construct(private Pengaturan $pengaturan) {}

    /**
     * Akun pemilik gambar tanda tangan, atau null jika belum diunggah.
     */
    public function pemilikTandaTangan(): ?int
    {
        $nilai = $this->pengaturan->tersimpan(KunciPengaturan::GambarTandaTangan);

        return is_array($nilai) ? (int) ($nilai['akun_id'] ?? 0) : null;
    }

    /**
     * Gambar tanda tangan sebagai data URI, hanya jika pemiliknya penanda tangan surat itu.
     */
    public function tandaTangan(?int $penandaId): ?string
    {
        if ($penandaId === null || $this->pemilikTandaTangan() !== $penandaId) {
            return null;
        }

        $nilai = $this->pengaturan->tersimpan(KunciPengaturan::GambarTandaTangan);

        return $this->dataUri(is_array($nilai) ? ($nilai['lokasi'] ?? null) : null);
    }

    /**
     * Gambar stempel sebagai data URI.
     */
    public function stempel(): ?string
    {
        return $this->dataUri($this->pengaturan->tersimpan(KunciPengaturan::GambarStempel));
    }

    /**
     * Berkas PNG sementara berisi tanda tangan yang ditimpa stempel di sisi kirinya, untuk penanda `${ttd}`. Null bila
     * gambar tanda tangan belum ada atau bukan milik penanda tangan. Pemanggil menghapus berkasnya setelah dipakai.
     */
    public function gabungan(?int $penandaId): ?string
    {
        if ($penandaId === null || $this->pemilikTandaTangan() !== $penandaId) {
            return null;
        }
        $tandaTangan = $this->isi($this->lokasiTandaTangan());
        if ($tandaTangan === null) {
            return null;
        }

        $gambar = new ImageManager(new Driver);
        $ttd = $gambar->read($tandaTangan)->scale(height: self::TINGGI);
        $stempel = ($isi = $this->isi($this->pengaturan->tersimpan(KunciPengaturan::GambarStempel))) === null
            ? null
            : $gambar->read($isi)->scale(height: self::TINGGI);

        // Stempel di kiri, tanda tangan mulai dari tengah stempel, lalu stempel digambar di atasnya.
        $geser = $stempel === null ? 0 : intdiv($stempel->width(), 2);
        $kanvas = $gambar->create(max($geser + $ttd->width(), $stempel?->width() ?? 0), self::TINGGI)
            ->place($ttd, 'top-left', $geser);
        if ($stempel !== null) {
            $kanvas->place($stempel, 'top-left');
        }

        $lokasi = (string) tempnam(sys_get_temp_dir(), 'ttd');
        file_put_contents($lokasi, (string) $kanvas->toPng());

        return $lokasi;
    }

    /**
     * Lokasi berkas gambar tanda tangan.
     */
    private function lokasiTandaTangan(): mixed
    {
        $nilai = $this->pengaturan->tersimpan(KunciPengaturan::GambarTandaTangan);

        return is_array($nilai) ? ($nilai['lokasi'] ?? null) : null;
    }

    /**
     * Isi PNG privat, atau null bila tidak ada.
     */
    private function isi(mixed $lokasi): ?string
    {
        if (! is_string($lokasi) || $lokasi === '' || ! Storage::disk('local')->exists($lokasi)) {
            return null;
        }

        return Storage::disk('local')->get($lokasi);
    }

    /**
     * Membaca PNG privat menjadi data URI.
     */
    private function dataUri(mixed $lokasi): ?string
    {
        if (! is_string($lokasi) || $lokasi === '' || ! Storage::disk('local')->exists($lokasi)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode((string) Storage::disk('local')->get($lokasi));
    }
}
