<?php

namespace App\Support\Beranda;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Membersihkan HTML isi berita dari editor teks dengan daftar putih elemen dan atribut (alur 13, Berita). Dulu bagian
 * dari HtmlSurat, dipindah saat surat beralih ke berkas Word (Task 14.31).
 */
class HtmlBerita
{
    /** Elemen yang dipertahankan. Elemen lain dilepas, isinya tetap. */
    private const ELEMEN = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'table', 'thead', 'tbody', 'tr', 'td', 'th', 'h1', 'h2', 'h3'];

    /** Elemen yang dibuang beserta isinya. */
    private const BUANG = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'svg', 'math'];

    /**
     * Membersihkan HTML dari editor sebelum disimpan atau ditampilkan.
     */
    public static function bersihkan(string $html): string
    {
        $dokumen = new DOMDocument;
        $sebelum = libxml_use_internal_errors(true);
        $dokumen->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($sebelum);

        $badan = $dokumen->getElementsByTagName('body')->item(0) ?? $dokumen->appendChild($dokumen->createElement('body'));
        self::saring($badan);

        // Elemen kosong ditulis dengan tag penutup; hanya `<br/>` yang ditutup sendiri.
        $hasil = '';
        foreach ($badan->childNodes as $anak) {
            $hasil .= $dokumen->saveXML($anak, LIBXML_NOEMPTYTAG);
        }

        return trim(str_replace('></br>', '/>', $hasil));
    }

    /**
     * Menyaring isi satu simpul secara menyeluruh.
     */
    private static function saring(DOMNode $induk): void
    {
        foreach (iterator_to_array($induk->childNodes) as $anak) {
            if ($anak->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if (! $anak instanceof DOMElement || in_array(strtolower($anak->nodeName), self::BUANG, true)) {
                $induk->removeChild($anak);

                continue;
            }

            self::saring($anak);

            if (! in_array(strtolower($anak->nodeName), self::ELEMEN, true)) {
                while ($anak->firstChild !== null) {
                    $induk->insertBefore($anak->firstChild, $anak);
                }

                $induk->removeChild($anak);

                continue;
            }

            self::saringAtribut($anak);
        }
    }

    /**
     * Hanya mempertahankan perataan teks dan penggabungan sel.
     */
    private static function saringAtribut(DOMElement $elemen): void
    {
        $perataan = preg_match('/text-align:\s*(left|right|center|justify|start|end)\b/i', $elemen->getAttribute('style'), $cocok) === 1 ? strtolower($cocok[1]) : null;

        foreach (iterator_to_array($elemen->attributes) as $atribut) {
            $nama = $atribut->nodeName;
            if (! (in_array($nama, ['colspan', 'rowspan'], true) && ctype_digit($atribut->nodeValue ?? ''))) {
                $elemen->removeAttribute($nama);
            }
        }

        if ($perataan !== null) {
            $elemen->setAttribute('style', "text-align: {$perataan}");
        }
    }
}
