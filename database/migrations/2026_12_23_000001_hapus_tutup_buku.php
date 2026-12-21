<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Meniadakan tutup buku (keputusan pemilik projek 2026-12-20, Task 14.8): tabel `tutup_buku` dihapus beserta izin
     * `kas.tutup_buku` dan `kas.buka_bulan` di semua peran. Baris log tutup buku lama tetap tersimpan.
     */
    public function up(): void
    {
        Schema::dropIfExists('tutup_buku');

        DB::table('peran_izin')->whereIn('izin', ['kas.tutup_buku', 'kas.buka_bulan'])->delete();
    }

    /**
     * Membuat kembali tabel `tutup_buku` kosong. Izin yang dicabut tidak dikembalikan.
     */
    public function down(): void
    {
        Schema::create('tutup_buku', function (Blueprint $table) {
            $table->id();
            $table->date('bulan')->unique();
            $table->foreignId('ditutup_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->dateTime('ditutup_pada');
            $table->timestamps();
        });
    }
};
