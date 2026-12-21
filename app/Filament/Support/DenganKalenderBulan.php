<?php

namespace App\Filament\Support;

use App\Support\Kalender\BulanKalender;
use Illuminate\Support\Carbon;

/**
 * Untuk halaman Livewire yang memuat `<x-kalender-bulan>` (Task 14.19): menyimpan bulan yang dilihat sebagai teks
 * "Y-m" dan menggeser bulannya saat tombol panah ditekan. Nilai dari peramban selalu dibersihkan lewat
 * `BulanKalender::awal()`, sehingga isi yang aneh menjadi bulan ini.
 */
trait DenganKalenderBulan
{
    /** Bulan yang dilihat, "Y-m". Kosong berarti bulan ini. */
    public string $bulanKalender = '';

    /**
     * Daftar properti bulan yang boleh digeser dari peramban. Halaman yang punya lebih dari satu kalender menimpanya.
     *
     * @return list<string>
     */
    protected function propertiBulanKalender(): array
    {
        return ['bulanKalender'];
    }

    /**
     * Batas bulan paling awal dan paling akhir ("Y-m") untuk satu properti; null berarti tanpa batas.
     *
     * @return array{0: string|null, 1: string|null}
     */
    protected function batasBulanKalender(string $properti): array
    {
        return [null, null];
    }

    /**
     * Awal bulan yang sedang dilihat pada properti itu.
     */
    protected function awalBulanKalender(string $properti = 'bulanKalender'): Carbon
    {
        [$min, $maks] = $this->batasBulanKalender($properti);
        $awal = BulanKalender::awal($this->{$properti} === '' ? null : $this->{$properti});
        $teks = $awal->format('Y-m');

        if ($maks !== null && $teks > $maks) {
            return BulanKalender::awal($maks);
        }

        if ($min !== null && $teks < $min) {
            return BulanKalender::awal($min);
        }

        return $awal;
    }

    /**
     * Menggeser bulan: -1 sebelumnya, 1 berikutnya, 0 bulan ini. Properti di luar daftar ditolak diam-diam.
     */
    public function geserBulan(int $arah, string $properti = 'bulanKalender'): void
    {
        if (! in_array($properti, $this->propertiBulanKalender(), true)) {
            return;
        }

        [$min, $maks] = $this->batasBulanKalender($properti);
        $this->{$properti} = BulanKalender::geser($this->awalBulanKalender($properti)->format('Y-m'), $arah, $min, $maks);
    }
}
