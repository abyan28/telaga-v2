<?php

namespace App\Actions\Kesiswaan;

use App\Enums\Kesiswaan\JenisSemester;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Gate;

/**
 * Usulan isian untuk tombol "Buat tahun ajaran berikutnya" (alur 4): nama dan semua tanggal
 * dari tahun terakhir digeser satu tahun. Hanya mengusulkan, tidak menyimpan apa pun.
 */
class UsulanTahunAjaranBerikutnya
{
    /**
     * Tahun ajaran terakhir (tanggal mulai terbesar) yang menjadi dasar usulan, atau null jika belum ada.
     */
    public function dasar(): ?TahunAjaran
    {
        return TahunAjaran::query()->with('semester')->orderByDesc('tanggal_mulai')->first();
    }

    /**
     * Isian usulan dengan kunci yang sama seperti SimpanTahunAjaran, atau array kosong jika belum ada tahun sebelumnya.
     *
     * @return array<string, string>
     */
    public function handle(Akun $pelaku): array
    {
        Gate::forUser($pelaku)->authorize('akademik.kelola');

        $dasar = $this->dasar();

        if ($dasar === null) {
            return [];
        }

        $mulai = $dasar->tanggal_mulai->copy()->addYearNoOverflow();
        $usulan = [
            'nama' => $mulai->year.'/'.($mulai->year + 1),
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $dasar->tanggal_selesai->copy()->addYearNoOverflow()->toDateString(),
        ];

        foreach ([JenisSemester::Ganjil, JenisSemester::Genap] as $jenis) {
            $semester = $dasar->semesterJenis($jenis);

            if ($semester !== null) {
                $usulan["{$jenis->value}_mulai"] = $semester->tanggal_mulai->copy()->addYearNoOverflow()->toDateString();
                $usulan["{$jenis->value}_selesai"] = $semester->tanggal_selesai->copy()->addYearNoOverflow()->toDateString();
            }
        }

        return $usulan;
    }
}
