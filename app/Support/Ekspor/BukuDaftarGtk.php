<?php

namespace App\Support\Ekspor;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Buku Excel Daftar GTK dari profil pegawai (alur 10, spec 5.6), dua lembar seperti `Daftar_GTK.xlsx` EMIS: Guru dan
 * Tenaga Kependidikan. Kolom EMIS yang disimpan TELAGA ditulis berurutan seperti EMIS, disusul kolom tambahan dari profil
 * untuk membantu mengisi EMIS GTK. Password Awal tidak ada, dan kolom yang tidak disimpan TELAGA tidak dibuat kosong.
 */
class BukuDaftarGtk
{
    public const LEMBAR_GURU = 'Guru';

    public const LEMBAR_TENDIK = 'Tenaga Kependidikan';

    /** Kolom `Daftar_GTK` EMIS yang disimpan TELAGA, berurutan seperti di EMIS. */
    public const KOLOM_EMIS = ['Nama Lengkap', 'NIK', 'NUPTK', 'Status Kepegawaian', 'NIP', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Nomor Handphone', 'Email', 'Tugas'];

    /** Kolom tambahan dari profil pegawai setelah kolom EMIS. */
    public const KOLOM_TAMBAHAN = ['Pendidikan Terakhir', 'Jurusan', 'Mulai Mengajar', 'Sertifikasi Pendidik', 'Alamat'];

    /**
     * Judul kolom setiap lembar berurutan.
     *
     * @return list<string>
     */
    public static function judul(): array
    {
        return [...self::KOLOM_EMIS, ...self::KOLOM_TAMBAHAN];
    }

    /**
     * Akun guru dan staf yang diekspor: sudah punya profil pegawai dan tidak Nonaktif, berurutan menurut nama.
     * Akun wali tidak pernah ikut.
     *
     * @return Collection<int, Akun>
     */
    public static function pegawai(): Collection
    {
        return Akun::query()
            ->staf()
            ->has('profilPegawai')
            ->where('status', '!=', Akun::STATUS_NONAKTIF)
            ->with(['profilPegawai', 'peran'])
            ->orderBy('nama')
            ->get();
    }

    /**
     * Apakah akun masuk lembar Guru: berperan Guru atau Kepala RA (di EMIS Kepala Madrasah juga terdaftar sebagai guru).
     */
    public static function termasukGuru(Akun $akun): bool
    {
        return $akun->peran->contains(fn (Peran $peran): bool => in_array($peran->kode, [PeranBawaan::Guru, PeranBawaan::KepalaRa], true));
    }

    /**
     * Menyusun buku dari akun guru dan staf yang sudah dimuat bersama profil dan perannya.
     *
     * @param  Collection<int, Akun>  $pegawai
     */
    public function susun(Collection $pegawai): Spreadsheet
    {
        $buku = PengikatNilaiAman::bukuBaru();
        $buku->getProperties()->setTitle('Daftar GTK')->setCreator('TELAGA');
        $guru = $buku->getActiveSheet();
        $guru->setTitle(self::LEMBAR_GURU);
        $tendik = $buku->createSheet();
        $tendik->setTitle(self::LEMBAR_TENDIK);

        foreach ([[$guru, true], [$tendik, false]] as [$lembar, $untukGuru]) {
            $baris = $pegawai
                ->filter(fn (Akun $akun): bool => self::termasukGuru($akun) === $untukGuru)
                ->map(fn (Akun $akun): array => $this->baris($akun))
                ->values()
                ->all();

            // Kolom teks: NIK, NUPTK, NIP, nomor handphone. Tanggal ditulis dari objek tanggal.
            LembarExcel::tabel($lembar, 1, self::judul(), $baris, [1, 2, 4, 8]);
        }

        $buku->setActiveSheetIndex(0);

        return $buku;
    }

    /**
     * Satu baris pegawai, berurutan seperti judul().
     *
     * @return list<mixed>
     */
    public function baris(Akun $akun): array
    {
        $profil = $akun->profilPegawai;

        return [
            $profil?->namaDenganGelar() ?? $akun->nama,
            $profil?->nik,
            $profil?->nuptk,
            $profil?->status_kepegawaian?->label(),
            $profil?->nip,
            $profil?->jenis_kelamin?->label(),
            $profil?->tempat_lahir,
            $profil?->tanggal_lahir,
            $akun->no_hp,
            $akun->email,
            $profil?->jabatan,
            $profil?->pendidikan_terakhir?->label(),
            $profil?->jurusan,
            $profil?->mulai_mengajar,
            $profil === null || $profil->sertifikasi_pendidik === null ? null : ($profil->sertifikasi_pendidik ? 'Sudah' : 'Belum'),
            $profil?->alamat,
        ];
    }
}
