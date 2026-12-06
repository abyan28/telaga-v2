<?php

namespace App\Support\Impor;

use App\Enums\Kesiswaan\Agama;
use App\Enums\Kesiswaan\Disabilitas;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\KebutuhanKhusus;
use App\Enums\Kesiswaan\Kewarganegaraan;
use App\Enums\Kesiswaan\PekerjaanOrangTua;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Kesiswaan\PenghasilanOrangTua;
use App\Enums\Kesiswaan\RiwayatBelajar;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Kesiswaan\UkuranBaju;

/**
 * Daftar kolom template impor data murid, dalam urutan Formulir PPDB. Dipakai bersama oleh pembuat template,
 * pembaca berkas, dan pemeriksa baris, agar ketiganya selalu sepakat soal nama dan jenis kolom.
 *
 * Jenis kolom: teks, angka_teks (angka yang disimpan sebagai teks agar nol di depan dan 16 digit tidak berubah),
 * angka, tanggal, pilihan (enum, ditulis dengan labelnya), ya_tidak, kelas, dan email.
 */
class KolomImporMurid
{
    /** Kunci kolom yang bukan kolom tabel murid. */
    public const KELAS = 'kelas';

    public const DESA = 'desa_nama';

    public const KECAMATAN = 'kecamatan_nama';

    public const KABUPATEN = 'kabupaten_nama';

    public const TANGGAL_AKTIF = 'tanggal_aktif';

    public const WALI_NAMA = 'wali_nama';

    public const WALI_EMAIL = 'wali_email';

    public const WALI_NO_HP = 'wali_no_hp';

