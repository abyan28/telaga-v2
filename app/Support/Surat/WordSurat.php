<?php

namespace App\Support\Surat;

use App\Enums\Surat\UkuranKertas;
use DOMDocument;
use DOMElement;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\Shared\Html;

/**
 * Berkas Word satu surat (arsi 6): format lebih sederhana daripada PDF, untuk diedit di luar sistem, tanpa gambar tanda
 * tangan dan stempel.
 *
 * @phpstan-import-type IsiPdf from PdfSurat
 */
class WordSurat
{
    /** Lebar kolom label dan kolom isian di tabel tanpa garis, dalam piksel (4,8 cm dan 12,2 cm). */
    private const LEBAR_LABEL = 181;

    private const LEBAR_ISIAN = 461;

    private const TENGAH = ['alignment' => 'center', 'spaceAfter' => 0];

    /**
     * Menulis berkas .docx sementara dan mengembalikan lokasinya. Pemanggil menghapusnya setelah dikirim.
     *
     * @param  IsiPdf  $surat
     */
    public function buat(array $surat, UkuranKertas $ukuran): string
    {
        // Tanpa ini, tanda & atau < di nama membuat berkas Word rusak.
        Settings::setOutputEscapingEnabled(true);

        $word = new PhpWord;
        $word->setDefaultFontName('Arial');
        $word->setDefaultFontSize(11);
        $word->setDefaultParagraphStyle(['spaceAfter' => 120]);

        foreach ([1 => 14, 2 => 13, 3 => 12] as $tingkat => $besar) {
            $word->addTitleStyle($tingkat, ['bold' => true, 'size' => $besar]);
        }

        [$lebar, $tinggi] = $ukuran->milimeter();
        $bagian = $word->addSection([
            'pageSizeW' => (int) Converter::cmToTwip($lebar / 10),
            'pageSizeH' => (int) Converter::cmToTwip($tinggi / 10),
            'marginLeft' => (int) Converter::cmToTwip(2),
            'marginRight' => (int) Converter::cmToTwip(2),
            'marginTop' => (int) Converter::cmToTwip(1.5),
            'marginBottom' => (int) Converter::cmToTwip(2),
        ]);

        $this->kop($bagian, $surat['kop']);
        Html::addHtml($bagian, $this->html($surat['isi']), false, false);
        $this->tandaTangan($bagian, $surat);
        $this->bolehMembungkus($bagian);

        $lokasi = (string) tempnam(sys_get_temp_dir(), 'surat');
        IOFactory::createWriter($word, 'Word2007')->save($lokasi);

        return $lokasi;
    }

    /**
     * Kop: logo di kiri, identitas di tengah, lalu garis bawah.
     *
     * @param  array{logo: string|null, yayasan: string, sekolah: string, identitas: string, alamat: string, kontak: string, kota: string}  $kop
     */
    private function kop(Section $bagian, array $kop): void
    {
        $tabel = $bagian->addTable(['borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $tabel->addRow();
        $kiri = $tabel->addCell((int) Converter::cmToTwip(2.8));

        if ($kop['logo'] !== null) {
            $gambar = base64_decode((string) preg_replace('/^data:[^,]+,/', '', $kop['logo']), true);

            if ($gambar !== false) {
                $kiri->addImage($gambar, ['width' => 64]);
            }
        }

        $tengah = $tabel->addCell((int) Converter::cmToTwip(13.4), ['valign' => 'center']);

        foreach ([['yayasan', ['bold' => true, 'size' => 12]], ['sekolah', ['bold' => true, 'size' => 17]], ['identitas', ['size' => 9]], ['alamat', ['size' => 9]], ['kontak', ['size' => 9]]] as [$kunci, $huruf]) {
            if ($kop[$kunci] !== '') {
                $tengah->addText(in_array($kunci, ['yayasan', 'sekolah'], true) ? mb_strtoupper($kop[$kunci]) : $kop[$kunci], $huruf, self::TENGAH);
            }
        }

        $tabel->addCell((int) Converter::cmToTwip(0.8));
        $bagian->addText('', [], ['borderBottomSize' => 18, 'borderBottomColor' => '000000', 'spaceAfter' => 240]);
    }

    /**
     * Blok tanda tangan di kanan dengan ruang untuk tanda tangan basah.
     *
     * @param  IsiPdf  $surat
     */
    private function tandaTangan(Section $bagian, array $surat): void
    {
        $geser = ['indentation' => ['left' => (int) Converter::cmToTwip(9.5)], 'spaceAfter' => 0, 'keepNext' => true, 'keepLines' => true];
        $kota = $surat['kop']['kota'];

        $bagian->addText('', [], $geser);
        $bagian->addText(($kota !== '' ? $kota.', ' : '').$surat['tanggal'], [], $geser);
        $bagian->addText(($surat['penanda']['jabatan'] ?? PenandaTangan::JABATAN_BAWAAN).',', [], $geser);

        foreach (range(1, 4) as $baris) {
            $bagian->addText('', [], $geser);
        }

        $bagian->addText($surat['penanda']['nama'] ?? '', [], $geser);
    }

    /**
     * PhpWord melarang teks sel tabel membungkus secara bawaan, sehingga isi panjang melebar keluar halaman.
     */
    private function bolehMembungkus(Section $bagian): void
    {
        foreach ($bagian->getElements() as $elemen) {
            if (! $elemen instanceof Table) {
                continue;
            }

            foreach ($elemen->getRows() as $baris) {
                foreach ($baris->getCells() as $sel) {
                    $sel->getStyle()->setNoWrap(false);
                }
            }
        }
    }

    /**
     * PhpWord membaca lebar sel dari atribut `width` dalam piksel. Sel label (`kolom-label`) diberi lebar tetap dan sel
     * isian di sebelahnya sisa lebar halaman, agar titik dua sejajar seperti di PDF.
     */
    private function lebarkanKolomLabel(DOMDocument $dokumen): void
    {
        foreach (iterator_to_array($dokumen->getElementsByTagName('td')) as $sel) {
            if ($sel->getAttribute('class') !== 'kolom-label') {
                continue;
            }

            $sel->setAttribute('width', (string) self::LEBAR_LABEL);

            for ($sebelah = $sel->nextSibling; $sebelah !== null; $sebelah = $sebelah->nextSibling) {
                if ($sebelah instanceof DOMElement) {
                    $sebelah->setAttribute('width', (string) self::LEBAR_ISIAN);

                    break;
                }
            }
        }
    }

    /**
     * HTML isi untuk PhpWord: bersih, dan tabel berbaris judul diberi garis serta selebar halaman.
     */
    private function html(string $isi): string
    {
        $dokumen = new DOMDocument;
        $dokumen->loadXML('<body>'.str_replace("\u{00A0}", '&#160;', HtmlSurat::untukCetak(HtmlSurat::bersihkan($isi))).'</body>');

        foreach (iterator_to_array($dokumen->getElementsByTagName('table')) as $tabel) {
            if ($tabel->getAttribute('class') === 'bergaris') {
                $tabel->removeAttribute('class');
                $tabel->setAttribute('border', '1');
                $tabel->setAttribute('width', '100%');
            }
        }

        $this->lebarkanKolomLabel($dokumen);

        $hasil = '';

        foreach ($dokumen->documentElement->childNodes ?? [] as $anak) {
            $hasil .= $dokumen->saveXML($anak);
        }

        return $hasil;
    }
}
