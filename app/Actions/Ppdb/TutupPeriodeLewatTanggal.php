<?php

namespace App\Actions\Ppdb;

use App\Models\Ppdb\PeriodePpdb;

/**
 * Tugas terjadwal harian: menutup periode Dibuka yang tanggal tutupnya sudah lewat (keputusan 1 spec 4.1).
 * Aman dijalankan berulang, karena periode yang sudah Ditutup tidak terpilih lagi.
 */
class TutupPeriodeLewatTanggal
{
    public function __construct(private TutupPeriodePpdb $tutup) {}

    /**
     * Menutup setiap periode yang lewat tanggal tutup. Hasilnya nama periode yang ditutup.
     *
     * @return list<string>
     */
    public function handle(): array
    {
        $hasil = [];

        foreach (PeriodePpdb::query()->lewatTanggalTutup()->with('tahunAjaran')->get() as $periode) {
            $this->tutup->handle(null, $periode);
            $hasil[] = $periode->nama();
        }

        return $hasil;
    }
}
