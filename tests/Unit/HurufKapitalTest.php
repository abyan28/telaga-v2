<?php

namespace Tests\Unit;

use App\Support\Teks\HurufKapital;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Perapian huruf kapital nama dan alamat (Task 12.7).
 */
class HurufKapitalTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function contoh(): array
    {
        return [
            'huruf kecil' => ['siti aminah', 'Siti Aminah'],
            'kapital semua' => ['BUDI SANTOSO', 'Budi Santoso'],
            'kata campuran dibiarkan, kata kecil dirapikan' => ['siti Aminah McDonald', 'Siti Aminah McDonald'],
            'budi santoso per kata' => ['Budi santoso', 'Budi Santoso'],
            'kata kapital dalam teks campuran' => ['Ahmad FULAN al-fatih', 'Ahmad Fulan Al-Fatih'],
            'kata campuran tidak disentuh' => ['McDonald budi', 'McDonald Budi'],
            'apostrof huruf kecil' => ["nur'aini", "Nur'aini"],
            'singkatan dalam teks campuran' => ['Jalan Mawar rt 05', 'Jalan Mawar RT 05'],
            'bin dan binti tetap kecil' => ['AHMAD BIN FULAN', 'Ahmad bin Fulan'],
            'binti di tengah' => ['aisyah binti umar', 'Aisyah binti Umar'],
            'kata sambung dan tetap kecil' => ['JAWA DAN SUNDA', 'Jawa dan Sunda'],
            'dan di awal tetap kapital' => ['dan sunda', 'Dan Sunda'],
            'singkatan alamat' => ['jalan mawar rt 05/rw 03, dki jakarta', 'Jalan Mawar RT 05/RW 03, DKI Jakarta'],
            'singkatan sekolah' => ['SDN 1 KARAWANG', 'SDN 1 Karawang'],
            'ra dan tk' => ['ra al kautsar', 'RA Al Kautsar'],
            'angka romawi dan nomor blok' => ['perumahan resinda ii blok c5 no 12a', 'Perumahan Resinda II Blok C5 No 12A'],
            'apostrof' => ["NUR'AINI", "Nur'aini"],
            'titik dan tanda hubung' => ['h.agus al-fatih', 'H.Agus Al-Fatih'],
            'baris baru tetap' => ["jalan melati\nkarawang", "Jalan Melati\nKarawang"],
            'tanpa huruf' => ['12/3', '12/3'],
        ];
    }

    #[DataProvider('contoh')]
    public function test_teks_dirapikan(string $asal, string $hasil): void
    {
        $this->assertSame($hasil, HurufKapital::rapikan($asal));
    }
}
