<?php

namespace App\Support\Ekspor;

use App\Enums\Sistem\StatusKepegawaian;
use App\Models\Sistem\Pegawai;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Buku Excel papan data sekolah (alur 4, spec 5.6), dua lembar yang sama dengan banner sekolah: tabel pendidik dan tenaga
 * kependidikan dari data pegawai, dan rekap murid per tahun ajaran. Setiap lembar diawali kepala (yayasan, akta
 * notaris, nama RA, NSM, NPSN dari pengaturan), judul tabel, dan waktu unduh.
 */
class BukuPapanData
{
    public const LEMBAR_PENDIDIK = 'Pendidik dan Tendik';

    public const LEMBAR_REKAP = 'Rekap Murid';

    /** Isi kolom yang belum diisi di data pegawai. */
    private const KOSONG = '-';

    /**
     * Judul kolom tabel pendidik dan tenaga kependidikan.
     *
     * @return list<string>
     */
    public static function judulPendidik(): array
    {
        return ['No', 'Nama', 'L/P', 'Tempat dan Tanggal Lahir', 'Jabatan', 'Pendidikan Terakhir', 'Status', 'Mulai Mengajar', 'Keterangan'];
    }

    /**
     * Judul kolom tabel rekap murid, satu baris menurut urutan kolom.
     *
     * @return list<string>
     */
    public static function judulRekap(): array
    {
        return ['Tahun Ajaran', 'Kelompok A (L)', 'Kelompok A (P)', 'Kelompok B (L)', 'Kelompok B (P)', 'Jumlah (L)', 'Jumlah (P)', 'Rombel A', 'Rombel B', 'Keterangan (Jumlah Anak)'];
    }

    /**
     * Menyusun buku.
     *
     * @param  Collection<int, Pegawai>  $pegawai  pegawai beserta akunnya
     * @param  list<array{tahun: string, a_l: int, a_p: int, b_l: int, b_p: int, jumlah_l: int, jumlah_p: int, rombel_a: int, rombel_b: int, anak: int}>  $rekap
     * @param  list<string>  $kepala  baris keterangan di atas setiap lembar
     */
    public function susun(Collection $pegawai, array $rekap, array $kepala, CarbonInterface $waktu): Spreadsheet
    {
        $buku = PengikatNilaiAman::bukuBaru();
        $buku->getProperties()->setTitle('Papan Data Sekolah')->setCreator('TELAGA');
        $pendidik = $buku->getActiveSheet();
        $pendidik->setTitle(self::LEMBAR_PENDIDIK);
        $murid = $buku->createSheet();
        $murid->setTitle(self::LEMBAR_REKAP);

        $baris = LembarExcel::kepala($pendidik, [...$kepala, '', 'Data Pendidik dan Tenaga Kependidikan', 'Diunduh '.$waktu->format('d/m/Y H:i')]);
        $isi = $pegawai->values()->map(fn (Pegawai $orang, int $i): array => $this->barisPendidik($orang, $i + 1))->all();
        LembarExcel::tabel($pendidik, $baris + 1, self::judulPendidik(), $isi);

        $baris = LembarExcel::kepala($murid, [...$kepala, '', 'Rekapitulasi Murid per Tahun Ajaran', 'Diunduh '.$waktu->format('d/m/Y H:i')]);
        $isi = array_map(fn (array $r): array => array_values($r), $rekap);
        LembarExcel::tabel($murid, $baris + 1, self::judulRekap(), $isi);

        $buku->setActiveSheetIndex(0);

        return $buku;
    }

    /**
     * Satu baris pendidik atau tenaga kependidikan. Isian yang kosong ditulis "-".
     *
     * @return list<mixed>
     */
    public function barisPendidik(Pegawai $pegawai, int $nomor): array
    {
        $lahir = collect([$pegawai->tempat_lahir, $pegawai->tanggal_lahir?->format('d/m/Y')])->filter()->implode(', ');
        $pendidikan = collect([$pegawai->pendidikan_terakhir?->label(), $pegawai->jurusan])->filter()->implode(' ');
        $status = $pegawai->status_kepegawaian;

        return [
            $nomor,
            $pegawai->namaDenganGelar(),
            self::atauKosong($pegawai->jenis_kelamin?->value),
            self::atauKosong($lahir),
            self::atauKosong($pegawai->jabatan),
            self::atauKosong($pendidikan),
            $status === null ? self::KOSONG : ($status === StatusKepegawaian::Lainnya ? $status->label() : strtoupper($status->value)),
            self::atauKosong($pegawai->mulai_mengajar),
            $pegawai->sertifikasi_pendidik === true ? 'Bersertifikat pendidik' : self::KOSONG,
        ];
    }

    /**
     * Nilai apa adanya, atau "-" jika kosong.
     */
    private static function atauKosong(mixed $nilai): mixed
    {
        return $nilai === null || $nilai === '' ? self::KOSONG : $nilai;
    }
}
