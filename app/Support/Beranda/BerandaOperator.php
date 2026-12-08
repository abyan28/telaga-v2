<?php

namespace App\Support\Beranda;

use App\Enums\Sistem\PeranBawaan;
use App\Enums\Surat\StatusSurat;
use App\Filament\Pages\Absensi\AbsensiBelumDiisi;
use App\Filament\Resources\Absensi\PengajuanIzin\PengajuanIzinResource;
use App\Filament\Resources\Ppdb\Pendaftaran\PendaftaranResource;
use App\Filament\Resources\Surat\Surat\SuratResource;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Models\Surat\Surat;
use App\Support\Absensi\RekapAbsensi;

/**
 * Beranda Operator (ui 7): pendaftaran PPDB yang menunggu pemeriksaan, kelas yang absensinya belum diisi hari ini,
 * pengajuan izin murid yang menunggu, dan surat Draf.
 */
class BerandaOperator implements PenyediaBeranda
{
    public function __construct(private RekapAbsensi $rekap) {}

    /**
     * Beranda ini untuk peran Operator.
     */
    public function peran(): PeranBawaan
    {
        return PeranBawaan::Operator;
    }

    /**
     * Butir untuk Operator. Butir yang halaman tujuannya tidak boleh dibuka akun disembunyikan.
     */
    public function bagian(Akun $akun): ?BagianBeranda
    {
        $butir = array_values(array_filter([
            PendaftaranResource::canViewAny() ? $this->pendaftaranMenunggu() : null,
            AbsensiBelumDiisi::canAccess() ? $this->kelasBelumDiisi($akun) : null,
            PengajuanIzinResource::canViewAny() ? $this->pengajuanMenunggu() : null,
            SuratResource::canViewAny() ? $this->suratDraf() : null,
        ]));

        return $butir === [] ? null : new BagianBeranda('Operator', $butir);
    }

    /**
     * Pendaftaran yang sudah dikirim, biayanya lunas, dan belum diperiksa (tab Perlu Diperiksa).
     */
    private function pendaftaranMenunggu(): ButirBeranda
    {
        $jumlah = (new Pendaftaran)->scopeBiayaPendaftaranLunas(PendaftaranResource::getEloquentQuery()->where('status', 'dikirim'))->count();

        return new ButirBeranda(
            'Pendaftaran PPDB menunggu pemeriksaan',
            $jumlah,
            PendaftaranResource::getUrl(parameters: ['tab' => 'perlu_diperiksa']),
            'Pendaftaran yang sudah dikirim dan biaya pendaftarannya lunas.',
        );
    }

    /**
     * Kelas yang absensinya hari ini belum disimpan. Pada hari yang bukan hari efektif, jumlahnya nol.
     */
    private function kelasBelumDiisi(Akun $akun): ButirBeranda
    {
        $belum = $this->rekap->kelasBelumDiisiPada(today());
        $efektif = $this->rekap->hariEfektif(today(), today()) !== [];

        return new ButirBeranda(
            'Kelas belum diisi absensinya hari ini',
            count($belum),
            AbsensiBelumDiisi::getUrl(),
            match (true) {
                ! $efektif => 'Hari ini bukan hari sekolah.',
                $belum === [] => 'Semua kelas sudah diisi absensinya.',
                default => implode(', ', array_map(fn ($kelas): string => $kelas->nama, array_slice($belum, 0, 5))).(count($belum) > 5 ? ', dan lainnya.' : '.'),
            },
        );
    }

    /**
     * Pengajuan izin atau sakit dari wali yang belum diproses.
     */
    private function pengajuanMenunggu(): ButirBeranda
    {
        return new ButirBeranda(
            'Pengajuan izin murid menunggu',
            PengajuanIzinResource::getEloquentQuery()->menunggu()->count(),
            PengajuanIzinResource::getUrl(parameters: ['tab' => 'menunggu']),
            'Pengajuan izin dan sakit dari wali yang belum diproses.',
        );
    }

    /**
     * Surat yang masih Draf (tab Draf di Surat Keluar).
     */
    private function suratDraf(): ButirBeranda
    {
        return new ButirBeranda(
            'Surat draf',
            Surat::query()->where('status', StatusSurat::Draf)->count(),
            SuratResource::getUrl(parameters: ['tab' => 'draf']),
            'Surat yang belum diterbitkan.',
        );
    }
}
