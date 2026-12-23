<?php

namespace App\Support\Surat;

use App\Enums\Surat\SumberDataSurat;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

/**
 * Contoh template Word untuk satu sumber data (alur 11): surat keterangan sederhana yang memuat semua penanda yang boleh
 * dipakai, agar Admin atau Operator tinggal mengubah kalimat dan tata letaknya di Word.
 */
class ContohTemplateSurat
{
    /**
     * Isi berkas `.docx` contoh.
     */
    public function buat(SumberDataSurat $sumber): string
    {
        $word = new PhpWord;
        $word->setDefaultFontName('Times New Roman');
        $word->setDefaultFontSize(12);
        $halaman = $word->addSection(['marginTop' => 1134, 'marginBottom' => 1134, 'marginLeft' => 1418, 'marginRight' => 1134]);
        $tengah = ['alignment' => Jc::CENTER, 'spaceAfter' => 0];
        $rapat = ['spaceAfter' => 0];

        $halaman->addText('${nama_sekolah}', ['bold' => true, 'size' => 14], $tengah);
        $halaman->addText('${alamat_sekolah}', ['size' => 10], $tengah);
        $halaman->addText('', [], $rapat);
        $halaman->addText($this->judul($sumber), ['bold' => true, 'underline' => 'single'], $tengah);
        $halaman->addText('Nomor: ${nomor}', [], $tengah);
        $halaman->addText('');
        $halaman->addText('Yang bertanda tangan di bawah ini:', [], $rapat);
        $this->tabel($halaman, ['Nama' => '${nama_penanda}', 'NUPTK' => '${nuptk_penanda}', 'Jabatan' => '${jabatan_penanda}']);
        $halaman->addText('');

        if ($sumber === SumberDataSurat::Tanpa) {
            $halaman->addText('Sehubungan dengan kegiatan tahun ajaran ${tahun_ajaran}, tulis isi surat di sini.');
        } else {
            $halaman->addText('menerangkan bahwa:', [], $rapat);
            $this->tabel($halaman, array_combine(
                array_map(fn (string $label): string => ucfirst($label), array_values($sumber === SumberDataSurat::Murid ? PenandaSurat::MURID : PenandaSurat::PEGAWAI)),
                array_map(fn (string $kunci): string => '${'.$kunci.'}', array_keys($sumber === SumberDataSurat::Murid ? PenandaSurat::MURID : PenandaSurat::PEGAWAI)),
            ));
            $halaman->addText('');
            $halaman->addText($sumber === SumberDataSurat::Murid
                ? 'adalah benar murid ${nama_sekolah} pada tahun ajaran ${tahun_ajaran}.'
                : 'adalah benar pegawai ${nama_sekolah} pada tahun ajaran ${tahun_ajaran}.');
        }
        $halaman->addText('Demikian surat ini dibuat agar dapat dipergunakan sebagaimana mestinya.');
        $halaman->addText('');

        $kanan = ['indentation' => ['left' => 5103], 'spaceAfter' => 0];
        $halaman->addText('${kota}, ${tanggal}', [], $kanan);
        $halaman->addText('${jabatan_penanda}', [], $kanan);
        $halaman->addText('${ttd}', [], $kanan);
        $halaman->addText('${nama_penanda}', ['bold' => true], $kanan);

        $sementara = (string) tempnam(sys_get_temp_dir(), 'contoh');
        try {
            IOFactory::createWriter($word, 'Word2007')->save($sementara);

            return (string) file_get_contents($sementara);
        } finally {
            @unlink($sementara);
        }
    }

    /**
     * Judul surat contoh.
     */
    private function judul(SumberDataSurat $sumber): string
    {
        return match ($sumber) {
            SumberDataSurat::Murid => 'SURAT KETERANGAN AKTIF',
            SumberDataSurat::Pegawai => 'SURAT KETERANGAN',
            SumberDataSurat::Tanpa => 'SURAT PEMBERITAHUAN',
        };
    }

    /**
     * Tabel tanpa garis dua kolom: label dan penanda, dengan titik dua sejajar.
     *
     * @param  array<string, string>  $baris
     */
    private function tabel(Section $halaman, array $baris): void
    {
        $tabel = $halaman->addTable(['borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 0]);
        foreach ($baris as $label => $penanda) {
            $tabel->addRow();
            $tabel->addCell(2800)->addText($label, [], ['spaceAfter' => 0]);
            $tabel->addCell(300)->addText(':', [], ['spaceAfter' => 0]);
            $tabel->addCell(5900)->addText($penanda, [], ['spaceAfter' => 0]);
        }
    }
}
