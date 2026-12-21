<?php

namespace Tests\Unit;

use App\Support\Sistem\FormatNomorTelepon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tanda baca nomor telepon ditambahkan hanya saat tampil.
 */
class FormatNomorTeleponTest extends TestCase
{
    /**
     * @return array<string, array{0: ?string, 1: string}>
     */
    public static function contoh(): array
    {
        return [
            'dua belas digit' => ['085119500027', '0851-1950-0027'],
            'sebelas digit' => ['08123456789', '0812-3456-789'],
            'tiga belas digit' => ['0812345678901', '0812-3456-78901'],
            'kode negara' => ['6285119500027', '+62 851-1950-0027'],
            'sudah bertanda baca' => ['0851-1950-0027', '0851-1950-0027'],
            'kosong' => ['', ''],
            'null' => [null, ''],
        ];
    }

    #[DataProvider('contoh')]
    public function test_nomor_diberi_tanda_baca_saat_tampil(?string $nomor, string $diharapkan): void
    {
        $this->assertSame($diharapkan, FormatNomorTelepon::tampil($nomor));
    }
}
