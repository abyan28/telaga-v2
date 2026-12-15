<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Semester;
use App\Models\Sistem\Akun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Mengatur tanggal akhir hitung dan tanggal pembagian rapor satu semester (alur 9, Kehadiran di rapor; Yang dilihat
 * wali). Tanggal akhir hitung kosong berarti sama dengan tanggal selesai semester. Tahun ajaran yang Selesai terkunci.
 */
class SimpanJadwalRapor
{
    /**
     * Paling lama berapa hari setelah semester selesai rapor boleh dibagikan (keputusan pemilik projek, 2026-12-16).
     */
    public const BATAS_HARI_PEMBAGIAN = 60;

    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan kedua tanggal. Tanggal akhir hitung harus di dalam semester. Tanggal pembagian rapor tidak boleh sebelum
     * semester mulai dan paling lambat `BATAS_HARI_PEMBAGIAN` hari setelah semester selesai.
     *
     * @param  array<string, mixed>  $data  kunci: tanggal_akhir_hitung (boleh kosong), tanggal_pembagian_rapor (boleh kosong)
     */
    public function handle(Akun $pelaku, Semester $semester, array $data): Semester
    {
        Gate::forUser($pelaku)->authorize('rapor.jadwal');

        $isian = Validator::make($data, [
            'tanggal_akhir_hitung' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_pembagian_rapor' => ['nullable', 'date_format:Y-m-d'],
        ], [], ['tanggal_akhir_hitung' => 'Batas tanggal kehadiran', 'tanggal_pembagian_rapor' => 'Tanggal pembagian rapor'])->validate();

        return DB::transaction(function () use ($pelaku, $semester, $isian): Semester {
            $semester = Semester::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($semester->id);

            if ($semester->tahunAjaran->terkunci()) {
                throw ValidationException::withMessages(['tanggal_akhir_hitung' => "Tahun ajaran {$semester->tahunAjaran->nama} sudah Selesai dan datanya dikunci."]);
            }

            $akhir = filled($isian['tanggal_akhir_hitung'] ?? null) ? Carbon::parse($isian['tanggal_akhir_hitung'])->startOfDay() : null;

            if ($akhir !== null && ($akhir->lt($semester->tanggal_mulai) || $akhir->gt($semester->tanggal_selesai))) {
                throw ValidationException::withMessages(['tanggal_akhir_hitung' => 'Batas tanggal kehadiran harus di dalam semester ('.$semester->tanggal_mulai->format('d/m/Y').' sampai '.$semester->tanggal_selesai->format('d/m/Y').').']);
            }

            $bagi = filled($isian['tanggal_pembagian_rapor'] ?? null) ? Carbon::parse($isian['tanggal_pembagian_rapor'])->startOfDay() : null;
            $paling = $semester->tanggal_selesai->copy()->startOfDay()->addDays(self::BATAS_HARI_PEMBAGIAN);

            if ($bagi !== null && ($bagi->lt($semester->tanggal_mulai) || $bagi->gt($paling))) {
                throw ValidationException::withMessages(['tanggal_pembagian_rapor' => 'Tanggal pembagian rapor harus antara '.$semester->tanggal_mulai->format('d/m/Y').' dan '.$paling->format('d/m/Y').' (paling lambat '.self::BATAS_HARI_PEMBAGIAN.' hari setelah semester selesai).']);
            }

            $lama = $this->ringkas($semester);
            $semester->update([
                'tanggal_akhir_hitung' => $akhir?->toDateString(),
                'tanggal_pembagian_rapor' => $bagi?->toDateString(),
            ]);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $this->ringkas($semester->refresh()));

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::JadwalRaporSimpan, "mengatur jadwal rapor semester {$semester->jenis->label()} {$semester->tahunAjaran->nama}", $semester, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $semester;
        });
    }

    /**
     * Kolom jadwal yang dicatat di log.
     *
     * @return array<string, string|null>
     */
    private function ringkas(Semester $semester): array
    {
        return [
            'tanggal_akhir_hitung' => $semester->tanggal_akhir_hitung?->toDateString(),
            'tanggal_pembagian_rapor' => $semester->tanggal_pembagian_rapor?->toDateString(),
        ];
    }
}
