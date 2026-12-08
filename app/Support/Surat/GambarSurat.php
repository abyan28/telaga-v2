<?php

namespace App\Support\Surat;

use App\Enums\Sistem\KunciPengaturan;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\Storage;

/**
 * Gambar tanda tangan Kepala RA dan stempel sekolah (alur 11). Berkasnya privat dan hanya dibaca untuk membuat PDF surat
 * serta pratinjau di halaman unggahnya. Gambar tanda tangan menyimpan akun pemiliknya.
 */
class GambarSurat
{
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
