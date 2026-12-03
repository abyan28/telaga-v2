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
 * Membaca berkas template impor murid yang sudah diisi (arsi 5 dan 6): hanya nilai sel, tanpa rumus. Berkas yang
 * bukan .xlsx (dinilai dari isinya), terlalu besar, rusak, bukan template, atau berisi lebih dari 500 baris ditolak
 * dengan BerkasImporTidakSah. Baris kosong dan baris contoh dilewati.
 */
class PembacaMurid
{
    public const MAKS_BARIS = 500;

    public const MAKS_BYTE = 5 * 1024 * 1024;

    /**
     * Membaca isi berkas di `$jalur`. Setiap baris berisi nomor barisnya di Excel dan nilai teks tiap kolom
     * (kuncinya dari KolomImporMurid). Sel kosong bernilai null. Tanggal Excel diubah menjadi Y-m-d.
     *
     * @return list<array{nomor: int, nilai: array<string, string|null>}>
     *
     * @throws BerkasImporTidakSah
     */
    public function baca(string $jalur): array
    {
        $this->periksaBerkas($jalur);

        $lembar = null;
        $ada = false;

        try {
            $pembaca = IOFactory::createReader('Xlsx');
            $ada = in_array(TemplateMurid::LEMBAR_DATA, $pembaca->listWorksheetNames($jalur), true);

            if ($ada) {
                $pembaca->setLoadSheetsOnly(TemplateMurid::LEMBAR_DATA);
                $lembar = $pembaca->load($jalur)->getSheetByName(TemplateMurid::LEMBAR_DATA);
            }
        } catch (Throwable) {
            throw new BerkasImporTidakSah('Berkas tidak dapat dibaca. Pastikan berkas adalah template impor murid berformat .xlsx dan tidak rusak.');
        }

        if (! $ada || $lembar === null) {
            throw new BerkasImporTidakSah('Lembar "'.TemplateMurid::LEMBAR_DATA.'" tidak ditemukan. Gunakan template yang diunduh dari halaman ini.');
        }

        $peta = $this->petaKolom($lembar);
        $baris = [];
        $tertinggi = $lembar->getHighestDataRow();

        for ($nomor = 2; $nomor <= $tertinggi; $nomor++) {
            $nilai = [];

            foreach ($peta as $indeks => $kunci) {
                $nilai[$kunci] = $this->bacaSel($lembar, $indeks, $nomor);
            }

            if (count(array_filter($nilai, fn ($isi) => $isi !== null)) === 0 || ($nilai['nama_lengkap'] ?? null) === TemplateMurid::NAMA_CONTOH) {
                continue;
            }

            $baris[] = ['nomor' => $nomor, 'nilai' => $nilai];

            if (count($baris) > self::MAKS_BARIS) {
                throw new BerkasImporTidakSah('Berkas berisi lebih dari '.self::MAKS_BARIS.' baris data. Bagi menjadi beberapa berkas.');
            }
        }

        if ($baris === []) {
            throw new BerkasImporTidakSah('Berkas tidak berisi baris data. Isi data murid mulai baris 2.');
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

        if (filesize($jalur) > self::MAKS_BYTE) {
            throw new BerkasImporTidakSah('Berkas lebih dari 5 MB.');
        }

        $awal = (string) file_get_contents($jalur, false, null, 0, 4);

        if ($awal !== "PK\x03\x04") {
            throw new BerkasImporTidakSah('Berkas harus berformat .xlsx (Excel). CSV atau berkas lain tidak diterima.');
        }
    }

    /**
     * Memetakan nomor kolom di berkas ke kunci kolom, dari judul di baris 1. Judul yang tidak dikenal diabaikan.
     * Kolom Nama Lengkap dan Jenis Kelamin harus ada.
     *
     * @return array<int, string>
     *
     * @throws BerkasImporTidakSah
     */
    private function petaKolom(Worksheet $lembar): array
    {
        $dikenal = [];

        foreach (KolomImporMurid::semua() as $kolom) {
            $dikenal[KolomImporMurid::normalkan($kolom['judul'])] = $kolom['kunci'];
        }

        $peta = [];
        $terakhir = Coordinate::columnIndexFromString($lembar->getHighestDataColumn(1));

        for ($indeks = 1; $indeks <= $terakhir; $indeks++) {
            $judul = KolomImporMurid::normalkan((string) $lembar->getCell([$indeks, 1])->getValue());

            if (isset($dikenal[$judul]) && ! in_array($dikenal[$judul], $peta, true)) {
                $peta[$indeks] = $dikenal[$judul];
            }
        }

        foreach (['nama_lengkap' => 'Nama Lengkap', 'jenis_kelamin' => 'Jenis Kelamin', KolomImporMurid::KELAS => 'Kelas'] as $kunci => $judul) {
            if (! in_array($kunci, $peta, true)) {
                throw new BerkasImporTidakSah("Kolom \"{$judul}\" tidak ditemukan di baris 1. Gunakan template yang diunduh dari halaman ini.");
            }
        }

        return $peta;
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
