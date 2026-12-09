<?php

use App\Enums\Beranda\GambarPembiasaan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Kartu Pembiasaan Islami yang tersimpan dengan ilustrasi `berbagi` dipindah ke `kebersihan` (Task 11.3).
     */
    public function up(): void
    {
        $baris = DB::table('pengaturan')->where('kunci', 'situs_pembiasaan')->first();
        $kartu = $baris === null ? null : json_decode((string) $baris->nilai, true);

        if (! is_array($kartu)) {
            return;
        }

        foreach ($kartu as &$satu) {
            if (is_array($satu) && isset(GambarPembiasaan::PENGGANTI_LAMA[$satu['gambar'] ?? ''])) {
                $satu['gambar'] = GambarPembiasaan::PENGGANTI_LAMA[$satu['gambar']];
            }
        }

        DB::table('pengaturan')->where('kunci', 'situs_pembiasaan')->update(['nilai' => json_encode($kartu, JSON_UNESCAPED_UNICODE)]);
    }

    /**
     * Tidak ada yang dikembalikan: `berbagi` tidak lagi menjadi pilihan.
     */
    public function down(): void {}
};
