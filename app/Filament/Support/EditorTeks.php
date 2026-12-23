<?php

namespace App\Filament\Support;

use Filament\Forms\Components\RichEditor;

/**
 * Editor teks berita (arsi 6): TipTap dengan tebal, miring, garis bawah, perataan, daftar, dan tabel. HTML-nya
 * dibersihkan lagi di server oleh HtmlBerita saat disimpan. Dulu bernama EditorSurat (diganti Task 14.31).
 */
class EditorTeks
{
    /**
     * Membuat editor teks.
     */
    public static function make(string $nama): RichEditor
    {
        return RichEditor::make($nama)
            ->toolbarButtons([
                ['bold', 'italic', 'underline'],
                ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
                ['bulletList', 'orderedList'],
                ['table'],
                ['undo', 'redo'],
            ])
            ->required();
    }
}
