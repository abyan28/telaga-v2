<?php

namespace App\Support\Peta;

use App\Enums\Kesiswaan\JarakKeSekolah;
use App\Enums\Kesiswaan\Transportasi;
use App\Enums\Kesiswaan\WaktuTempuh;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Sistem\Akun;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Mengusulkan jarak dan waktu tempuh rumah ke sekolah lewat OpenRouteService (alur 5, Data tambahan untuk EMIS; spec 5.9).
 * Dipanggil dari server dengan kunci di `.env`. Hanya dua titik yang dikirim, tanpa nama atau identitas anak, dan koordinat
 * tidak pernah ditulis ke log. Kegagalan apa pun menghasilkan pesan, bukan pengecualian, sehingga penyimpanan tidak terhalang.
 */
class HitungJarakSekolah
{
    /** Panggilan per akun per jam. */
    public const BATAS_PER_JAM = 20;

    /** Panggilan per hari untuk seluruh sistem, di bawah kuota gratis 2.000 per hari. */
    public const BATAS_PER_HARI = 600;

    public const PESAN_GAGAL = 'Jarak belum dapat dihitung otomatis. Pilih sendiri.';

    public const PESAN_BATAS = 'Perhitungan otomatis terlalu sering dipakai. Coba lagi nanti atau pilih sendiri.';

    public function __construct(private Pengaturan $pengaturan) {}

    /**
     * Apakah kunci layanan sudah diisi di `.env`. Tanpa kunci, fitur mati.
     */
    public function tersedia(): bool
    {
        return filled(config('services.openrouteservice.key'));
    }

    /**
     * Menghitung usulan dari titik rumah ke titik sekolah di Pengaturan. Moda mengikuti transportasi: jalan kaki, sepeda,
     * atau kendaraan bermotor untuk selainnya.
     */
    public function usulkan(Akun $pelaku, mixed $lintang, mixed $bujur, ?Transportasi $transportasi): HasilJarak
    {
        if (! $this->tersedia()) {
            return HasilJarak::gagal('Perhitungan otomatis belum diaktifkan. Pilih sendiri.');
        }

        if (! is_numeric($lintang) || ! is_numeric($bujur)) {
            return HasilJarak::gagal('Isi lokasi rumah di peta lebih dulu.');
        }

        $sekolah = $this->pengaturan->tersimpan(KunciPengaturan::TitikPeta);

        if (! is_array($sekolah) || ! isset($sekolah['lintang'], $sekolah['bujur'])) {
            return HasilJarak::gagal('Titik sekolah belum diisi di Pengaturan. Pilih jarak sendiri.');
        }

        if (! $this->izinkanPanggilan($pelaku)) {
            return HasilJarak::gagal(self::PESAN_BATAS);
        }

        $rute = $this->ambilRute(self::profil($transportasi), [(float) $bujur, (float) $lintang], [(float) $sekolah['bujur'], (float) $sekolah['lintang']]);

        if ($rute === null) {
            return HasilJarak::gagal(self::PESAN_GAGAL);
        }

        return HasilJarak::berhasil(self::rentangJarak($rute['jarak']), self::rentangWaktu($rute['durasi']));
    }

    /**
     * Profil rute OpenRouteService untuk transportasi anak.
     */
    public static function profil(?Transportasi $transportasi): string
    {
        return match ($transportasi) {
            Transportasi::JalanKaki => 'foot-walking',
            Transportasi::Sepeda => 'cycling-regular',
            default => 'driving-car',
        };
    }

    /**
     * Jarak (meter) menjadi rentang EMIS. Mulai 5 km dibulatkan ke kilometer terdekat, karena rentang EMIS tidak
     * menyisakan jarak di antara 10 dan 11 km.
     */
    public static function rentangJarak(float $meter): JarakKeSekolah
    {
        if ($meter < 5000) {
            return JarakKeSekolah::Kurang5Km;
        }

        return match (true) {
            round($meter / 1000) <= 10 => JarakKeSekolah::Antara5Dan10Km,
            round($meter / 1000) <= 20 => JarakKeSekolah::Antara11Dan20Km,
            round($meter / 1000) <= 30 => JarakKeSekolah::Antara21Dan30Km,
            default => JarakKeSekolah::Lebih30Km,
        };
    }

    /**
     * Durasi (detik) menjadi rentang EMIS, dibulatkan ke menit penuh ke atas. Rentang 40 sampai 59 menit masuk 1-2 jam.
     */
    public static function rentangWaktu(float $detik): WaktuTempuh
    {
        $menit = (int) ceil($detik / 60);

        return match (true) {
            $menit <= 10 => WaktuTempuh::Menit1Sampai10,
            $menit <= 19 => WaktuTempuh::Menit10Sampai19,
            $menit <= 29 => WaktuTempuh::Menit20Sampai29,
            $menit <= 39 => WaktuTempuh::Menit30Sampai39,
            $menit <= 120 => WaktuTempuh::Jam1Sampai2,
            default => WaktuTempuh::LebihDari2Jam,
        };
    }

    /**
     * Menghitung satu panggilan terhadap batas per akun dan batas harian sistem.
     */
    private function izinkanPanggilan(Akun $pelaku): bool
    {
        $kunciHari = 'ors:hari:'.now()->format('Ymd');
        Cache::add($kunciHari, 0, now()->endOfDay()->addHour());

        if ((int) Cache::get($kunciHari, 0) >= self::BATAS_PER_HARI) {
            return false;
        }

        if (! RateLimiter::attempt("ors-jarak:{$pelaku->id}", self::BATAS_PER_JAM, fn (): bool => true, 3600)) {
            return false;
        }

        Cache::increment($kunciHari);

        return true;
    }

    /**
     * Memanggil layanan rute. Hasilnya jarak (meter) dan durasi (detik), atau null jika gagal. Yang dicatat di log hanya
     * jenis galatnya.
     *
     * @param  array{0: float, 1: float}  $dari  bujur, lintang
     * @param  array{0: float, 1: float}  $ke  bujur, lintang
     * @return array{jarak: float, durasi: float}|null
     */
    private function ambilRute(string $profil, array $dari, array $ke): ?array
    {
        $alamat = rtrim((string) config('services.openrouteservice.url'), '/')."/v2/directions/{$profil}";

        try {
            $jawaban = Http::timeout((int) config('services.openrouteservice.batas_waktu'))
                ->withHeaders(['Authorization' => (string) config('services.openrouteservice.key')])
                ->acceptJson()
                ->post($alamat, ['coordinates' => [$dari, $ke]]);
        } catch (Throwable $galat) {
            Log::warning('OpenRouteService tidak dapat dihubungi.', ['galat' => $galat::class]);

            return null;
        }

        if (! $jawaban->successful()) {
            Log::warning('OpenRouteService menolak permintaan.', ['status' => $jawaban->status()]);

            return null;
        }

        $jarak = $jawaban->json('routes.0.summary.distance');
        $durasi = $jawaban->json('routes.0.summary.duration');

        if (! is_numeric($jarak) || ! is_numeric($durasi)) {
            Log::warning('Jawaban OpenRouteService tidak terbaca.');

            return null;
        }

        return ['jarak' => (float) $jarak, 'durasi' => (float) $durasi];
    }
}
