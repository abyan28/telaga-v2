<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pengukuran tumbuh kembang dan tabel acuannya (alur 9, db pengukuran dan standar_antropometri). Tabel standar diisi
 * sekali dari `database/data/standar-antropometri.csv` (Excel resmi WHO; angka 0–60 bulan sama dengan Permenkes 2/2020,
 * spec 7.6), sehingga produksi dan tes berisi tabel yang sama.
 */
return new class extends Migration
{
    /**
     * Membuat kedua tabel dan memuat standar antropometri.
     */
    public function up(): void
    {
        Schema::create('standar_antropometri', function (Blueprint $table) {
            $table->string('indeks', 5);
            $table->char('jenis_kelamin', 1);
            $table->unsignedSmallInteger('umur_bulan');
            $table->decimal('min_3sd', 5, 2);
            $table->decimal('min_2sd', 5, 2);
            $table->decimal('min_1sd', 5, 2);
            $table->decimal('median', 5, 2);
            $table->decimal('plus_1sd', 5, 2);
            $table->decimal('plus_2sd', 5, 2);
            $table->decimal('plus_3sd', 5, 2);
            $table->string('sumber', 50);

            $table->primary(['indeks', 'jenis_kelamin', 'umur_bulan']);
        });

        Schema::create('pengukuran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('murid_id')->constrained('murid')->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->date('bulan');
            $table->date('tanggal_ukur');
            $table->unsignedSmallInteger('umur_bulan');
            $table->decimal('tinggi_badan', 4, 1);
            $table->decimal('berat_badan', 4, 1);
            $table->decimal('lingkar_kepala', 4, 1);
            $table->string('keterangan_tb_sistem', 30)->nullable();
            $table->string('keterangan_tb', 30);
            $table->string('keterangan_bb_sistem', 30)->nullable();
            $table->string('keterangan_bb', 30);
            $table->string('keterangan_lk_sistem', 30)->nullable();
            $table->string('keterangan_lk', 30);
            $table->foreignId('dicatat_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['murid_id', 'bulan']);
            $table->index(['kelas_id', 'bulan']);
        });

        $this->muatStandar();
    }

    /**
     * Membaca CSV standar dan menyisipkannya per 200 baris.
     */
    private function muatStandar(): void
    {
        $berkas = fopen(database_path('data/standar-antropometri.csv'), 'r');

        if ($berkas === false) {
            throw new RuntimeException('Berkas database/data/standar-antropometri.csv tidak dapat dibuka.');
        }

        $kepala = fgetcsv($berkas, escape: '');
        $baris = [];

        while (($isi = fgetcsv($berkas, escape: '')) !== false) {
            if ($isi === [null] || $kepala === false) {
                continue;
            }

            $baris[] = array_combine($kepala, $isi);

            if (count($baris) === 200) {
                DB::table('standar_antropometri')->insert($baris);
                $baris = [];
            }
        }

        if ($baris !== []) {
            DB::table('standar_antropometri')->insert($baris);
        }

        fclose($berkas);
    }

    /**
     * Menghapus kedua tabel.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengukuran');
        Schema::dropIfExists('standar_antropometri');
    }
};
