<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class LatarAirTest extends TestCase
{
    /** GPU ponsel membaca tekstur dengan presisi rendah bila tidak diminta, sehingga riak air tidak pernah padam. */
    public function test_setiap_shader_yang_membaca_tekstur_air_meminta_presisi_tinggi(): void
    {
        $js = (string) file_get_contents(__DIR__.'/../../resources/js/gradien.js');

        preg_match_all('/const (\w+) = `(precision.*?)`;/s', $js, $shader, PREG_SET_ORDER);
        $pembacaTekstur = array_filter($shader, fn (array $satu): bool => str_contains($satu[2], 'sampler2D'));

        $this->assertCount(3, $pembacaTekstur);

        foreach ($pembacaTekstur as [, $nama, $sumber]) {
            $this->assertStringContainsString('precision highp sampler2D;', $sumber, $nama);
        }
    }
}
