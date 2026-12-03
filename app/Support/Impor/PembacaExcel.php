<?php

namespace App\Support\Impor;

use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

/**
 * Pembaca bersama berkas template impor Excel (arsi 5 dan 6): hanya nilai sel, tanpa rumus. Berkas yang bukan .xlsx
 * (dinilai dari isinya), terlalu besar, rusak, bukan template, atau berisi lebih dari 500 baris ditolak dengan
 * BerkasImporTidakSah. Baris kosong dan baris yang ditolak `$lewati` dilewati.
 */
abstract class PembacaExcel
{
    public const MAKS_BARIS = 500;

    public const MAKS_BYTE = 5 * 1024 * 1024;

    /**
     * Membaca lembar `$namaLembar`. Setiap baris berisi nomor barisnya di Excel dan nilai teks tiap kolom. Sel kosong
     * bernilai null. Tanggal Excel diubah menjadi Y-m-d.
     *
     * @param  array<string, string>  $kolom  judul kolom => kunci
     * @param  array<string, string>  $wajib  kunci => judul kolom yang harus ada di baris 1
     * @param  callable(array<string, string|null>): bool  $lewati  true untuk baris contoh yang dilewati
     * @return list<array{nomor: int, nilai: array<string, string|null>}>
     *
     * @throws BerkasImporTidakSah
     */
    protected function bacaLembar(string $jalur, string $namaLembar, array $kolom, array $wajib, callable $lewati, string $namaTemplate): array
    {
        $this->periksaBerkas($jalur);

        $lembar = null;
        $ada = false;

        try {
            $pembaca = IOFactory::createReader('Xlsx');
            $ada = in_array($namaLembar, $pembaca->listWorksheetNames($jalur), true);

            if ($ada) {
                $pembaca->setLoadSheetsOnly($namaLembar);
                $lembar = $pembaca->load($jalur)->getSheetByName($namaLembar);
            }
        } catch (Throwable) {
            throw new BerkasImporTidakSah("Berkas tidak dapat dibaca. Pastikan berkas adalah {$namaTemplate} berformat .xlsx dan tidak rusak.");
        }

        if (! $ada || $lembar === null) {
            throw new BerkasImporTidakSah("Lembar \"{$namaLembar}\" tidak ditemukan. Gunakan template yang diunduh dari halaman ini.");
        }

        $peta = $this->petaKolom($lembar, $kolom, $wajib);
        $baris = [];
        $tertinggi = $lembar->getHighestDataRow();

        for ($nomor = 2; $nomor <= $tertinggi; $nomor++) {
            $nilai = [];

            foreach ($peta as $indeks => $kunci) {
                $nilai[$kunci] = $this->bacaSel($lembar, $indeks, $nomor);
            }

            if (count(array_filter($nilai, fn ($isi) => $isi !== null)) === 0 || $lewati($nilai)) {
                continue;
            }

            $baris[] = ['nomor' => $nomor, 'nilai' => $nilai];

            if (count($baris) > static::MAKS_BARIS) {
                throw new BerkasImporTidakSah('Berkas berisi lebih dari '.static::MAKS_BARIS.' baris data. Bagi menjadi beberapa berkas.');
            }
        }

        if ($baris === []) {
            throw new BerkasImporTidakSah('Berkas tidak berisi baris data. Isi data mulai baris 2.');
        }

        return $baris;
    }

    /**
     * Memastikan berkas ada, tidak lebih dari 5 MB, dan isinya arsip zip (xlsx adalah zip), bukan sekadar namanya.
     *
     * @throws BerkasImporTidakSah
     */
    private function periksaBerkas(string $jalur): void
    {
        if (! is_file($jalur)) {
            throw new BerkasImporTidakSah('Berkas tidak ditemukan. Unggah ulang berkasnya.');
        }

        if (filesize($jalur) > static::MAKS_BYTE) {
            throw new BerkasImporTidakSah('Berkas lebih dari 5 MB.');
        }

        $awal = (string) file_get_contents($jalur, false, null, 0, 4);

        if ($awal !== "PK\x03\x04") {
            throw new BerkasImporTidakSah('Berkas harus berformat .xlsx (Excel). CSV atau berkas lain tidak diterima.');
        }
    }

    /**
     * Memetakan nomor kolom di berkas ke kunci kolom, dari judul di baris 1. Judul yang tidak dikenal diabaikan.
     *
     * @param  array<string, string>  $kolom
     * @param  array<string, string>  $wajib
     * @return array<int, string>
     *
     * @throws BerkasImporTidakSah
     */
    private function petaKolom(Worksheet $lembar, array $kolom, array $wajib): array
    {
        $dikenal = [];

        foreach ($kolom as $judul => $kunci) {
            $dikenal[self::normalkan($judul)] = $kunci;
        }

        $peta = [];
        $terakhir = Coordinate::columnIndexFromString($lembar->getHighestDataColumn(1));

        for ($indeks = 1; $indeks <= $terakhir; $indeks++) {
            $judul = self::normalkan((string) $lembar->getCell([$indeks, 1])->getValue());

            if (isset($dikenal[$judul]) && ! in_array($dikenal[$judul], $peta, true)) {
                $peta[$indeks] = $dikenal[$judul];
            }
        }

        foreach ($wajib as $kunci => $judul) {
            if (! in_array($kunci, $peta, true)) {
                throw new BerkasImporTidakSah("Kolom \"{$judul}\" tidak ditemukan di baris 1. Gunakan template yang diunduh dari halaman ini.");
            }
        }

        return $peta;
    }

    /**
     * Nominal rupiah dari isi sel: "160000", "160.000", atau "Rp160.000" menjadi 160000. Kosong jika bukan angka bulat.
     */
    public static function rupiah(?string $teks): ?int
    {
        $bersih = str_replace(['rp', ' ', '.', ','], '', mb_strtolower(trim((string) $teks)));

        return $bersih !== '' && ctype_digit($bersih) && strlen($bersih) <= 12 ? (int) $bersih : null;
    }

    /**
     * Judul kolom yang dibandingkan tanpa beda huruf besar, spasi ganda, dan tanda bintang.
     */
    public static function normalkan(string $judul): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/', ' ', str_replace('*', '', $judul))));
    }

    /**
     * Nilai satu sel sebagai teks yang sudah dipangkas, atau null jika kosong. Sel tanggal Excel menjadi Y-m-d,
     * dan angka bulat yang terbaca sebagai angka ditulis tanpa notasi ilmiah.
     */
    private function bacaSel(Worksheet $lembar, int $kolom, int $baris): ?string
    {
        $sel = $lembar->getCell([$kolom, $baris]);
        $nilai = $sel->getValue();

        if ($nilai instanceof RichText) {
            $nilai = $nilai->getPlainText();
        }

        if ($nilai === null || $nilai === '') {
            return null;
        }

        if (is_bool($nilai)) {
            return $nilai ? 'Ya' : 'Tidak';
        }

        if (is_numeric($nilai) && ! is_string($nilai) && Date::isDateTime($sel)) {
            return CarbonImmutable::instance(Date::excelToDateTimeObject((float) $nilai))->toDateString();
        }

        if (is_float($nilai) || is_int($nilai)) {
            $nilai = floor((float) $nilai) === (float) $nilai ? sprintf('%.0f', $nilai) : (string) $nilai;
        }

        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }
}
