<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Membuat berkas Word `.docx` kecil untuk tes surat (Task 14.31): isi paragraf bebas, kepala halaman, makro, dan zip
 * yang membengkak.
 */
trait BerkasWordUji
{
    /**
     * Isi `.docx` dengan satu paragraf per teks. Teks yang memuat `|` dipecah menjadi beberapa run, meniru Word yang
     * memecah penanda saat diketik.
     *
     * @param  list<string>  $paragraf
     * @param  array<string, string>  $tambahan  entri zip lain, nama => isi
     */
    protected function docx(array $paragraf, ?string $kepala = null, array $tambahan = [], string $jenisUtama = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml'): string
    {
        $run = fn (string $teks): string => implode('', array_map(
            fn (string $bagian): string => '<w:r><w:t xml:space="preserve">'.htmlspecialchars($bagian, ENT_XML1).'</w:t></w:r>',
            explode('|', $teks),
        ));
        $badan = implode('', array_map(fn (string $teks): string => '<w:p>'.$run($teks).'</w:p>', $paragraf));
        $ns = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office"';

        $entri = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/word/document.xml" ContentType="'.$jenisUtama.'"/>'
                .($kepala === null ? '' : '<Override PartName="/word/header1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml"/>')
                .'</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>',
            'word/_rels/document.xml.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .($kepala === null ? '' : '<Relationship Id="rId9" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/header" Target="header1.xml"/>')
                .'</Relationships>',
            'word/settings.xml' => '<?xml version="1.0" encoding="UTF-8"?><w:settings '.$ns.'/>',
            'word/document.xml' => '<?xml version="1.0" encoding="UTF-8"?><w:document '.$ns.'><w:body>'.$badan
                .($kepala === null ? '' : '<w:sectPr><w:headerReference w:type="default" r:id="rId9"/></w:sectPr>')
                .'</w:body></w:document>',
        ];
        if ($kepala !== null) {
            $entri['word/header1.xml'] = '<?xml version="1.0" encoding="UTF-8"?><w:hdr '.$ns.'><w:p>'.$run($kepala).'</w:p></w:hdr>';
        }

        return $this->zip($tambahan + $entri);
    }

    /**
     * Zip dari daftar entri.
     *
     * @param  array<string, string>  $entri
     */
    protected function zip(array $entri): string
    {
        $lokasi = (string) tempnam(sys_get_temp_dir(), 'uji');
        $zip = new ZipArchive;
        $zip->open($lokasi, ZipArchive::OVERWRITE);
        foreach ($entri as $nama => $isi) {
            $zip->addFromString($nama, $isi);
        }
        $zip->close();
        $isi = (string) file_get_contents($lokasi);
        @unlink($lokasi);

        return $isi;
    }

    /**
     * Unggahan Word dari isi berkas.
     */
    protected function unggahWord(string $isi, string $nama = 'surat.docx'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, $isi);
    }

    /**
     * Teks `word/document.xml` dari isi `.docx`, tanpa tag, untuk diperiksa.
     */
    protected function teksWord(string $isi): string
    {
        return strip_tags(str_replace(['<w:br/>', '</w:p>'], ["\n", "\n"], $this->bagianWord($isi, 'word/document.xml')));
    }

    /**
     * Satu entri zip dari isi `.docx`.
     */
    protected function bagianWord(string $isi, string $nama): string
    {
        $lokasi = (string) tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($lokasi, $isi);
        $zip = new ZipArchive;
        $zip->open($lokasi);
        $bagian = (string) $zip->getFromName($nama);
        $zip->close();
        @unlink($lokasi);

        return $bagian;
    }

    /**
     * Isi berkas Word yang tersimpan di disk privat.
     */
    protected function wordTersimpan(?string $lokasi): string
    {
        $this->assertNotNull($lokasi);
        Storage::disk('local')->assertExists((string) $lokasi);

        return (string) Storage::disk('local')->get((string) $lokasi);
    }
}