    /**
     * Semua kolom berurutan. `enum` diisi untuk kolom pilihan, dan `wajib` untuk kolom yang tidak boleh kosong.
     *
     * @return list<array{kunci: string, judul: string, tipe: string, enum?: class-string, wajib?: bool, contoh: string}>
     */
    public static function semua(): array
    {
        $kolom = [
            ['kunci' => 'nama_lengkap', 'judul' => 'Nama Lengkap', 'tipe' => 'teks', 'wajib' => true, 'contoh' => TemplateMurid::NAMA_CONTOH],
            ['kunci' => 'nama_panggilan', 'judul' => 'Nama Panggilan', 'tipe' => 'teks', 'contoh' => 'Budi'],
            ['kunci' => 'jenis_kelamin', 'judul' => 'Jenis Kelamin', 'tipe' => 'pilihan', 'enum' => JenisKelamin::class, 'wajib' => true, 'contoh' => 'Laki-laki'],
            ['kunci' => 'nik', 'judul' => 'NIK', 'tipe' => 'angka_teks', 'contoh' => '3215010101200001'],
            ['kunci' => 'no_kk', 'judul' => 'Nomor KK', 'tipe' => 'angka_teks', 'contoh' => '3215010101200002'],
            ['kunci' => 'nisn', 'judul' => 'NISN', 'tipe' => 'angka_teks', 'contoh' => ''],
            ['kunci' => 'nis', 'judul' => 'NIS', 'tipe' => 'angka_teks', 'contoh' => ''],
            ['kunci' => 'tempat_lahir', 'judul' => 'Tempat Lahir', 'tipe' => 'teks', 'contoh' => 'Karawang'],
            ['kunci' => 'tanggal_lahir', 'judul' => 'Tanggal Lahir', 'tipe' => 'tanggal', 'contoh' => '14/02/2021'],
            ['kunci' => 'agama', 'judul' => 'Agama', 'tipe' => 'pilihan', 'enum' => Agama::class, 'contoh' => 'Islam'],
            ['kunci' => 'kewarganegaraan', 'judul' => 'Kewarganegaraan', 'tipe' => 'pilihan', 'enum' => Kewarganegaraan::class, 'contoh' => 'WNI (Indonesia)'],
            ['kunci' => 'anak_ke', 'judul' => 'Anak Ke', 'tipe' => 'angka', 'contoh' => '1'],
            ['kunci' => 'jumlah_saudara', 'judul' => 'Jumlah Saudara', 'tipe' => 'angka', 'contoh' => '2'],
            ['kunci' => 'bahasa_sehari_hari', 'judul' => 'Bahasa Sehari-hari', 'tipe' => 'teks', 'contoh' => 'Indonesia'],
            ['kunci' => 'riwayat_penyakit', 'judul' => 'Kelainan Jasmani atau Penyakit', 'tipe' => 'teks', 'contoh' => ''],
            ['kunci' => 'alamat_jalan', 'judul' => 'Alamat Jalan', 'tipe' => 'teks', 'contoh' => 'Jl. Melati No. 5'],
            ['kunci' => 'alamat_rt', 'judul' => 'RT', 'tipe' => 'angka_teks', 'contoh' => '01'],
            ['kunci' => 'alamat_rw', 'judul' => 'RW', 'tipe' => 'angka_teks', 'contoh' => '02'],
            ['kunci' => self::DESA, 'judul' => 'Desa/Kelurahan', 'tipe' => 'teks', 'contoh' => ''],
            ['kunci' => self::KECAMATAN, 'judul' => 'Kecamatan', 'tipe' => 'teks', 'contoh' => ''],
            ['kunci' => self::KABUPATEN, 'judul' => 'Kabupaten/Kota', 'tipe' => 'teks', 'contoh' => ''],
            ['kunci' => 'kode_pos', 'judul' => 'Kode Pos', 'tipe' => 'angka_teks', 'contoh' => ''],
        ];

        foreach (['ayah' => 'Ayah', 'ibu' => 'Ibu'] as $kunci => $nama) {
            array_push(
                $kolom,
                ['kunci' => "{$kunci}_status", 'judul' => "Keadaan {$nama}", 'tipe' => 'pilihan', 'enum' => StatusOrangTua::class, 'contoh' => 'Masih hidup'],
                ['kunci' => "{$kunci}_nama", 'judul' => "Nama {$nama}", 'tipe' => 'teks', 'contoh' => $kunci === 'ayah' ? 'Ahmad' : 'Siti'],
                ['kunci' => "{$kunci}_nik", 'judul' => "NIK {$nama}", 'tipe' => 'angka_teks', 'contoh' => ''],
                ['kunci' => "{$kunci}_tempat_lahir", 'judul' => "Tempat Lahir {$nama}", 'tipe' => 'teks', 'contoh' => ''],
                ['kunci' => "{$kunci}_tanggal_lahir", 'judul' => "Tanggal Lahir {$nama}", 'tipe' => 'tanggal', 'contoh' => ''],
                ['kunci' => "{$kunci}_agama", 'judul' => "Agama {$nama}", 'tipe' => 'pilihan', 'enum' => Agama::class, 'contoh' => ''],
                ['kunci' => "{$kunci}_pendidikan", 'judul' => "Pendidikan {$nama}", 'tipe' => 'pilihan', 'enum' => PendidikanOrangTua::class, 'contoh' => ''],
                ['kunci' => "{$kunci}_pekerjaan", 'judul' => "Pekerjaan {$nama}", 'tipe' => 'pilihan', 'enum' => PekerjaanOrangTua::class, 'contoh' => ''],
                ['kunci' => "{$kunci}_pekerjaan_lainnya", 'judul' => "Pekerjaan Lainnya {$nama}", 'tipe' => 'teks', 'contoh' => ''],
                ['kunci' => "{$kunci}_penghasilan", 'judul' => "Penghasilan {$nama}", 'tipe' => 'pilihan', 'enum' => PenghasilanOrangTua::class, 'contoh' => ''],
                ['kunci' => "{$kunci}_alamat", 'judul' => "Alamat {$nama}", 'tipe' => 'teks', 'contoh' => ''],
                ['kunci' => "{$kunci}_no_hp", 'judul' => "Nomor HP {$nama}", 'tipe' => 'angka_teks', 'contoh' => ''],
            );
        }

        array_push(
            $kolom,
            ['kunci' => 'sudah_mengaji', 'judul' => 'Sudah Mengaji', 'tipe' => 'ya_tidak', 'contoh' => 'Tidak'],
            ['kunci' => 'tempat_mengaji', 'judul' => 'Tempat Mengaji', 'tipe' => 'teks', 'contoh' => ''],
            ['kunci' => 'metode_mengaji', 'judul' => 'Metode Mengaji', 'tipe' => 'teks', 'contoh' => ''],
            ['kunci' => 'jilid_mengaji', 'judul' => 'Jilid Mengaji', 'tipe' => 'teks', 'contoh' => ''],
            ['kunci' => 'riwayat_belajar', 'judul' => 'Riwayat Belajar', 'tipe' => 'pilihan', 'enum' => RiwayatBelajar::class, 'contoh' => 'Belum pernah'],
            ['kunci' => 'tempat_belajar', 'judul' => 'Tempat Belajar Sebelumnya', 'tipe' => 'teks', 'contoh' => ''],
            ['kunci' => 'ukuran_baju', 'judul' => 'Ukuran Baju', 'tipe' => 'pilihan', 'enum' => UkuranBaju::class, 'contoh' => 'M'],
            ['kunci' => 'kebutuhan_khusus', 'judul' => 'Kebutuhan Khusus', 'tipe' => 'pilihan', 'enum' => KebutuhanKhusus::class, 'contoh' => 'Tidak Ada'],
            ['kunci' => 'disabilitas', 'judul' => 'Disabilitas', 'tipe' => 'pilihan', 'enum' => Disabilitas::class, 'contoh' => 'Tidak Ada'],
            ['kunci' => self::KELAS, 'judul' => 'Kelas', 'tipe' => 'kelas', 'wajib' => true, 'contoh' => 'A1'],
            ['kunci' => self::TANGGAL_AKTIF, 'judul' => 'Tanggal Aktif', 'tipe' => 'tanggal', 'contoh' => ''],
            ['kunci' => self::WALI_NAMA, 'judul' => 'Nama Wali', 'tipe' => 'teks', 'contoh' => 'Ahmad'],
            ['kunci' => self::WALI_EMAIL, 'judul' => 'Email Wali', 'tipe' => 'email', 'contoh' => 'ahmad@contoh.id'],
            ['kunci' => self::WALI_NO_HP, 'judul' => 'Nomor HP Wali', 'tipe' => 'angka_teks', 'contoh' => '081234567890'],
        );

        return $kolom;
    }

    /**
     * Judul yang dinormalkan (huruf kecil, spasi dan tanda bintang di tepi dibuang), untuk mencocokkan judul di berkas.
     */
    public static function normalkan(?string $judul): string
    {
        return mb_strtolower(trim(rtrim(trim((string) $judul), '*')));
    }
}
