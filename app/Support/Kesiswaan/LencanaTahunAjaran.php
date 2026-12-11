<?php

namespace App\Support\Kesiswaan;

use App\Models\Kesiswaan\TahunAjaran;
use Illuminate\Support\Carbon;

/**
 * Isi lencana tahun ajaran di bilah atas panel staf (Task 11.15): nama tahun Aktif dan, bila hari itu masuk
 * rentang salah satu semesternya, nama semester. Hanya tampilan; tidak menyaring data apa pun.
 */
class LencanaTahunAjaran
{
    /**
     * Isi lencana untuk tanggal tertentu (bawaan hari ini). `ada` bernilai false bila belum ada tahun Aktif.
     *
     * @return array{ada: bool, tahun: string, semester: string|null}
     */
    public static function untuk(?Carbon $hari = null): array
    {
        $tahun = TahunAjaran::aktif();

        if ($tahun === null) {
            return ['ada' => false, 'tahun' => '', 'semester' => null];
        }

        $hari = ($hari ?? now())->copy()->startOfDay();
        $semester = $tahun->semester->first(
            fn ($s) => $hari->betweenIncluded($s->tanggal_mulai->copy()->startOfDay(), $s->tanggal_selesai->copy()->startOfDay()),
        );

        return ['ada' => true, 'tahun' => $tahun->nama, 'semester' => $semester?->jenis->label()];
    }
}
