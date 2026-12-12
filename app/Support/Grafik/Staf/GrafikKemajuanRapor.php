<?php

namespace App\Support\Grafik\Staf;

use App\Actions\Rapor\BuatDrafRapor;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\Izin;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Grafik\Grafik;
use App\Support\Grafik\PanelGrafik;
use App\Support\Grafik\SaringanGrafik;
use App\Support\Grafik\SeriGrafik;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kemajuan rapor utama per kelas dalam satu semester: banyak murid menurut status rapor versi terbarunya. Muridnya
 * sama dengan yang dibuatkan draf (penempatan pada tanggal akhir hitung). Pemegang `rapor.lihat` melihat semua kelas,
 * selain itu hanya kelas yang sedang diampu.
 */
class GrafikKemajuanRapor implements PenyusunGrafik
{
    /**
     * Saringan semester, bawaannya semester yang sedang berjalan atau yang terakhir dimulai.
     */
    public function saringan(Akun $akun, array $diminta): array
    {
        $semester = Semester::query()->with('tahunAjaran')
            ->when(! $akun->punyaIzin(Izin::RaporLihat), fn (Builder $q) => $q->whereIn('tahun_ajaran_id', $this->kelas($akun)->pluck('tahun_ajaran_id')))
            ->orderByDesc('tanggal_mulai')->get();
        $berjalan = $semester->first(fn (Semester $s): bool => $s->tanggal_mulai->lte(today()))?->id;
        $semester = $semester->sortBy(fn (Semester $s): array => [
            $s->id !== $berjalan,
            $s->tahunAjaran->status !== StatusTahunAjaran::Aktif,
            -$s->tahunAjaran->tanggal_mulai->getTimestamp(),
            $s->tanggal_mulai->getTimestamp(),
        ]);

        return [SaringanGrafik::buat(
            'semester',
            'Semester',
            $semester->mapWithKeys(fn (Semester $s): array => [$s->id => $s->jenis->label().' '.$s->tahunAjaran->nama])->all(),
            $diminta,
            $berjalan,
        )];
    }

    /**
     * Batang bertumpuk satu per kelas.
     */
    public function susun(Akun $akun, array $nilai): array
    {
        $semester = Semester::query()->find((int) $nilai['semester']);
        $kelas = $semester === null ? [] : $this->kelas($akun)->where('tahun_ajaran_id', $semester->tahun_ajaran_id)->orderBy('nama')->get()->all();
        $nama = [];
        $jumlah = ['terbit' => [], 'diajukan' => [], 'dikerjakan' => [], 'belum' => []];

        foreach ($kelas as $satu) {
            $murid = BuatDrafRapor::muridKelas($satu, $semester);
            $status = Rapor::query()->jenis(JenisRapor::Utama)->versiTerbaru()->where('semester_id', $semester->id)
                ->whereIn('murid_id', $murid->modelKeys())->get(['status'])->countBy(fn (Rapor $r): string => $r->status->value);

            $nama[] = $satu->nama;
            $jumlah['terbit'][] = $status[StatusRapor::Terbit->value] ?? 0;
            $jumlah['diajukan'][] = $status[StatusRapor::Diajukan->value] ?? 0;
            $jumlah['dikerjakan'][] = ($status[StatusRapor::Draf->value] ?? 0) + ($status[StatusRapor::Dikembalikan->value] ?? 0);
            $jumlah['belum'][] = $murid->count() - (int) $status->sum();
        }

        return [new PanelGrafik(new Grafik(
            Grafik::BATANG_DATAR,
            array_sum(array_map(array_sum(...), $jumlah)) === 0 ? [] : $nama,
            [
                new SeriGrafik('Terbit', $jumlah['terbit']),
                new SeriGrafik('Diajukan', $jumlah['diajukan'], 3),
                new SeriGrafik('Draf atau dikembalikan', $jumlah['dikerjakan'], 2),
                new SeriGrafik('Belum dibuat', $jumlah['belum'], 'netral'),
            ],
            susun: true,
            pesanKosong: 'Belum ada murid yang dapat dibuatkan rapor pada semester ini.',
        ), keterangan: 'Jumlah murid menurut status rapornya. Rapor hafalan tidak dihitung.')];
    }

    /**
     * Kelas yang boleh dilihat akun.
     *
     * @return Builder<Kelas>
     */
    private function kelas(Akun $akun): Builder
    {
        return $akun->punyaIzin(Izin::RaporLihat) ? Kelas::query() : Kelas::query()->diampuOleh($akun);
    }
}
