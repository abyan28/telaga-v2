<?php

namespace App\Support\Grafik\Staf;

use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Support\Grafik\Grafik;
use App\Support\Grafik\PanelGrafik;
use App\Support\Grafik\SaringanGrafik;
use App\Support\Grafik\SeriGrafik;

/**
 * Pendaftar dan yang diterima per tahun ajaran tujuan. Draf tidak dihitung sebagai pendaftar.
 */
class GrafikPpdbTahunan implements PenyusunGrafik
{
    /**
     * Saringan jalur pendaftaran.
     */
    public function saringan(Akun $akun, array $diminta): array
    {
        return [self::saringanJalur($diminta)];
    }

    /**
     * Saringan jalur dengan pilihan semua jalur.
     *
     * @param  array<string, mixed>  $diminta
     */
    public static function saringanJalur(array $diminta): SaringanGrafik
    {
        return SaringanGrafik::buat('jalur', 'Jalur', ['semua' => 'Semua Jalur'] + JenisPendaftaran::pilihan(), $diminta);
    }

    /**
     * Dua garis: pendaftar dan diterima.
     */
    public function susun(Akun $akun, array $nilai): array
    {
        $jalur = $nilai['jalur'] === 'semua' ? null : $nilai['jalur'];

        $periode = PeriodePpdb::query()->with('tahunAjaran')
            ->withCount([
                'pendaftaran as pendaftar' => fn ($q) => $q->where('status', '!=', StatusPendaftaran::Draf)->when($jalur !== null, fn ($q) => $q->where('jenis', $jalur)),
                'pendaftaran as diterima' => fn ($q) => $q->where('status', StatusPendaftaran::Diterima)->when($jalur !== null, fn ($q) => $q->where('jenis', $jalur)),
            ])
            ->get()->sortBy(fn (PeriodePpdb $p): string => $p->tahunAjaran->tanggal_mulai->toDateString())->values();

        return [new PanelGrafik(new Grafik(
            Grafik::GARIS,
            $periode->map(fn (PeriodePpdb $p): string => $p->tahunAjaran->nama)->values()->all(),
            [
                new SeriGrafik('Pendaftar', $periode->map(fn (PeriodePpdb $p): int => (int) $p->getAttribute('pendaftar'))->values()->all()),
                new SeriGrafik('Diterima', $periode->map(fn (PeriodePpdb $p): int => (int) $p->getAttribute('diterima'))->values()->all(), 2),
            ],
            pesanKosong: 'Belum ada periode PPDB.',
        ))];
    }
}
