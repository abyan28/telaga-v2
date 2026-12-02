<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel notifications (notifikasi di sistem, alur 12). Penerimanya selalu akun,
     * dan kolom data berformat notifikasi database Filament (docs/database.md).
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // Daftar dan jumlah belum dibaca per akun, serta penghapusan harian berdasarkan umur.
            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
            $table->index('created_at');
        });
    }

    /**
     * Menghapus tabel notifications.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
