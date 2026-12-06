<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom murid untuk EMIS (spec 4A.2, db murid): kebutuhan khusus dan disabilitas, data tambahan yang diisi wali,
 * kewarganegaraan dan domisili orang tua, kolom wali, dan alasan keluar.
 */
return new class extends Migration
{
    /**
     * Menambah kolom EMIS di `murid`. Semua boleh kosong. Kebutuhan khusus dan disabilitas bawaannya Tidak Ada,
     * kewarganegaraan orang tua WNI, dan domisili orang tua dalam negeri.
     */
    public function up(): void
    {
        Schema::table('murid', function (Blueprint $table) {
            $table->string('kebutuhan_khusus', 30)->nullable()->default('tidak_ada')->after('ukuran_baju');
            $table->string('disabilitas', 30)->nullable()->default('tidak_ada')->after('kebutuhan_khusus');

            $table->string('yang_membiayai', 20)->nullable()->after('disabilitas');
            $table->string('status_tempat_tinggal', 30)->nullable()->after('yang_membiayai');
            $table->string('transportasi', 30)->nullable()->after('status_tempat_tinggal');
            $table->string('jarak_ke_sekolah', 20)->nullable()->after('transportasi');
            $table->string('waktu_tempuh', 20)->nullable()->after('jarak_ke_sekolah');
            $table->decimal('lintang', 10, 7)->nullable()->after('waktu_tempuh');
            $table->decimal('bujur', 10, 7)->nullable()->after('lintang');
            $table->string('nama_kepala_keluarga', 100)->nullable()->after('bujur');
            $table->string('nomor_kip', 30)->nullable()->after('nama_kepala_keluarga');
            $table->string('nomor_kks', 30)->nullable()->after('nomor_kip');
            $table->string('nomor_pkh', 30)->nullable()->after('nomor_kks');
            $table->string('cita_cita', 20)->nullable()->after('nomor_pkh');
            $table->string('hobi', 20)->nullable()->after('cita_cita');
            $table->json('imunisasi')->nullable()->after('hobi');
            $table->dateTime('data_tambahan_lengkap_pada')->nullable()->after('imunisasi');

            $table->string('ayah_kewarganegaraan', 50)->nullable()->default('wni')->after('ayah_no_hp');
            $table->string('ayah_domisili', 15)->nullable()->default('dalam_negeri')->after('ayah_kewarganegaraan');
            $table->string('ibu_kewarganegaraan', 50)->nullable()->default('wni')->after('ibu_no_hp');
            $table->string('ibu_domisili', 15)->nullable()->default('dalam_negeri')->after('ibu_kewarganegaraan');

            $table->string('wali_nama', 100)->nullable()->after('data_tambahan_lengkap_pada');
            $table->char('wali_nik', 16)->nullable()->after('wali_nama');
            $table->string('wali_tempat_lahir', 100)->nullable()->after('wali_nik');
            $table->date('wali_tanggal_lahir')->nullable()->after('wali_tempat_lahir');
            $table->string('wali_pendidikan', 20)->nullable()->after('wali_tanggal_lahir');
            $table->string('wali_pekerjaan', 30)->nullable()->after('wali_pendidikan');
            $table->string('wali_penghasilan', 20)->nullable()->after('wali_pekerjaan');
            $table->string('wali_no_hp', 20)->nullable()->after('wali_penghasilan');

            $table->string('alasan_keluar', 30)->nullable()->after('sekolah_tujuan');
        });
    }

    /**
     * Menghapus kolom yang ditambahkan di atas.
     */
    public function down(): void
    {
        Schema::table('murid', function (Blueprint $table) {
            $table->dropColumn([
                'kebutuhan_khusus', 'disabilitas', 'yang_membiayai', 'status_tempat_tinggal', 'transportasi', 'jarak_ke_sekolah',
                'waktu_tempuh', 'lintang', 'bujur', 'nama_kepala_keluarga', 'nomor_kip', 'nomor_kks', 'nomor_pkh', 'cita_cita',
                'hobi', 'imunisasi', 'data_tambahan_lengkap_pada', 'ayah_kewarganegaraan', 'ayah_domisili', 'ibu_kewarganegaraan',
                'ibu_domisili', 'wali_nama', 'wali_nik', 'wali_tempat_lahir', 'wali_tanggal_lahir', 'wali_pendidikan',
                'wali_pekerjaan', 'wali_penghasilan', 'wali_no_hp', 'alasan_keluar',
            ]);
        });
    }
};
