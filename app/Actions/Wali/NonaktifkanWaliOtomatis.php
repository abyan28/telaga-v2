<?php

namespace App\Actions\Wali;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Wali\SyaratKeuanganWali;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Menonaktifkan otomatis akun wali yang semua anaknya sudah tidak bersekolah dan tidak punya tanggungan keuangan,
 * 30 hari setelah syaratnya terpenuhi (alur 3, Penonaktifan). Dijalankan harian oleh `telaga:nonaktifkan-wali-otomatis`.
 */
class NonaktifkanWaliOtomatis
{
    /** Lama menunggu sejak syarat terpenuhi sebelum akun dinonaktifkan. */
    public const HARI_TUNGGU = 30;

    public function __construct(private CatatLog $catat, private SyaratKeuanganWali $keuangan) {}

    /**
     * Memeriksa semua akun wali Aktif yang punya anak. Mengisi `tanggal_calon_nonaktif` saat syarat terpenuhi,
     * mengosongkannya lagi jika tidak lagi terpenuhi, dan menonaktifkan akun yang sudah lewat 30 hari.
     * Akun yang juga berperan staf tidak pernah diproses.
     *
     * @return array{dinonaktifkan: int, ditandai: int, dikosongkan: int}
     */
    public function handle(?CarbonInterface $sekarang = null): array
    {
        $hariIni = ($sekarang ?? now())->copy()->startOfDay();
        $hasil = ['dinonaktifkan' => 0, 'ditandai' => 0, 'dikosongkan' => 0];

        Akun::query()
            ->where('status', Akun::STATUS_AKTIF)
            ->whereHas('anak')
            ->whereHas('peran', fn ($peran) => $peran->where('peran.kode', PeranBawaan::Wali->value))
            ->eachById(function (Akun $akun) use ($hariIni, &$hasil): void {
                $akun->load('peran');

                if ($akun->punyaPeranStaf()) {
                    return;
                }

                $tindakan = DB::transaction(fn (): ?string => $this->proses($akun, $hariIni));

                if ($tindakan !== null) {
                    $hasil[$tindakan]++;
                }
            });

        return $hasil;
    }

    /**
     * Memproses satu akun. Mengembalikan tindakan yang dilakukan: dinonaktifkan, ditandai, atau dikosongkan.
     */
    private function proses(Akun $akun, CarbonInterface $hariIni): ?string
    {
        $akun = Akun::query()->lockForUpdate()->findOrFail($akun->id);

        if ($akun->status !== Akun::STATUS_AKTIF) {
            return null;
        }

        $terpenuhiSejak = $this->terpenuhiSejak($akun, $hariIni);

        if ($terpenuhiSejak === null) {
            if ($akun->tanggal_calon_nonaktif === null) {
                return null;
            }

            $akun->forceFill(['tanggal_calon_nonaktif' => null])->save();

            return 'dikosongkan';
        }

        $tindakan = null;

        if ($akun->tanggal_calon_nonaktif?->toDateString() !== $terpenuhiSejak->toDateString()) {
            $akun->forceFill(['tanggal_calon_nonaktif' => $terpenuhiSejak->toDateString()])->save();
            $tindakan = 'ditandai';
        }

        if ($hariIni->lt($terpenuhiSejak->copy()->addDays(self::HARI_TUNGGU))) {
            return $tindakan;
        }

        $akun->forceFill([
            'status' => Akun::STATUS_NONAKTIF,
            'nonaktif_karena' => Akun::NONAKTIF_OTOMATIS,
            'dinonaktifkan_oleh_id' => null,
            'dinonaktifkan_pada' => now(),
        ])->save();

        $akun->keluarkanDariSesiLain();

        $this->catat->handle(
            AksiLog::AkunNonaktifkanOtomatis,
            "menonaktifkan otomatis akun wali {$akun->nama}",
            $akun,
            nilaiLama: ['status' => Akun::STATUS_AKTIF],
            nilaiBaru: ['status' => Akun::STATUS_NONAKTIF, 'nonaktif_karena' => Akun::NONAKTIF_OTOMATIS],
            dataTambahan: ['terpenuhi_sejak' => $terpenuhiSejak->toDateString()],
        );

        return 'dinonaktifkan';
    }

    /**
     * Tanggal semua syarat terpenuhi: yang lebih akhir antara tanggal keluar anak terakhir dan tanggal syarat keuangan.
     * Kosong jika masih ada anak yang bersekolah atau syarat keuangan belum terpenuhi.
     */
    private function terpenuhiSejak(Akun $akun, CarbonInterface $hariIni): ?CarbonInterface
    {
        $anak = $akun->anak()->get();

        if ($anak->isEmpty() || $anak->contains(fn (Murid $murid): bool => ! $murid->status->sudahTidakBersekolah())) {
            return null;
        }

        $keuangan = $this->keuangan->terpenuhiSejak($akun);

        if ($keuangan === null) {
            return null;
        }

        // Anak yang keluar tanpa tanggal (misalnya Calon yang mengundurkan diri) dihitung sejak tanggal calon nonaktif
        // yang sudah tercatat, atau hari ini jika belum ada, supaya hitungannya tidak bergeser setiap hari.
        $tanggalAnak = $anak
            ->map(fn (Murid $murid): CarbonInterface => $murid->tanggal_keluar ?? $akun->tanggal_calon_nonaktif ?? $hariIni)
            ->max();

        return $tanggalAnak->gt($keuangan) ? $tanggalAnak->copy()->startOfDay() : $keuangan->copy()->startOfDay();
    }
}
