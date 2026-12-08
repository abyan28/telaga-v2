<?php

namespace App\Filament\Support;

use Closure;
use Filament\Forms\Components\RichEditor;

/**
 * Editor teks surat (arsi 6): TipTap dengan tebal, miring, garis bawah, perataan, daftar, tabel, dan Sisipkan isian.
 * Dipakai template jenis surat dan isi surat Draf. HTML-nya dibersihkan lagi di server saat disimpan.
 */
class EditorSurat
{
    /**
     * Membuat editor dengan daftar isian yang diberikan (kunci => label).
     *
     * @param  array<string, string>|Closure  $isian
     */
    public static function make(string $nama, array|Closure $isian): RichEditor
    {
        return RichEditor::make($nama)
            ->toolbarButtons([
                ['bold', 'italic', 'underline'],
                ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
                ['bulletList', 'orderedList'],
                ['table'],
                ['mergeTags'],
                ['undo', 'redo'],
            ])
            ->mergeTags($isian)
            ->activePanel('mergeTags')
            ->required();
    }
}
