<?php

namespace App\Support\Beranda;

use App\Enums\Keuangan\StatusSetoran;
use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Absensi\AbsenSaya;
use App\Filament\Pages\Absensi\AbsensiKelasHarian;
use App\Filament\Pages\Rapor\PengisianRapor;
use App\Filament\Resources\Absensi\PengajuanIzin\PengajuanIzinResource;
use App\Filament\Resources\Keuangan\SetoranTabungan\SetoranTabunganResource;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Kesiswaan\Kelas;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Absensi\KalenderSekolah;
use App\Support\Absensi\RekapAbsensi;

/**
 * Beranda Guru (ui 7): absensi kelas hari ini, pengajuan izin dari wali (wali kelas), dan setoran tabungan kelas yang
 * belum diposting (wali kelas). Draf rapor kelas yang diampu ikut tampil (Task 7.3), dan
 * absen pegawai hari ini (Task 8.1).
 */
class BerandaGuru implements PenyediaBeranda
{
    public function __construct(private RekapAbsensi $rekap, private KalenderSekolah $kalender) {}

    /**
     * Beranda ini untuk peran Guru.
     */
    public function peran(): PeranBawaan
    {
        return PeranBawaan::Guru;
    }

    /**
     * Butir untuk Guru. Butir yang halaman tujuannya tidak boleh dibuka akun disembunyikan.
     */
    public function bagian(Akun $akun): ?BagianBeranda
    {
        $butir = array_values(array_filter([
            AbsenSaya::canAccess() ? $this->absenHariIni($akun) : null,
            AbsensiKelasHarian::canAccess() ? $this->absensiHariIni($akun) : null,
            PengajuanIzinResource::canViewAny() ? $this->pengajuanMenunggu() : null,
            SetoranTabunganResource::canViewAny() ? $this->setoranBelumDiposting() : null,
            PengisianRapor::canAccess() ? $this->drafRapor($akun) : null,
        ]));

        return $butir === [] ? null : new BagianBeranda('Guru', $butir);
    }

    /**
     * Absen pegawai hari ini: 1 jika masih ada tombol yang perlu ditekan, 0 jika sudah lengkap atau bukan hari kerja.
     */
    private function absenHariIni(Akun $akun): ButirBeranda
    {
        $catatan = AbsensiPegawai::query()->where('akun_id', $akun->id)->whereDate('tanggal', today())->first();
        $hariKerja = $this->kalender->hariKerja(today());

        [$jumlah, $keterangan] = match (true) {
            ! $hariKerja => [0, 'Hari ini bukan hari kerja.'],
            $catatan === null => [1, 'Anda belum absen masuk.'],
            $catatan->jam_masuk === null => [0, 'Hari ini Anda tercatat tidak hadir dengan keterangan.'],
            $catatan->jam_pulang === null => [1, 'Masuk pukul '.AbsensiPegawai::jam($catatan->jam_masuk).'. Jangan lupa absen pulang.'],
            default => [0, 'Absen masuk dan pulang sudah tercatat.'],
        };

        return new ButirBeranda('Absen pegawai hari ini', $jumlah, AbsenSaya::getUrl(), $keterangan);
    }

    /**
     * Absensi hari ini untuk kelas yang sedang diampu akun: jumlah kelas yang belum diisi, dan tautan ke halaman absensi
     * (langsung ke kelas pertama yang belum diisi).
     */
    private function absensiHariIni(Akun $akun): ?ButirBeranda
    {
        $idKelas = Kelas::query()->diampuOleh($akun, today())->pluck('kelas.id')->all();

        if ($idKelas === []) {
            return null;
        }

        $belum = $this->rekap->kelasBelumDiisiPada(today(), $idKelas);
        $efektif = $this->rekap->hariEfektif(today(), today()) !== [];

        return new ButirBeranda(
            'Absensi kelas hari ini',
            count($belum),
            AbsensiKelasHarian::getUrl($belum === [] ? [] : ['kelas' => $belum[0]->id]),
            match (true) {
                ! $efektif => 'Hari ini bukan hari sekolah.',
                $belum === [] => 'Absensi semua kelas Anda sudah diisi.',
                default => 'Belum diisi: '.implode(', ', array_map(fn (Kelas $kelas): string => $kelas->nama, $belum)).'.',
            },
        );
    }

    /**
     * Pengajuan izin dari wali yang menunggu, hanya untuk kelas yang diwalikan akun.
     */
    private function pengajuanMenunggu(): ButirBeranda
    {
        return new ButirBeranda(
            'Pengajuan izin dari wali',
            PengajuanIzinResource::getEloquentQuery()->menunggu()->count(),
            PengajuanIzinResource::getUrl(parameters: ['tab' => 'menunggu']),
            'Pengajuan izin dan sakit murid kelas Anda yang belum diproses.',
        );
    }

    /**
     * Setoran tabungan kelas yang sudah dicatat dan menunggu Bendahara memposting.
     */
    private function setoranBelumDiposting(): ButirBeranda
    {
        return new ButirBeranda(
            'Setoran tabungan kelas belum diposting',
            SetoranTabunganResource::getEloquentQuery()->where('setoran_tabungan.status', StatusSetoran::Dicatat)->count(),
            SetoranTabunganResource::getUrl(parameters: ['tab' => StatusSetoran::Dicatat->value]),
            'Setoran kelas Anda yang menunggu diposting Bendahara.',
        );
    }

    /**
     * Draf rapor yang masih dikerjakan (Draf atau Dikembalikan) di kelas yang sedang diampu akun, dengan tautan ke
     * halaman Pengisian Rapor kelas pertama yang masih punya draf. Kosong jika akun tidak mengampu kelas.
     */
    private function drafRapor(Akun $akun): ?ButirBeranda
    {
        $idKelas = Kelas::query()->diampuOleh($akun, today())->pluck('kelas.id')->all();

        if ($idKelas === []) {
            return null;
        }

        $draf = Rapor::query()->jenis(JenisRapor::Utama)->whereIn('kelas_id', $idKelas)->whereIn('status', [StatusRapor::Draf, StatusRapor::Dikembalikan])->orderBy('kelas_id')->get();

        return new ButirBeranda(
            'Draf rapor',
            $draf->count(),
            PengisianRapor::getUrl($draf->isEmpty() ? ['kelas' => $idKelas[0]] : ['kelas' => $draf->first()->kelas_id, 'semester' => $draf->first()->semester_id]),
            $draf->isEmpty() ? 'Tidak ada rapor yang menunggu dikerjakan. Buka Pengisian Rapor untuk melihat statusnya.' : 'Rapor kelas Anda yang masih Draf atau Dikembalikan.',
        );
    }
}
