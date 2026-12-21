<?php

namespace App\Support\Surat;

use App\Enums\Sistem\KunciPengaturan;
use App\Support\Pengaturan;
use App\Support\Sistem\FormatNomorTelepon;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Kop surat dari identitas sekolah di pengaturan (alur 11). Hasilnya data biasa, sehingga dapat disalin ke surat yang
 * terbit dan tidak berubah saat pengaturan diubah.
 *
 * @phpstan-type Kop array{logo: string|null, yayasan: string, sekolah: string, identitas: string, alamat: string, kontak: string, kota: string}
 */
class KopSurat
{
    /** Sisi terpanjang logo di salinan surat, agar salinan tidak membengkak. */
    private const SISI_LOGO = 300;

    public function __construct(private Pengaturan $pengaturan) {}

    /**
     * Kop menurut pengaturan sekarang.
     *
     * @return Kop
     */
    public function data(): array
    {
        $teks = fn (KunciPengaturan $kunci): string => trim((string) $this->pengaturan->ambil($kunci));
        $gabung = fn (array $bagian): string => implode(' · ', array_filter($bagian));

        return [
            'logo' => $this->logo(),
            'yayasan' => $teks(KunciPengaturan::NamaYayasan),
            'sekolah' => $teks(KunciPengaturan::NamaSekolah),
            'identitas' => $gabung([
                $teks(KunciPengaturan::Nsm) === '' ? '' : 'NSM : '.$teks(KunciPengaturan::Nsm),
                $teks(KunciPengaturan::Npsn) === '' ? '' : 'NPSN : '.$teks(KunciPengaturan::Npsn),
            ]),
            'alamat' => $teks(KunciPengaturan::Alamat) === '' ? '' : 'Alamat : '.$teks(KunciPengaturan::Alamat),
            'kontak' => $gabung([
                $teks(KunciPengaturan::KontakWhatsapp) === '' ? '' : 'WA '.FormatNomorTelepon::tampil($teks(KunciPengaturan::KontakWhatsapp)),
                $teks(KunciPengaturan::KontakEmail),
            ]),
            'kota' => $teks(KunciPengaturan::Kota),
        ];
    }

    /**
     * Logo sekolah yang dikecilkan sebagai data URI, atau logo bawaan jika belum diunggah.
     */
    private function logo(): ?string
    {
        $lokasi = $this->pengaturan->ambil(KunciPengaturan::Logo);
        $berkas = is_string($lokasi) && $lokasi !== '' && Storage::disk('public')->exists($lokasi)
            ? Storage::disk('public')->path($lokasi)
            : public_path('images/logo-ra.png');

        if (! is_file($berkas)) {
            return null;
        }

        try {
            return (new ImageManager(new Driver))->read($berkas)->scaleDown(self::SISI_LOGO, self::SISI_LOGO)->toPng()->toDataUri();
        } catch (Throwable) {
            return null;
        }
    }
}
