<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Sistem\Akun;
use App\Support\Ekspor\BukuDaftarGtk;
use App\Support\Ekspor\BukuPapanData;
use App\Support\Ekspor\LembarExcel;
use App\Support\Kesiswaan\RekapMuridPerTahun;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\Gate;

/**
 * Excel papan data sekolah (alur 4, spec 5.6): tabel pendidik dan tenaga kependidikan dari profil pegawai dan rekap murid
 * per tahun ajaran, dengan kepala dari pengaturan. Hanya pemegang `pegawai.kelola`. Setiap unduhan dicatat di log.
 */
class EksporPapanData
{
    /**
     * Membuat berkas. Mengembalikan nama berkas, isi .xlsx, jumlah pegawai, dan jumlah tahun ajaran yang direkap.
     *
     * @return array{berkas: string, isi: string, pegawai: int, tahun: int}
     */
    public function handle(Akun $pelaku): array
    {
        Gate::forUser($pelaku)->authorize('pegawai.kelola');

        $pegawai = BukuDaftarGtk::pegawai();
        $rekap = (new RekapMuridPerTahun)->handle();
        $isi = LembarExcel::isi((new BukuPapanData)->susun($pegawai, $rekap, $this->kepala(), now()));

        app(CatatLog::class)->handle(
            AksiLog::Ekspor,
            "mengunduh Excel papan data sekolah ({$pegawai->count()} pegawai, ".count($rekap).' tahun ajaran)',
            null,
            null,
            null,
            ['pegawai' => $pegawai->count(), 'tahun' => count($rekap)],
            $pelaku,
        );

        return ['berkas' => 'papan-data-sekolah-'.now()->format('Y-m-d').'.xlsx', 'isi' => $isi, 'pegawai' => $pegawai->count(), 'tahun' => count($rekap)];
    }

    /**
     * Baris kepala berkas: yayasan, akta notaris, nama RA, NSM, dan NPSN dari pengaturan ("-" jika belum diisi).
     *
     * @return list<string>
     */
    private function kepala(): array
    {
        $pengaturan = app(Pengaturan::class);
        $nilai = fn (KunciPengaturan $kunci): string => filled($pengaturan->ambil($kunci)) ? (string) $pengaturan->ambil($kunci) : '-';

        return [
            'Yayasan: '.$nilai(KunciPengaturan::NamaYayasan),
            'Akta Notaris: '.$nilai(KunciPengaturan::AktaNotaris),
            'Nama RA: '.$nilai(KunciPengaturan::NamaSekolah),
            'NSM: '.$nilai(KunciPengaturan::Nsm),
            'NPSN: '.$nilai(KunciPengaturan::Npsn),
        ];
    }
}
