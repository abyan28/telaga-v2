<?php

namespace App\Support\Surat;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Mengolah HTML surat dari editor: membersihkan dengan daftar putih, membaca dan mengisi tanda isian, serta menyiapkan
 * HTML untuk PDF dan Word. Tanda isian berbentuk `<span data-type="mergeTag" data-id="kunci"></span>`.
 */
class HtmlSurat
{
    /** Elemen yang dipertahankan. Elemen lain dilepas, isinya tetap. */
    private const ELEMEN = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'table', 'thead', 'tbody', 'tr', 'td', 'th', 'h1', 'h2', 'h3', 'span'];

    /** Elemen yang dibuang beserta isinya. */
    private const BUANG = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'svg', 'math'];

    /**
     * Membersihkan HTML dari editor sebelum disimpan.
     */
    public static function bersihkan(string $html): string
    {
        $dokumen = self::muat($html);
        self::saring($dokumen, self::badan($dokumen));

        return self::simpan($dokumen);
    }

    /**
     * Kunci tanda isian yang ada di HTML, tanpa pengulangan.
     *
     * @return list<string>
     */
    public static function tanda(string $html): array
    {
        $hasil = [];

        foreach (self::elemenTanda(self::muat($html)) as $elemen) {
            $hasil[$elemen->getAttribute('data-id')] = true;
        }

        return array_map(strval(...), array_keys($hasil));
    }

    /**
     * Mengganti tanda isian yang nilainya diberikan dengan teks biasa. Nilai kosong menjadi "-". Tanda lain dibiarkan.
     *
     * @param  array<string, string|null>  $nilai
     */
    public static function isi(string $html, array $nilai): string
    {
        $dokumen = self::muat($html);

        foreach (self::elemenTanda($dokumen) as $elemen) {
            $kunci = $elemen->getAttribute('data-id');

            if (array_key_exists($kunci, $nilai)) {
                $teks = (string) $nilai[$kunci];
                $elemen->parentNode?->replaceChild($dokumen->createTextNode($teks === '' ? '-' : $teks), $elemen);
            }
        }

        return self::simpan($dokumen);
    }

    /**
     * HTML untuk PDF dan Word: perataan `start` dan `end` diubah menjadi `left` dan `right`, paragraf kosong diberi spasi
     * agar jaraknya tetap ada, dan tabel yang punya baris judul ditandai bergaris.
     */
    public static function untukCetak(string $html): string
    {
        $dokumen = self::muat($html);

        foreach (iterator_to_array($dokumen->getElementsByTagName('*')) as $elemen) {
            if ($elemen->hasAttribute('style')) {
                $elemen->setAttribute('style', str_replace(['start', 'end'], ['left', 'right'], $elemen->getAttribute('style')));
            }

            if ($elemen->nodeName === 'p' && ! $elemen->hasChildNodes()) {
                $elemen->appendChild($dokumen->createTextNode("\u{00A0}"));
            }
        }

        foreach (iterator_to_array($dokumen->getElementsByTagName('table')) as $tabel) {
            if ($tabel->getElementsByTagName('th')->length > 0) {
                $tabel->setAttribute('class', 'bergaris');

                continue;
            }

            self::tandaiKolomLabel($tabel);
        }

        return self::simpan($dokumen);
    }

    /**
     * Baris tabel tanpa garis yang berisi dua sel (label dan isian) menandai sel pertamanya `kolom-label`, agar kolom
     * label selebar tetap dan titik dua sejajar antartabel seperti di surat asli sekolah.
     */
    private static function tandaiKolomLabel(DOMElement $tabel): void
    {
        foreach ($tabel->getElementsByTagName('tr') as $baris) {
            $sel = [];

            foreach ($baris->childNodes as $anak) {
                if ($anak instanceof DOMElement && $anak->nodeName === 'td') {
                    $sel[] = $anak;
                }
            }

            if (count($sel) === 2) {
                $sel[0]->setAttribute('class', 'kolom-label');
            }
        }
    }

    /**
     * Memuat potongan HTML sebagai dokumen.
     */
    private static function muat(string $html): DOMDocument
    {
        $dokumen = new DOMDocument;
        $sebelum = libxml_use_internal_errors(true);
        $dokumen->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($sebelum);

        return $dokumen;
    }

    /**
     * Elemen body dokumen.
     */
    private static function badan(DOMDocument $dokumen): DOMElement
    {
        $badan = $dokumen->getElementsByTagName('body')->item(0);

        return $badan ?? $dokumen->appendChild($dokumen->createElement('body'));
    }

    /**
     * Isi body sebagai teks XHTML agar dapat dibaca PhpWord. Elemen kosong ditulis dengan tag penutup, karena `<span/>`
     * dibaca peramban sebagai tag pembuka yang menelan teks sesudahnya. Hanya `<br/>` yang ditutup sendiri.
     */
    private static function simpan(DOMDocument $dokumen): string
    {
        $hasil = '';

        foreach (self::badan($dokumen)->childNodes as $anak) {
            $hasil .= $dokumen->saveXML($anak, LIBXML_NOEMPTYTAG);
        }

        return trim(str_replace('></br>', '/>', $hasil));
    }

    /**
     * Semua elemen tanda isian.
     *
     * @return list<DOMElement>
     */
    private static function elemenTanda(DOMDocument $dokumen): array
    {
        $hasil = [];

        foreach ($dokumen->getElementsByTagName('span') as $span) {
            if ($span->getAttribute('data-type') === 'mergeTag' && $span->getAttribute('data-id') !== '') {
                $hasil[] = $span;
            }
        }

        return $hasil;
    }

    /**
     * Menyaring isi satu simpul secara menyeluruh.
     */
    private static function saring(DOMDocument $dokumen, DOMNode $induk): void
    {
        foreach (iterator_to_array($induk->childNodes) as $anak) {
            if ($anak->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if (! $anak instanceof DOMElement || in_array(strtolower($anak->nodeName), self::BUANG, true)) {
                $induk->removeChild($anak);

                continue;
            }

            self::saring($dokumen, $anak);
            $nama = strtolower($anak->nodeName);
            $tanda = $nama === 'span' && $anak->getAttribute('data-type') === 'mergeTag' && preg_match('/^[a-z_]{1,40}$/', $anak->getAttribute('data-id')) === 1;

            // Span selain tanda isian tidak membawa arti apa pun setelah gayanya dibuang.
            if (! in_array($nama, self::ELEMEN, true) || ($nama === 'span' && ! $tanda)) {
                while ($anak->firstChild !== null) {
                    $induk->insertBefore($anak->firstChild, $anak);
                }

                $induk->removeChild($anak);

                continue;
            }

            self::saringAtribut($anak, $tanda);

            if ($tanda) {
                while ($anak->firstChild !== null) {
                    $anak->removeChild($anak->firstChild);
                }
            }
        }
    }

    /**
     * Hanya mempertahankan perataan teks, penggabungan sel, dan atribut tanda isian.
     */
    private static function saringAtribut(DOMElement $elemen, bool $tanda): void
    {
        $perataan = preg_match('/text-align:\s*(left|right|center|justify|start|end)\b/i', $elemen->getAttribute('style'), $cocok) === 1 ? strtolower($cocok[1]) : null;

        foreach (iterator_to_array($elemen->attributes) as $atribut) {
            $nama = $atribut->nodeName;
            $boleh = ($tanda && in_array($nama, ['data-type', 'data-id'], true))
                || (in_array($nama, ['colspan', 'rowspan'], true) && ctype_digit($atribut->nodeValue ?? ''));

            if (! $boleh) {
                $elemen->removeAttribute($nama);
            }
        }

        if ($perataan !== null) {
            $elemen->setAttribute('style', "text-align: {$perataan}");
        }
    }
}
