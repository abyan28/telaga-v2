<?php

namespace Database\Seeders;

use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Sistem\Akun;
use Illuminate\Database\Seeder;

/**
 * Mengisi identitas sekolah contoh (fiktif) agar tampilan lokal tidak kosong.
 * Dijalankan lewat DatabaseSeeder, yang menolak berjalan di produksi.
 */
class PengaturanContohSeeder extends Seeder
{
    /**
     * Menyimpan identitas contoh atas nama Admin contoh, atau akun pertama jika Admin contoh belum ada.
     */
    public function run(): void
    {
        $pelaku = Akun::query()->whereHas('peran', fn ($q) => $q->where('kode', 'admin'))->first() ?? Akun::query()->first();

        if ($pelaku === null) {
            return;
        }

        app(SimpanPengaturan::class)->handle($pelaku, [
            KunciPengaturan::NamaSekolah->value => 'RA Al Kautsar',
            KunciPengaturan::Kota->value => 'Kota Contoh',
            KunciPengaturan::Alamat->value => 'Jl. Contoh No. 1, Kota Contoh',
        ]);
    }
}
