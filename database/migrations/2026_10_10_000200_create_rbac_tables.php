<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * RBAC sendiri (tanpa paket) agar nama tabel/kolom mengikuti DEC-028 dan lingkup data dapat disimpan
     * per role-permission (DEC-101). Role menentukan tindakan; Policy menentukan record (BR-ID-005).
     */
    public function up(): void
    {
        Schema::create('role', function (Blueprint $table) {
            $table->id('id_role');
            $table->string('kode', 50)->unique();
            $table->string('nama', 100);
            $table->text('deskripsi')->nullable();
            $table->boolean('sistem')->default(false);
            $table->timestamps();
        });

        Schema::create('permission', function (Blueprint $table) {
            $table->id('id_permission');
            $table->string('kode', 100)->unique();
            $table->string('deskripsi', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('role_permission', function (Blueprint $table) {
            $table->unsignedBigInteger('id_role');
            $table->unsignedBigInteger('id_permission');
            $table->enum('lingkup', ['semua', 'kelas', 'anak', 'sendiri', 'pendaftaran_sendiri'])->default('semua');

            $table->primary(['id_role', 'id_permission']);
            $table->foreign('id_role')->references('id_role')->on('role')->cascadeOnDelete();
            $table->foreign('id_permission')->references('id_permission')->on('permission')->cascadeOnDelete();
        });

        Schema::create('pengguna_role', function (Blueprint $table) {
            $table->unsignedBigInteger('id_pengguna');
            $table->unsignedBigInteger('id_role');
            $table->unsignedBigInteger('id_pengguna_pemberi')->nullable();
            $table->dateTime('diberikan_pada');

            $table->primary(['id_pengguna', 'id_role']);
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->restrictOnDelete();
            $table->foreign('id_role')->references('id_role')->on('role')->restrictOnDelete();
            $table->foreign('id_pengguna_pemberi')->references('id_pengguna')->on('pengguna')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengguna_role');
        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permission');
        Schema::dropIfExists('role');
    }
};
