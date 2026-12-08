<?php

namespace App\Filament\Support;

use Closure;
use Filament\Forms\Components\RichEditor;

/**
 * Editor teks surat (arsi 6): TipTap dengan tebal, miring, garis bawah, perataan, daftar, tabel, dan Sisipkan isian.
 * Dipakai template jenis surat, isi surat Draf, dan isi berita. HTML-nya dibersihkan lagi di server saat disimpan.
 */
class EditorSurat
{
    /**
     * Membuat editor dengan daftar isian yang diberikan (kunci => label). Tanpa daftar isian (misalnya isi berita),
     * tombol Sisipkan isian tidak ditampilkan.
     *
     * @param  array<string, string>|Closure|null  $isian
     */
    public static function make(string $nama, array|Closure|null $isian = null): RichEditor
    {
        $editor = RichEditor::make($nama)
            ->toolbarButtons([
                ['bold', 'italic', 'underline'],
                ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
                ['bulletList', 'orderedList'],
                ['table'],
                ...($isian === null ? [] : [['mergeTags']]),
                ['undo', 'redo'],
            ])
            ->required();

        return $isian === null ? $editor : $editor->mergeTags($isian)->activePanel('mergeTags');
    }
}
