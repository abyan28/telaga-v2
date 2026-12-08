<?php

namespace App\Support\Surat;

use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use Carbon\CarbonInterface;

/**
 * Nilai isian otomatis dari data yang tersimpan (alur 11). Kuncinya sama dengan IsianSurat.
 */
class DataIsianSurat
{
    public function __construct(private KopSurat $kop) {}

    /**
     * Isian yang diisikan saat Draf dibuat: identitas sekolah, tahun ajaran, dan data murid atau pegawai.
     *
     * @return array<string, string|null>
     */
    public function saatDraf(?Murid $murid, ?Akun $pegawai): array
    {
        $kop = $this->kop->data();

        return [
            'nama_sekolah' => $kop['sekolah'],
            'alamat_sekolah' => $kop['alamat'],
            'kota' => $kop['kota'],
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
     * Data satu pegawai dari akun dan profilnya.
     *
     * @return array<string, string|null>
     */
    private function pegawai(Akun $akun): array
    {
        $profil = $akun->profilPegawai;

        return [
            'nama_pegawai' => $akun->nama,
            'nip' => $profil?->nip,
            'jabatan' => $profil?->jabatan,
            'tempat_lahir_pegawai' => $profil?->tempat_lahir,
            'tanggal_lahir_pegawai' => self::tanggal($profil?->tanggal_lahir),
            'pendidikan' => $profil?->pendidikan_terakhir?->label(),
            'status_kepegawaian' => $profil?->status_kepegawaian?->label(),
            'mulai_mengajar' => self::tanggal($profil?->mulai_mengajar),
            'alamat_pegawai' => $profil?->alamat,
        ];
    }
}
