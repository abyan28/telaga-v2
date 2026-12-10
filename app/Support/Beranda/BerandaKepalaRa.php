<?php

namespace App\Support\Beranda;

use App\Enums\Absensi\StatusAbsensiPegawai;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Absensi\KehadiranPegawai;
use App\Filament\Pages\Keuangan\RekapTunggakan as HalamanTunggakan;
use App\Filament\Pages\Rapor\PersetujuanRapor;
use App\Filament\Pages\Rapor\PersetujuanRaporHafalan;
use App\Filament\Resources\Absensi\PengajuanKetidakhadiran\PengajuanKetidakhadiranResource;
use App\Filament\Resources\Keuangan\KeringananMurid\KeringananMuridResource;
use App\Models\Keuangan\KeringananMurid;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Absensi\KalenderSekolah;
use App\Support\Absensi\RekapPegawai;
use App\Support\Keuangan\RekapTunggakan;
use App\Support\Rupiah;

/**
 * Beranda Kepala RA (ui 7): rapor yang menunggu persetujuan, pengajuan ketidakhadiran pegawai yang menunggu, keringanan
 * yang menunggu persetujuan, kehadiran pegawai hari ini, dan total tunggakan.
 */
class BerandaKepalaRa implements PenyediaBeranda
{
    public function __construct(private RekapPegawai $rekap, private KalenderSekolah $kalender) {}

    /**
     * Beranda ini untuk peran Kepala RA.
     */
    public function peran(): PeranBawaan
    {
        return PeranBawaan::KepalaRa;
    }

    /**
     * Butir untuk Kepala RA. Butir yang halaman tujuannya tidak boleh dibuka akun disembunyikan.
     */
    public function bagian(Akun $akun): ?BagianBeranda
    {
        $butir = array_values(array_filter([
            PersetujuanRapor::canAccess() ? $this->raporMenunggu('Rapor menunggu persetujuan', PersetujuanRapor::class) : null,
            PersetujuanRaporHafalan::canAccess() ? $this->raporMenunggu('Rapor hafalan menunggu persetujuan', PersetujuanRaporHafalan::class) : null,
            $akun->can('absensi_pegawai.proses_pengajuan') ? $this->pengajuanMenunggu() : null,
            $akun->can('keringanan.setujui') ? $this->keringananMenunggu() : null,
            KehadiranPegawai::canAccess() ? $this->kehadiranHariIni() : null,
            HalamanTunggakan::canAccess() ? $this->totalTunggakan() : null,
        ]));

        return $butir === [] ? null : new BagianBeranda('Kepala RA', $butir);
    }

    /**
     * Rapor satu jenis yang berstatus Diajukan. Halaman persetujuan menyaring per semester, jadi tautannya membawa
     * semester rapor yang paling lama menunggu.
     *
     * @param  class-string<PersetujuanRapor>  $halaman
     */
    private function raporMenunggu(string $label, string $halaman): ButirBeranda
    {
        $menunggu = Rapor::query()->jenis($halaman::jenis())->versiTerbaru()->where('rapor.status', StatusRapor::Diajukan);
        $jumlah = (clone $menunggu)->count();
        $terlama = (clone $menunggu)->orderBy('diajukan_pada')->orderBy('id')->first();

        return new ButirBeranda(
            $label,
            $jumlah,
            $halaman::getUrl($terlama === null ? [] : ['semester' => $terlama->semester_id]),
            $jumlah === 0 ? 'Tidak ada rapor yang menunggu.' : 'Rapor yang sudah diajukan guru dan belum diperiksa.',
        );
    }

    /**
     * Pengajuan ketidakhadiran pegawai yang belum diproses.
     */
    private function pengajuanMenunggu(): ButirBeranda
    {
        return new ButirBeranda(
            'Pengajuan ketidakhadiran pegawai menunggu',
            PengajuanKetidakhadiranResource::getEloquentQuery()->menunggu()->count(),
            PengajuanKetidakhadiranResource::getUrl(parameters: ['tab' => 'menunggu']),
            'Pengajuan pegawai yang belum diterima atau ditolak.',
        );
    }

    /**
     * Keringanan per murid dan pencabutannya yang menunggu persetujuan (spec 11.14).
     */
    private function keringananMenunggu(): ButirBeranda
    {
        return new ButirBeranda(
            'Keringanan menunggu persetujuan',
            KeringananMurid::query()->menungguKeputusan()->count(),
            KeringananMuridResource::getUrl(parameters: ['tab' => 'menunggu']),
            'Pengajuan keringanan atau pencabutannya dari Bendahara dan Operator.',
        );
    }

    /**
     * Jumlah pegawai yang sudah absen masuk hari ini, beserta yang tidak hadir dengan keterangan dan yang belum absen.
     */
    private function kehadiranHariIni(): ButirBeranda
    {
        $label = 'Pegawai hadir hari ini';

        if (! $this->kalender->hariKerja(today())) {
            return new ButirBeranda($label, null, KehadiranPegawai::getUrl(), 'Hari ini bukan hari kerja.');
        }

        $catatan = $this->rekap->catatan(today(), today());
        $jumlah = [];

        foreach ($this->rekap->pegawai(today(), today())->get() as $pegawai) {
            $milik = $catatan->get($pegawai->id)?->get(today()->toDateString());

            // Akun nonaktif tanpa catatan tidak lagi diharapkan absen.
            if ($milik === null && $pegawai->status === Akun::STATUS_NONAKTIF) {
                continue;
            }

            $status = RekapPegawai::status($milik, today())->value;
            $jumlah[$status] = ($jumlah[$status] ?? 0) + 1;
        }

        return new ButirBeranda(
            $label,
            $jumlah[StatusAbsensiPegawai::Hadir->value] ?? 0,
            KehadiranPegawai::getUrl(),
            sprintf(
                'Dari %d pegawai: %d tidak hadir dengan keterangan, %d belum absen.',
                array_sum($jumlah),
                $jumlah[StatusAbsensiPegawai::TidakHadir->value] ?? 0,
                $jumlah[StatusAbsensiPegawai::BelumAbsen->value] ?? 0,
            ),
        );
    }

    /**
     * Total sisa tagihan yang sudah lewat jatuh tempo, sama dengan halaman Rekap Tunggakan.
     */
    private function totalTunggakan(): ButirBeranda
    {
        $ringkasan = (new RekapTunggakan)->ringkasan();

        return new ButirBeranda(
            'Total tunggakan',
            url: HalamanTunggakan::getUrl(),
            keterangan: $ringkasan['total'] === 0 ? 'Tidak ada tagihan yang lewat jatuh tempo.' : "{$ringkasan['tagihan']} tagihan dari {$ringkasan['anak']} anak sudah lewat jatuh tempo.",
            nilai: Rupiah::format($ringkasan['total']),
        );
    }
}
