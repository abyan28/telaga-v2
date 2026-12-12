<?php

namespace App\Filament\Support;

use Illuminate\Support\HtmlString;

/**
 * Penjelasan jendela konfirmasi yang terdiri dari beberapa kalimat: poin rata kiri, satu kalimat satu poin,
 * seperti jendela aktivasi tahun ajaran (ui-ux bagian 4).
 */
class PoinDialog
{
    /**
     * Daftar poin dari beberapa kalimat.
     *
     * @param  list<string>  $kalimat
     */
    public static function buat(array $kalimat): HtmlString
    {
        $butir = implode('', array_map(fn (string $teks): string => '<li>'.e($teks).'</li>', $kalimat));

        return new HtmlString('<ul style="margin:0.25rem 0 0;padding-inline-start:1.1rem;list-style:disc;display:grid;gap:0.375rem;text-align:start;">'.$butir.'</ul>');
    }
}
