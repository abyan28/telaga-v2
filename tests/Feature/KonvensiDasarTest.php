<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Tests\TestCase;

class KonvensiDasarTest extends TestCase
{
    public function test_zona_waktu_aplikasi_adalah_asia_jakarta(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('+07:00', Carbon::now()->format('P'));
    }

    public function test_bahasa_aplikasi_adalah_indonesia(): void
    {
        $this->assertSame('id', app()->getLocale());
        $this->assertSame('id', config('app.fallback_locale'));

        $pesan = validator(['password' => ''], ['password' => 'required'])->errors()->first('password');

        $this->assertSame('Kata sandi wajib diisi.', $pesan);
    }

    public function test_susunan_folder_modul_sesuai_arsitektur(): void
    {
        $modul = ['Sistem', 'Kesiswaan', 'Ppdb', 'Keuangan', 'Absensi', 'Pengumuman', 'Rapor', 'Surat', 'Beranda'];

        foreach ($modul as $nama) {
            $kecil = strtolower($nama);

            foreach ([
                "app/Models/$nama", "app/Filament/Resources/$nama", "app/Filament/Pages/$nama",
                "app/Livewire/$nama", "app/Actions/$nama", "app/Enums/$nama",
                "resources/views/livewire/$kecil", "tests/Feature/$nama",
            ] as $folder) {
                $this->assertDirectoryExists(base_path($folder));
            }
        }

        $this->assertDirectoryExists(base_path('routes/modul'));
    }
}
