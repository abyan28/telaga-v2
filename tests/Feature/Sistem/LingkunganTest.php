<?php

namespace Tests\Feature\Sistem;

use Illuminate\Support\Env;
use Tests\TestCase;

class LingkunganTest extends TestCase
{
    /**
     * Apache mod_php menjalankan permintaan dalam utas; putenv() tidak aman di sana, sehingga
     * .env sesekali gagal terbaca dan /livewire-.../update berbalas 404 (catatan 84).
     */
    public function test_nilai_env_tidak_ditulis_lewat_putenv(): void
    {
        Env::getRepository()->set('TELAGA_UJI_PUTENV', '1');

        $this->assertFalse(getenv('TELAGA_UJI_PUTENV'));
        $this->assertSame('1', Env::get('TELAGA_UJI_PUTENV'));

        Env::getRepository()->clear('TELAGA_UJI_PUTENV');
    }

    /**
     * Server Vite harus mengizinkan halaman di telaga.test (Laragon). Jika tidak, skrip halaman diblokir:
     * latar air hilang dan pesan isian tampil dalam bahasa peramban (catatan 44 dan 46).
     */
    public function test_server_vite_mengizinkan_alamat_pengembangan(): void
    {
        preg_match('#origin: (/.+/),#', (string) file_get_contents(base_path('vite.config.js')), $cocok);

        foreach (['http://telaga.test', 'http://localhost:8000', 'http://192.168.100.54'] as $asal) {
            $this->assertMatchesRegularExpression($cocok[1], $asal);
        }

        $this->assertDoesNotMatchRegularExpression($cocok[1], 'https://contoh.example.com');
    }
}
