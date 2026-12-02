<?php

namespace App\Console\Commands;

use App\Models\Sistem\TokenAkun;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Tugas harian: menghapus tautan aktivasi, aktivasi ulang, ganti email, dan atur ulang
 * kata sandi yang sudah kedaluwarsa (arsi 3, Tugas terjadwal). Tidak dicatat di log.
 */
#[Signature('telaga:hapus-tautan-kedaluwarsa')]
#[Description('Menghapus tautan akun dan atur ulang kata sandi yang sudah kedaluwarsa')]
class HapusTautanKedaluwarsa extends Command
{
    /**
     * Menghapus baris token_akun yang kedaluwarsa, lalu token atur ulang kata sandi
     * yang kedaluwarsa lewat perintah bawaan Laravel. Aman dijalankan berulang.
     */
    public function handle(): int
    {
        $jumlah = TokenAkun::query()->where('kedaluwarsa_pada', '<=', now())->delete();

        $this->info("{$jumlah} tautan akun kedaluwarsa dihapus.");

        return $this->call('auth:clear-resets');
    }
}
