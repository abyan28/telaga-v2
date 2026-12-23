<?php

namespace App\Support\Surat;

use App\Enums\Sistem\KunciPengaturan;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Pegawai;
use App\Support\Pengaturan;
use Carbon\CarbonInterface;

/**
 * Nilai penanda data dari data yang tersimpan (alur 11). Kuncinya sama dengan PenandaSurat.
 */
class DataIsianSurat
{
    public function __construct(private Pengaturan $pengaturan) {}

    /**
     * Penanda yang diisi saat Draf dibuat: identitas sekolah, tahun ajaran, dan data murid atau pegawai.
     *
     * @return array<string, string|null>
     */
    public function saatDraf(?Murid $murid, ?Pegawai $pegawai): array
    {
        $teks = fn (KunciPengaturan $kunci): string => trim((string) $this->pengaturan->ambil($kunci));

        return [
            'nama_sekolah' => $teks(KunciPengaturan::NamaSekolah),
            'alamat_sekolah' => $teks(KunciPengaturan::Alamat),
            'kota' => $teks(KunciPengaturan::Kota),
            'tahun_ajaran' => TahunAjaran::aktif()?->nama,
        ] + ($murid === null ? [] : $this->murid($murid)) + ($pegawai === null ? [] : $this->pegawai($pegawai));
    }

    /**
     * Tanggal surat ditulis lengkap, misalnya "8 Desember 2026".
     */
    public static function tanggal(?CarbonInterface $tanggal): ?string
    {
        return $tanggal?->copy()->locale('id')->translatedFormat('j F Y');
    }

    /**
     * Data satu murid.
     *
     * @return array<string, string|null>
     */
    private function murid(Murid $murid): array
    {
        return [
            'nama_murid' => $murid->nama_lengkap,
            'nis' => $murid->nis,
            'nisn' => $murid->nisn,
            'kelas' => $murid->kelasSaatIni()?->nama,
            'jenis_kelamin' => $murid->jenis_kelamin->label(),
            'tempat_lahir' => $murid->tempat_lahir,
            'tanggal_lahir' => self::tanggal($murid->tanggal_lahir),
            'nama_ayah' => $murid->ayah_nama,
            'nama_ibu' => $murid->ibu_nama,
            'alamat_murid' => $murid->alamatLengkap(),
        ];
    }

    /**
     * Data satu pegawai.
     *
     * @return array<string, string|null>
     */
    private function pegawai(Pegawai $pegawai): array
    {
        return [
            'nama_pegawai' => $pegawai->nama,
            'nuptk' => $pegawai->nuptk,
            'jabatan' => $pegawai->jabatan,
            'tempat_lahir_pegawai' => $pegawai->tempat_lahir,
            'tanggal_lahir_pegawai' => self::tanggal($pegawai->tanggal_lahir),
            'pendidikan' => $pegawai->pendidikan_terakhir?->label(),
            'status_kepegawaian' => $pegawai->status_kepegawaian?->label(),
            'mulai_mengajar' => self::tanggal($pegawai->mulai_mengajar),
            'alamat_pegawai' => $pegawai->alamat,
        ];
    }
}
