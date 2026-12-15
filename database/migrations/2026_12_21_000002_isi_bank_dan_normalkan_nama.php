<?php

use App\Support\Keuangan\NormalkanNamaBank;
use Database\Seeders\BankBawaanSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Memasang daftar bank lalu menyeragamkan teks nama bank lama (Task 13.1). Jumlah baris yang berubah dan nilai yang
     * tidak cocok dicatat di log. Aman diulang.
     */
    public function up(): void
    {
        (new BankBawaanSeeder)->run();

        $hasil = app(NormalkanNamaBank::class)->handle();

        Log::info('Nama bank dinormalkan', $hasil);
    }

    /**
     * Teks yang sudah diseragamkan tidak dikembalikan ke bentuk lamanya.
     */
    public function down(): void {}
};
