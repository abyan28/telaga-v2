<?php

namespace App\Filament\Support;

/**
 * Pesan penolakan jenis berkas pada kotak unggah, dalam nama yang dikenal pengguna (JPG, PNG), bukan jenis MIME.
 */
class PesanJenisBerkas
{
    private const NAMA = [
        'image/jpeg' => 'JPG',
        'image/png' => 'PNG',
        'image/webp' => 'WebP',
        'application/pdf' => 'PDF',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'Word (.docx)',
        // Sebagian pembaca jenis isi mengenali .docx sebagai zip biasa (surat, Task 14.31).
        'application/zip' => 'Word (.docx)',
    ];

    /**
     * Kalimat untuk daftar jenis yang diterima, atau null jika ada jenis yang namanya belum dikenal.
     *
     * @param  array<int, string>  $jenis
     */
    public static function untuk(array $jenis): ?string
    {
        $nama = array_values(array_unique(array_map(fn (string $satu): ?string => self::NAMA[$satu] ?? null, array_values($jenis)), SORT_REGULAR));

        if ($nama === [] || in_array(null, $nama, true)) {
            return null;
        }

        $akhir = array_pop($nama);
        $daftar = match (count($nama)) {
            0 => $akhir,
            1 => "{$nama[0]} atau {$akhir}",
            default => implode(', ', $nama).", atau {$akhir}",
        };

        return "Hanya menerima berkas {$daftar}";
    }
}
