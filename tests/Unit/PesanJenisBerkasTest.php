<?php

namespace Tests\Unit;

use App\Filament\Support\PesanJenisBerkas;
use PHPUnit\Framework\TestCase;

class PesanJenisBerkasTest extends TestCase
{
    /**
     * Pesan memakai nama berkas, dan jenis yang tidak dikenal dibiarkan memakai pesan bawaan.
     */
    public function test_pesan_menyebut_nama_berkas(): void
    {
        $this->assertSame('Hanya menerima berkas PNG', PesanJenisBerkas::untuk(['image/png']));
        $this->assertSame('Hanya menerima berkas PNG atau JPG', PesanJenisBerkas::untuk(['image/png', 'image/jpeg']));
        $this->assertSame('Hanya menerima berkas JPG, PNG, atau WebP', PesanJenisBerkas::untuk(['image/jpeg', 'image/png', 'image/webp']));
        $this->assertNull(PesanJenisBerkas::untuk(['text/csv']));
        $this->assertNull(PesanJenisBerkas::untuk([]));
    }
}
