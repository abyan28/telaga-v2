<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pegawai dicatat terpisah dari akun (Task 11.12, db pegawai): tabel `profil_pegawai` menjadi `pegawai`, dengan kolom
 * `nama` dan `no_hp`, dan `akun_id` boleh kosong untuk pegawai tanpa akun masuk. Nama disalin dari akun untuk baris yang
 * sudah ada. Kolom `surat.pegawai_id` kini merujuk `pegawai`, bukan `akun`.
 */
return new class extends Migration
{
    /**
     * Mengubah tabel, mengisi nama, lalu memindahkan rujukan surat dari id akun ke id pegawai.
     */
    public function up(): void
    {
        Schema::rename('profil_pegawai', 'pegawai');

        // Kunci asing tetap bernama dari tabel lama setelah tabel diganti namanya, jadi namanya dibaca dari database.
        $kunci = collect(Schema::getForeignKeys('pegawai'))->first(fn (array $fk): bool => $fk['columns'] === ['akun_id']);

        Schema::table('pegawai', function (Blueprint $table) use ($kunci) {
            $table->dropForeign($kunci['name']);
        });

        Schema::table('pegawai', function (Blueprint $table) {
            $table->string('nama', 100)->nullable()->after('id');
            $table->string('no_hp', 20)->nullable()->after('nama');
            $table->unsignedBigInteger('akun_id')->nullable()->change();
        });

        DB::statement('UPDATE pegawai JOIN akun ON akun.id = pegawai.akun_id SET pegawai.nama = akun.nama');

        Schema::table('pegawai', function (Blueprint $table) {
            $table->string('nama', 100)->nullable(false)->change();
            $table->foreign('akun_id')->references('id')->on('akun')->restrictOnDelete();
        });

        $this->pindahkanRujukanSurat();
    }

    /**
     * Mengembalikan tabel ke `profil_pegawai`: pegawai tanpa akun dihapus, dan rujukan surat kembali ke id akun.
     */
    public function down(): void
    {
        Schema::table('surat', function (Blueprint $table) {
            $table->dropForeign(['pegawai_id']);
        });

        DB::statement('UPDATE surat JOIN pegawai ON pegawai.id = surat.pegawai_id SET surat.pegawai_id = pegawai.akun_id');
        DB::table('surat')->whereNotNull('pegawai_id')->whereNotIn('pegawai_id', DB::table('akun')->select('id'))->update(['pegawai_id' => null]);

        Schema::table('surat', function (Blueprint $table) {
            $table->foreign('pegawai_id')->references('id')->on('akun')->restrictOnDelete();
        });

        DB::table('pegawai')->whereNull('akun_id')->delete();

        Schema::table('pegawai', function (Blueprint $table) {
            $table->dropForeign(['akun_id']);
        });

        Schema::table('pegawai', function (Blueprint $table) {
            $table->dropColumn(['nama', 'no_hp']);
            $table->unsignedBigInteger('akun_id')->nullable(false)->change();
        });

        Schema::table('pegawai', function (Blueprint $table) {
            $table->foreign('akun_id')->references('id')->on('akun')->restrictOnDelete();
        });

        Schema::rename('pegawai', 'profil_pegawai');
    }

    /**
     * Surat yang ditujukan ke pegawai memakai id akun. Akun yang belum punya baris pegawai dibuatkan lebih dulu, lalu
     * id akun diganti id pegawai dan kunci asing dialihkan ke tabel `pegawai`.
     */
    private function pindahkanRujukanSurat(): void
    {
        Schema::table('surat', function (Blueprint $table) {
            $table->dropForeign(['pegawai_id']);
        });

        DB::statement('INSERT INTO pegawai (nama, akun_id, created_at, updated_at) SELECT akun.nama, akun.id, NOW(), NOW() FROM akun WHERE akun.id IN (SELECT DISTINCT pegawai_id FROM surat WHERE pegawai_id IS NOT NULL) AND akun.id NOT IN (SELECT akun_id FROM pegawai WHERE akun_id IS NOT NULL)');
        DB::statement('UPDATE surat JOIN pegawai ON pegawai.akun_id = surat.pegawai_id SET surat.pegawai_id = pegawai.id');

        Schema::table('surat', function (Blueprint $table) {
            $table->foreign('pegawai_id')->references('id')->on('pegawai')->restrictOnDelete();
        });
    }
};
