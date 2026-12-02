<?php

namespace Tests\Unit;

use App\Filament\Support\ValidasiPeramban;
use PHPUnit\Framework\TestCase;

/**
 * Atribut isian Filament untuk pemeriksaan di peramban berbahasa Indonesia (docs/ui-ux.md bagian 4).
 */
class ValidasiPerambanTest extends TestCase
{
    public function test_isian_biasa_mendapat_pesan_indonesia_saat_ditolak_dan_dibersihkan_saat_diketik(): void
    {
        $atribut = ValidasiPeramban::atribut();

        $this->assertStringContainsString('window.pesanBawaanPeramban', $atribut['x-on:invalid']);
        $this->assertSame("\$el.setCustomValidity('')", $atribut['x-on:input']);
        $this->assertArrayNotHasKey('x-on:input.window', $atribut);
    }

    public function test_isian_yang_harus_sama_membandingkan_dengan_isian_lain_dan_memakai_pesannya(): void
    {
        $atribut = ValidasiPeramban::atribut('kata_sandi', 'Kata sandi belum sama.');

        $this->assertStringContainsString("endsWith('.kata_sandi')", $atribut['x-on:input.window']);
        $this->assertStringContainsString('Kata sandi belum sama.', $atribut['x-on:input.window']);
        $this->assertStringContainsString('Kata sandi belum sama.', $atribut['x-on:invalid']);
        $this->assertStringContainsString('window.pesanBawaanPeramban', $atribut['x-on:invalid']);
    }

    public function test_atribut_tambahan_ikut_dan_tidak_menimpa_pemeriksaan(): void
    {
        $atribut = ValidasiPeramban::atribut(tambahan: ['pattern' => '[0-9]+', 'title' => 'Hanya angka.']);

        $this->assertSame('[0-9]+', $atribut['pattern']);
        $this->assertSame('Hanya angka.', $atribut['title']);
        $this->assertArrayHasKey('x-on:invalid', $atribut);
    }
}
