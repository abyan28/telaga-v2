<?php

namespace Tests\Support;

use App\Support\Impor\KolomImporMurid;
use App\Support\Impor\TemplateMurid;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Pembantu tes impor murid: menulis berkas .xlsx berformat template dari baris yang dituliskan per kunci kolom.
 */
trait BerkasImporUji
{
    /**
     * Baris murid yang sah untuk kelas A1. `$ubah` menimpa sebagian isian (kunci dari KolomImporMurid).
     *
     * @param  array<string, string>  $ubah
     * @return array<string, string>
     */
    protected function barisImpor(array $ubah = []): array
    {
        return array_merge(['nama_lengkap' => 'Aisyah Putri', 'jenis_kelamin' => 'Perempuan', 'kelas' => 'A1'], $ubah);
    }

    /**
     * Menulis berkas impor ke jalur sementara dan mengembalikan jalurnya. Baris yang nilainya null dilewati
     * (menjadi baris kosong). `$lembar` dan `$tanpaKolom` mengubah bentuk berkas untuk menguji berkas yang tidak sah.
     *
     * @param  list<array<string, string>|null>  $baris
     * @param  list<string>  $tanpaKolom  kunci kolom yang tidak ditulis judulnya
     */
    protected function tulisBerkasImpor(array $baris, string $lembar = TemplateMurid::LEMBAR_DATA, array $tanpaKolom = []): string
    {
        $buku = new Spreadsheet;
        $sheet = $buku->getActiveSheet()->setTitle($lembar);
        $kolom = array_values(array_filter(KolomImporMurid::semua(), fn (array $satu): bool => ! in_array($satu['kunci'], $tanpaKolom, true)));

        foreach ($kolom as $i => $satu) {
            $sheet->setCellValue([$i + 1, 1], $satu['judul']);
        }

        foreach ($baris as $nomor => $isi) {
            if ($isi === null) {
                continue;
            }

            foreach ($kolom as $i => $satu) {
                if (isset($isi[$satu['kunci']])) {
                    $sheet->setCellValueExplicit([$i + 1, $nomor + 2], $isi[$satu['kunci']], DataType::TYPE_STRING);
                }
            }
        }

        $jalur = tempnam(sys_get_temp_dir(), 'imporuji').'.xlsx';
        (new Xlsx($buku))->save($jalur);

        return $jalur;
    }
}
