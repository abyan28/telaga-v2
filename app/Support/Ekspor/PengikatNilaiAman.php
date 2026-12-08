<?php

namespace App\Support\Ekspor;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Pengikat nilai sel untuk semua Excel buatan TELAGA (spec 10.1). Pengikat bawaan menjadikan teks berawalan `=` sebagai
 * rumus, sehingga nama atau keterangan yang diketik pengguna, misalnya `=HYPERLINK(...)`, dapat berjalan saat Excel
 * dibuka. Di sini teks seperti itu tetap disimpan sebagai teks. TELAGA tidak menulis rumus ke Excel.
 */
class PengikatNilaiAman extends DefaultValueBinder
{
    /**
     * Buku Excel baru yang memakai pengikat ini. Semua ekspor dan template impor membuat bukunya lewat sini.
     */
    public static function bukuBaru(): Spreadsheet
    {
        return (new Spreadsheet)->setValueBinder(new self);
    }

    /**
     * Jenis data sel: teks berawalan `=` tetap teks, nilai lain mengikuti pengikat bawaan.
     */
    public static function dataTypeForValue(mixed $value): string
    {
        if (is_string($value) && str_starts_with($value, '=')) {
            return DataType::TYPE_STRING;
        }

        return parent::dataTypeForValue($value);
    }
}
