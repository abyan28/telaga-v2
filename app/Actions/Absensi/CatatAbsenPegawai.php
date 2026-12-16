<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Absensi\MetodeAbsen;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\TitikAbsen;
use App\Models\Sistem\Akun;
use App\Support\Absensi\JarakLokasi;
use App\Support\Absensi\KalenderSekolah;
use App\Support\Pengaturan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Absen Masuk atau Pulang dari ponsel (alur 10, arsi 7). Jarak ke titik dihitung di server dan jamnya jam server.
 * Koordinat pegawai hanya dipakai untuk menghitung jarak, tidak disimpan dan tidak masuk log.
 */
class CatatAbsenPegawai
{
    public const MASUK = 'masuk';

    public const PULANG = 'pulang';

    /** Akurasi lokasi terburuk yang diterima, dalam meter (arsi 7). */
    public const BATAS_AKURASI = 50;

    public const PESAN_TIDAK_AKURAT = 'Lokasi belum akurat, coba lagi di luar ruangan';

    public const PESAN_PONSEL_MATI = 'Absen dari ponsel pribadi sedang dimatikan. Tempelkan kartu di HP absensi.';

    public function __construct(private CatatLog $catat, private KalenderSekolah $kalender, private Pengaturan $pengaturan) {}

    /**
     * Mencatat absen hari ini untuk akun wajib absen.
     *
     * @param  string  $arah  `masuk` atau `pulang`
     * @param  mixed  $lintang  lintang lokasi ponsel, derajat
     * @param  mixed  $bujur  bujur lokasi ponsel, derajat
     * @param  mixed  $akurasi  akurasi yang dilaporkan ponsel, meter
     */
    public function handle(Akun $pegawai, string $arah, mixed $lintang, mixed $bujur, mixed $akurasi): AbsensiPegawai
    {
        if (! $pegawai->wajib_absen || $pegawai->status !== Akun::STATUS_AKTIF) {
            throw new AuthorizationException('Akun ini tidak ditandai wajib absen.');
        }

        abort_unless(in_array($arah, [self::MASUK, self::PULANG], true), 404);

        // Menyembunyikan tombol bukan pemeriksaan: server menolak selama pengaturan Absen dari Ponsel Pribadi mati.
        if (! $this->pengaturan->ambil(KunciPengaturan::AbsenPonselAktif)) {
            throw ValidationException::withMessages(['lokasi' => self::PESAN_PONSEL_MATI]);
        }

        $isian = Validator::make(['lintang' => $lintang, 'bujur' => $bujur, 'akurasi' => $akurasi], [
            'lintang' => ['required', 'numeric', 'between:-90,90'],
            'bujur' => ['required', 'numeric', 'between:-180,180'],
            'akurasi' => ['required', 'numeric', 'min:0'],
        ], ['*' => 'Lokasi ponsel tidak terbaca. Coba lagi.'])->validate();

        if ((float) $isian['akurasi'] > self::BATAS_AKURASI) {
            throw ValidationException::withMessages(['lokasi' => self::PESAN_TIDAK_AKURAT]);
        }

        $sekarang = now();

        if (! $this->kalender->hariKerja($sekarang)) {
            throw ValidationException::withMessages(['lokasi' => 'Hari ini bukan hari kerja, jadi tidak perlu absen.']);
        }

        [$titik, $jarak] = $this->titikTerdekat((float) $isian['lintang'], (float) $isian['bujur']);

        return DB::transaction(function () use ($pegawai, $arah, $titik, $jarak, $isian, $sekarang): AbsensiPegawai {
            // Baris akun dikunci agar dua ketukan bersamaan tidak membuat dua catatan.
            Akun::query()->whereKey($pegawai->id)->lockForUpdate()->first();

            $catatan = AbsensiPegawai::query()->where('akun_id', $pegawai->id)->whereDate('tanggal', $sekarang)->first();
            $jam = $sekarang->format('H:i').':00';
            $lokasi = ["titik_{$arah}_id" => $titik->id, "jarak_{$arah}" => (int) round($jarak), "akurasi_{$arah}" => (int) round((float) $isian['akurasi']), "metode_{$arah}" => MetodeAbsen::Ponsel->value];

            if ($arah === self::MASUK) {
                if ($catatan?->jam_masuk !== null) {
                    throw ValidationException::withMessages(['lokasi' => 'Anda sudah absen masuk hari ini.']);
                }

                if ($catatan !== null) {
                    throw ValidationException::withMessages(['lokasi' => 'Hari ini Anda tercatat tidak hadir dengan keterangan. Hubungi Operator jika itu keliru.']);
                }

                $resmi = $this->kalender->jamKerja($sekarang);
                $catatan = AbsensiPegawai::query()->create($lokasi + [
                    'akun_id' => $pegawai->id,
                    'tanggal' => $sekarang->toDateString(),
                    'jam_masuk' => $jam,
                    'jam_masuk_resmi' => $resmi['masuk'].':00',
                    'jam_pulang_resmi' => $resmi['pulang'].':00',
                ]);
            } else {
                if ($catatan?->jam_masuk === null) {
                    throw ValidationException::withMessages(['lokasi' => 'Tombol Pulang baru dapat ditekan setelah absen Masuk.']);
                }

                if ($catatan->jam_pulang !== null) {
                    throw ValidationException::withMessages(['lokasi' => 'Anda sudah absen pulang hari ini.']);
                }

                $catatan->update($lokasi + ['jam_pulang' => $jam]);
            }

            $this->catat->handle(
                $arah === self::MASUK ? AksiLog::AbsenPegawaiMasuk : AksiLog::AbsenPegawaiPulang,
                "absen {$arah} pukul ".AbsensiPegawai::jam($jam)." di {$titik->nama}",
                $catatan,
                nilaiBaru: ['jam' => $jam, 'titik' => $titik->nama, 'jarak' => (int) round($jarak), 'akurasi' => (int) round((float) $isian['akurasi'])],
                pelaku: $pegawai,
            );

            return $catatan;
        });
    }

    /**
     * Titik aktif terdekat yang radiusnya mencakup lokasi, beserta jaraknya. Ditolak jika tidak ada.
     *
     * @return array{0: TitikAbsen, 1: float}
     */
    private function titikTerdekat(float $lintang, float $bujur): array
    {
        $daftar = TitikAbsen::query()->aktif()->get()
            ->map(fn (TitikAbsen $titik): array => [$titik, JarakLokasi::meter($lintang, $bujur, $titik->lintang, $titik->bujur)])
            ->sortBy(fn (array $pasangan): float => $pasangan[1])
            ->values();

        if ($daftar->isEmpty()) {
            throw ValidationException::withMessages(['lokasi' => 'Titik lokasi absen belum diatur. Hubungi Admin.']);
        }

        $cocok = $daftar->first(fn (array $pasangan): bool => $pasangan[1] <= $pasangan[0]->radius);

        if ($cocok === null) {
            [$titik, $jarak] = $daftar->first();

            throw ValidationException::withMessages(['lokasi' => 'Anda berada di luar area absen, sekitar '.number_format($jarak, 0, ',', '.')." meter dari {$titik->nama}."]);
        }

        return $cocok;
    }
}
