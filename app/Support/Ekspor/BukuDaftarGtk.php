<?php

namespace App\Support\Ekspor;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Models\Sistem\Peran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Buku Excel Daftar GTK dari data pegawai (alur 10, spec 5.6), dua lembar seperti `Daftar_GTK.xlsx` EMIS: Guru dan
 * Tenaga Kependidikan. Kolom EMIS yang disimpan TELAGA ditulis berurutan seperti EMIS, disusul kolom tambahan dari data pegawai
 * untuk membantu mengisi EMIS GTK. Password Awal tidak ada, dan kolom yang tidak disimpan TELAGA tidak dibuat kosong.
 */
class BukuDaftarGtk
{
    public const LEMBAR_GURU = 'Guru';

    public const LEMBAR_TENDIK = 'Tenaga Kependidikan';

    /** Kolom `Daftar_GTK` EMIS yang disimpan TELAGA, berurutan seperti di EMIS. */
    public const KOLOM_EMIS = ['Nama Lengkap', 'NIK', 'NUPTK', 'Status Kepegawaian', 'NIP', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Nomor Handphone', 'Email', 'Tugas'];

    /** Kolom tambahan dari data pegawai setelah kolom EMIS. */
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
     * Pegawai yang diekspor: yang tanpa akun, dan yang akunnya tidak Nonaktif, berurutan menurut nama.
     *
     * @return Collection<int, Pegawai>
     */
    public static function pegawai(): Collection
    {
        return Pegawai::query()
            ->where(fn (Builder $kueri) => $kueri
                ->whereNull('akun_id')
                ->orWhereHas('akun', fn (Builder $akun) => $akun->where('status', '!=', Akun::STATUS_NONAKTIF)))
            ->with('akun.peran')
            ->orderBy('nama')
            ->get();
    }

    /**
     * Apakah pegawai masuk lembar Guru: akunnya berperan Guru atau Kepala RA (di EMIS Kepala Madrasah juga terdaftar
     * sebagai guru). Pegawai tanpa akun masuk lembar Tenaga Kependidikan.
     */
    public static function termasukGuru(Pegawai $pegawai): bool
    {
        return $pegawai->akun?->peran->contains(fn (Peran $peran): bool => in_array($peran->kode, [PeranBawaan::Guru, PeranBawaan::KepalaRa], true)) ?? false;
    }

    /**
     * Menyusun buku dari pegawai yang sudah dimuat bersama akun dan perannya.
     *
     * @param  Collection<int, Pegawai>  $pegawai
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
                ->filter(fn (Pegawai $orang): bool => self::termasukGuru($orang) === $untukGuru)
                ->map(fn (Pegawai $orang): array => $this->baris($orang))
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
    public function baris(Pegawai $pegawai): array
    {
        return [
            $pegawai->namaDenganGelar(),
            $pegawai->nik,
            $pegawai->nuptk,
            $pegawai->status_kepegawaian?->label(),
            $pegawai->nip,
            $pegawai->jenis_kelamin?->label(),
            $pegawai->tempat_lahir,
            $pegawai->tanggal_lahir,
            $pegawai->nomorHp(),
            $pegawai->akun?->email,
            $pegawai->jabatan,
            $pegawai->pendidikan_terakhir?->label(),
            $pegawai->jurusan,
            $pegawai->mulai_mengajar,
            $pegawai->sertifikasi_pendidik === null ? null : ($pegawai->sertifikasi_pendidik ? 'Sudah' : 'Belum'),
            $pegawai->alamat,
        ];
    }
}
