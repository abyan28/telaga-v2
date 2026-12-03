<?php

namespace Database\Seeders;

use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Keuangan\JenisAkunKas;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Keuangan\AkunKas;
use App\Models\Sistem\Akun;
use Illuminate\Database\Seeder;

/**
 * Data contoh: akun Kas Tunai dan satu rekening bank fiktif yang tampil ke wali, lalu keduanya dipasang sebagai akun
 * kas bawaan di Pengaturan. Hanya untuk pengembangan.
 */
class AkunKasContohSeeder extends Seeder
{
    /**
     * Membuat akun kas contoh jika belum ada akun kas.
     */
    public function run(): void
    {
        $admin = Akun::query()->where('username', 'admin')->first();

        if (AkunKas::query()->exists() || $admin === null) {
            return;
        }

        $mulai = today()->startOfMonth()->subMonth()->toDateString();

        $tunai = AkunKas::query()->create([
            'nama' => 'Kas Tunai',
            'jenis' => JenisAkunKas::Tunai,
            'saldo_awal' => 500_000,
            'tanggal_saldo_awal' => $mulai,
        ]);

        AkunKas::query()->create([
            'nama' => 'Rekening Sekolah Contoh',
            'jenis' => JenisAkunKas::Bank,
            'nama_bank' => 'Bank Contoh',
            'nomor_rekening' => '0000000000',
            'atas_nama' => 'RA Contoh',
            'tampil_ke_wali' => true,
            'saldo_awal' => 2_000_000,
            'tanggal_saldo_awal' => $mulai,
        ]);

        app(SimpanPengaturan::class)->handle($admin, [
            KunciPengaturan::AkunKasTunaiBawaanId->value => $tunai->id,
            KunciPengaturan::AkunKasTabunganBawaanId->value => $tunai->id,
        ]);
    }
}
