<?php

namespace Tests\Support;

use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;

/**
 * Pembantu tes untuk halaman Pengaturan.
 */
trait DataPengaturanUji
{
    /**
     * Mengisi lima identitas sekolah yang wajib, agar halaman Pengaturan dapat disimpan (Task 12.6).
     */
    protected function isiIdentitas(): void
    {
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), [
            'nama_sekolah' => 'RA Al Kautsar', 'nsm' => '101232150027', 'npsn' => '12345678',
            'alamat' => 'Jalan Melati 1', 'kota' => 'Karawang',
        ]);
    }
}
