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

    public function test_pesan_validasi_diawali_huruf_kapital_walau_nama_isian_huruf_kecil(): void
    {
        // Filament memberi nama isian dalam huruf kecil (misalnya "keterangan"), padahal nama itu mengawali kalimat.
        $pesan = validator(['keterangan' => ''], ['keterangan' => 'required'], [], ['keterangan' => 'keterangan'])->errors()->first('keterangan');

        $this->assertSame('Keterangan wajib diisi.', $pesan);
    }

    public function test_tanda_wajib_isian_filament_dibacakan_dalam_bahasa_indonesia(): void
    {
        // Filament tidak menyediakan terjemahan Indonesia untuk teks pembaca layar di samping tanda bintang.
        $this->assertSame('(wajib diisi)', __('filament::components/required-mark.label'));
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
