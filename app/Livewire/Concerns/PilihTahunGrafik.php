<?php

namespace App\Livewire\Concerns;

use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Models\Kesiswaan\TahunAjaran;
use App\Support\Grafik\PeriodeGrafik;
use App\Support\Grafik\SaringanGrafik;

/**
 * Pilihan tahun ajaran untuk grafik di halaman portal. Yang dapat dipilih hanya tahun yang sudah dimulai dan tahun
 * yang Aktif; nilai lain dari peramban diganti bawaan.
 */
trait PilihTahunGrafik
{
    /** Id tahun ajaran yang dipilih. Kosong berarti bawaan. */
    public string $tahunGrafik = '';

    /**
     * Saringan beserta tahun ajaran terpilih. Tahunnya null jika belum ada tahun ajaran.
     *
     * @return array{0: SaringanGrafik, 1: TahunAjaran|null}
     */
    protected function tahunGrafik(): array
    {
        $tahun = PeriodeGrafik::tahunAjaran()->filter(
            fn (TahunAjaran $t): bool => $t->status === StatusTahunAjaran::Aktif || $t->tanggal_mulai->lte(today()),
        );
        $saringan = PeriodeGrafik::saringan($tahun, ['tahun' => $this->tahunGrafik]);

        return [$saringan, $tahun->get((int) $saringan->nilai)];
    }
}
