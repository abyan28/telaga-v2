<?php

namespace App\Support\Rapor;

/**
 * Butir hafalan bawaan, disalin dari susunan rapor hafalan Kelompok A yang dipakai sekolah (`referensi/rapor/`).
 * Dipakai untuk setiap kelompok pada tahun ajaran pertama; Kepala RA atau Operator menyesuaikannya sesudah itu.
 */
class TemplateHafalanBawaan
{
    /**
     * Bagian A sampai D beserta butirnya, berurutan.
     *
     * @return list<array{kode: string, nama: string, butir: list<string>}>
     */
    public static function bagian(): array
    {
        return [
            ['kode' => 'A', 'nama' => 'Surat Pendek', 'butir' => ['Al Fatihah', 'An Nas', 'Al Falaq', 'Al Ikhlas', 'Al Lahab', 'An Nashr', 'Al Kafirun', 'Al Kautsar']],
            ['kode' => 'B', 'nama' => 'Doa Harian', 'butir' => [
                'Doa memulai pekerjaan', 'Doa mengakhiri pekerjaan', 'Doa mau tidur', 'Doa bangun tidur', 'Doa masuk kamar mandi',
                'Doa melepas pakaian', 'Doa keluar kamar mandi', 'Doa memakai pakaian', 'Doa bercermin', 'Doa makan', 'Doa sesudah makan',
                'Doa keluar rumah', 'Doa masuk rumah', 'Doa belajar', 'Doa untuk ayah dan ibu', 'Doa kebaikan dunia akhirat',
            ]],
            ['kode' => 'C', 'nama' => 'Kalimat Thoyibah', 'butir' => ['Tasbih', 'Tahmid (Hamdalah)', 'Tahlil', 'Takbir', 'Dua Kalimat Syahadat', 'Hauqolah', 'Hasbalah', 'Basmalah']],
            ['kode' => 'D', 'nama' => 'Hadits', 'butir' => ['Hadits niat', 'Hadits makan 1', 'Hadits makan 2', 'Hadits kebersihan', 'Hadits tidak marah', 'Hadits shalat', 'Hadits menuntut ilmu', 'Hadits birrul walidain']],
        ];
    }
}
