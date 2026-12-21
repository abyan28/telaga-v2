<?php

namespace App\Actions\Kesiswaan;

use App\Enums\Kesiswaan\Agama;
use App\Enums\Kesiswaan\CitaCita;
use App\Enums\Kesiswaan\Disabilitas;
use App\Enums\Kesiswaan\DomisiliOrangTua;
use App\Enums\Kesiswaan\GolonganDarah;
use App\Enums\Kesiswaan\Hobi;
use App\Enums\Kesiswaan\JarakKeSekolah;
use App\Enums\Kesiswaan\JenisImunisasi;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\KebutuhanKhusus;
use App\Enums\Kesiswaan\Kewarganegaraan;
use App\Enums\Kesiswaan\PekerjaanOrangTua;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Kesiswaan\PenghasilanOrangTua;
use App\Enums\Kesiswaan\RiwayatBelajar;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Kesiswaan\StatusTempatTinggal;
use App\Enums\Kesiswaan\TingkatWilayah;
use App\Enums\Kesiswaan\Transportasi;
use App\Enums\Kesiswaan\UkuranBaju;
use App\Enums\Kesiswaan\WaktuTempuh;
use App\Enums\Kesiswaan\YangMembiayai;
use App\Models\Kesiswaan\Murid;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Aturan isian biodata murid yang dipakai halaman Murid dan impor Excel, ditulis sekali agar tidak berbeda
 * (docs/database.md, Tipe data). Format NIK, Nomor KK, NISN, nomor HP, dan kode pos hanya diperiksa jika nilainya
 * diisi atau diubah, supaya data lama yang belum sah tidak mengunci perubahan isian lain.
 */
class AturanIsianMurid
{
    /** Pola kalimat galat Anak Ke melebihi batas; `:maks` dan `:dasar` diganti angkanya (juga dipakai peramban). */
    public const POLA_PESAN_ANAK_KE = 'Anak Ke paling besar :maks, karena jumlah saudara kandung :dasar.';

    /** Batas koordinat rumah: seluruh wilayah Indonesia (spec 4A.2). */
    public const LINTANG_MIN = -11;

    public const LINTANG_MAKS = 6;

    public const BUJUR_MIN = 95;

    public const BUJUR_MAKS = 141;

    /** Kolom bernomor dan format yang diperiksa hanya jika diisi atau diubah. */
    private const FORMAT = [
        'nik' => ['regex:/^[0-9]{16}$/', 'NIK harus 16 angka.'],
        'no_kk' => ['regex:/^[0-9]{16}$/', 'Nomor KK harus 16 angka.'],
        'nisn' => ['regex:/^[0-9]{10}$/', 'NISN harus 10 angka.'],
        'ayah_nik' => ['regex:/^[0-9]{16}$/', 'NIK ayah harus 16 angka.'],
        'ibu_nik' => ['regex:/^[0-9]{16}$/', 'NIK ibu harus 16 angka.'],
        'wali_nik' => ['regex:/^[0-9]{16}$/', 'NIK wali harus 16 angka.'],
        'ayah_no_hp' => ['regex:/^[0-9]{9,14}$/', 'Nomor HP ayah hanya boleh berisi angka, sepanjang 9 sampai 14 digit.'],
        'ibu_no_hp' => ['regex:/^[0-9]{9,14}$/', 'Nomor HP ibu hanya boleh berisi angka, sepanjang 9 sampai 14 digit.'],
        'wali_no_hp' => ['regex:/^[0-9]{9,14}$/', 'Nomor HP wali hanya boleh berisi angka, sepanjang 9 sampai 14 digit.'],
        'kode_pos' => ['regex:/^[0-9]{5}$/', 'Kode pos harus 5 angka.'],
        'alamat_rt' => ['regex:/^[0-9]{1,3}$/', 'RT hanya boleh berisi angka, paling banyak 3 digit.'],
        'alamat_rw' => ['regex:/^[0-9]{1,3}$/', 'RW hanya boleh berisi angka, paling banyak 3 digit.'],
    ];

    /**
     * Aturan validasi semua isian biodata. `$murid` diisi saat mengubah: NIK, NISN, dan NIS yang sama dengan
     * milik murid itu sendiri tidak dianggap ganda, dan isian bernomor yang tidak berubah tidak diperiksa formatnya.
     *
     * @param  array<string, mixed>  $isian  isian yang sedang diperiksa, untuk membandingkan dengan data lama
     * @return array<string, list<mixed>>
     */
    public static function aturan(?Murid $murid, array $isian): array
    {
        $aturan = [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'nama_panggilan' => ['nullable', 'string', 'max:50'],
            'jenis_kelamin' => ['required', Rule::enum(JenisKelamin::class)],
            'agama' => ['nullable', Rule::enum(Agama::class)],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'anak_ke' => ['nullable', 'integer', 'between:1,30'],
            'jumlah_saudara' => ['nullable', 'integer', 'between:0,30'],
            'kewarganegaraan' => ['nullable', Rule::enum(Kewarganegaraan::class)],
            'bahasa_sehari_hari' => ['nullable', 'string', 'max:100'],
            'riwayat_penyakit' => ['nullable', 'string', 'max:255'],
            'alamat_jalan' => ['nullable', 'string', 'max:255'],
            'kode_wilayah' => ['nullable', 'string', Rule::exists('wilayah', 'kode')->where('tingkat', TingkatWilayah::Desa->value)],
            'sudah_mengaji' => ['nullable', 'boolean'],
            'tempat_mengaji' => ['nullable', 'string', 'max:100'],
            'metode_mengaji' => ['nullable', 'string', 'max:100'],
            'jilid_mengaji' => ['nullable', 'string', 'max:20'],
            'riwayat_belajar' => ['nullable', Rule::enum(RiwayatBelajar::class)],
            'tempat_belajar' => ['nullable', 'string', 'max:100'],
            'ukuran_baju' => ['nullable', Rule::enum(UkuranBaju::class)],
            'kebutuhan_khusus' => ['nullable', Rule::enum(KebutuhanKhusus::class)],
            'disabilitas' => ['nullable', Rule::enum(Disabilitas::class)],
            'yang_membiayai' => ['nullable', Rule::enum(YangMembiayai::class)],
            'status_tempat_tinggal' => ['nullable', Rule::enum(StatusTempatTinggal::class)],
            'transportasi' => ['nullable', Rule::enum(Transportasi::class)],
            'jarak_ke_sekolah' => ['nullable', Rule::enum(JarakKeSekolah::class)],
            'waktu_tempuh' => ['nullable', Rule::enum(WaktuTempuh::class)],
            'lintang' => ['nullable', 'numeric', 'between:'.self::LINTANG_MIN.','.self::LINTANG_MAKS, 'required_with:bujur'],
            'bujur' => ['nullable', 'numeric', 'between:'.self::BUJUR_MIN.','.self::BUJUR_MAKS, 'required_with:lintang'],
            'nama_kepala_keluarga' => ['nullable', 'string', 'max:100'],
            'nomor_kip' => ['nullable', 'string', 'max:30'],
            'nomor_kks' => ['nullable', 'string', 'max:30'],
            'nomor_pkh' => ['nullable', 'string', 'max:30'],
            'cita_cita' => ['nullable', Rule::enum(CitaCita::class)],
            'hobi' => ['nullable', Rule::enum(Hobi::class)],
            'golongan_darah' => ['nullable', Rule::enum(GolonganDarah::class)],
            'saudara_tiri' => ['nullable', 'integer', 'between:0,30'],
            'saudara_angkat' => ['nullable', 'integer', 'between:0,30'],
            'ciri_khusus' => ['nullable', 'string', 'max:255'],
            'asal_ra_tk' => ['nullable', 'string', 'max:150'],
            'sekolah_lanjutan' => ['nullable', 'string', 'max:150'],
            'no_ijazah' => ['nullable', 'string', 'max:50'],
            'tanggal_ijazah' => ['nullable', 'date'],
            'imunisasi' => ['nullable', 'array'],
            'imunisasi.*' => ['string', Rule::enum(JenisImunisasi::class)],
            'wali_nama' => ['nullable', 'string', 'max:100'],
            'wali_tempat_lahir' => ['nullable', 'string', 'max:100'],
            'wali_tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'wali_pendidikan' => ['nullable', Rule::enum(PendidikanOrangTua::class)],
            'wali_pekerjaan' => ['nullable', Rule::enum(PekerjaanOrangTua::class)],
            'wali_penghasilan' => ['nullable', Rule::enum(PenghasilanOrangTua::class)],
        ];

        foreach (['ayah', 'ibu'] as $orangTua) {
            $aturan += [
                "{$orangTua}_status" => ['nullable', Rule::enum(StatusOrangTua::class)],
                "{$orangTua}_nama" => ['nullable', 'string', 'max:100'],
                "{$orangTua}_tempat_lahir" => ['nullable', 'string', 'max:100'],
                "{$orangTua}_tanggal_lahir" => ['nullable', 'date', 'before_or_equal:today'],
                "{$orangTua}_agama" => ['nullable', Rule::enum(Agama::class)],
                "{$orangTua}_pendidikan" => ['nullable', Rule::enum(PendidikanOrangTua::class)],
                "{$orangTua}_pekerjaan" => ['nullable', Rule::enum(PekerjaanOrangTua::class)],
                "{$orangTua}_pekerjaan_lainnya" => ['nullable', 'string', 'max:100'],
                "{$orangTua}_penghasilan" => ['nullable', Rule::enum(PenghasilanOrangTua::class)],
                "{$orangTua}_alamat" => ['nullable', 'string', 'max:255'],
                "{$orangTua}_kewarganegaraan" => ['nullable', Rule::enum(Kewarganegaraan::class)],
                "{$orangTua}_domisili" => ['nullable', Rule::enum(DomisiliOrangTua::class)],
            ];
        }

        foreach (self::FORMAT as $kolom => [$pola]) {
            $aturan[$kolom] = self::formatHanyaJikaBerubah($murid, $isian, $kolom, $pola);
        }

        $aturan['nik'][] = self::tidakGanda('nik', 'NIK', $murid);
        $aturan['nisn'][] = self::tidakGanda('nisn', 'NISN', $murid);
        $aturan['nis'] = ['nullable', 'string', 'max:20', self::tidakGanda('nis', 'NIS', $murid)];

        $aturan['anak_ke'][] = self::anakKeDalamBatas($murid, $isian);

        return $aturan;
    }

    /**
     * Anak Ke paling besar Jumlah Saudara Kandung + 1 (Task 14.15): jumlah saudara tidak menghitung anak itu sendiri.
     * Diperiksa hanya jika kedua isian terisi, dan dilewati bila keduanya sama dengan data yang tersimpan sehingga
     * data lama yang sudah bertentangan tidak menghalangi perubahan isian lain.
     *
     * @param  array<string, mixed>  $isian
     */
    private static function anakKeDalamBatas(?Murid $murid, array $isian): Closure
    {
        return function (string $atribut, mixed $nilai, Closure $gagal) use ($murid, $isian): void {
            $jumlah = $isian['jumlah_saudara'] ?? null;

            if (! is_numeric($nilai) || ! is_numeric($jumlah) || (int) $nilai <= (int) $jumlah + 1) {
                return;
            }

            if ($murid !== null && $murid->anak_ke === (int) $nilai && $murid->jumlah_saudara === (int) $jumlah) {
                return;
            }

            $gagal(self::pesanAnakKe((int) $jumlah));
        };
    }

    /**
     * Kalimat galat Anak Ke yang melebihi batas, juga dipakai peramban.
     */
    public static function pesanAnakKe(int $jumlahSaudara): string
    {
        return str_replace([':maks', ':dasar'], [(string) ($jumlahSaudara + 1), (string) $jumlahSaudara], self::POLA_PESAN_ANAK_KE);
    }

    /**
     * Pesan khusus untuk aturan format.
     *
     * @return array<string, string>
     */
    public static function pesan(): array
    {
        $pesan = [
            'jenis_kelamin.required' => 'Pilih jenis kelamin.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'kode_wilayah.exists' => 'Desa/kelurahan tidak ditemukan di data wilayah.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
            'ayah_tanggal_lahir.before_or_equal' => 'Tanggal lahir ayah tidak boleh di masa depan.',
            'ibu_tanggal_lahir.before_or_equal' => 'Tanggal lahir ibu tidak boleh di masa depan.',
            'wali_tanggal_lahir.before_or_equal' => 'Tanggal lahir wali tidak boleh di masa depan.',
            'lintang.between' => 'Lintang harus di wilayah Indonesia ('.self::LINTANG_MIN.' sampai '.self::LINTANG_MAKS.').',
            'bujur.between' => 'Bujur harus di wilayah Indonesia ('.self::BUJUR_MIN.' sampai '.self::BUJUR_MAKS.').',
            'lintang.numeric' => 'Lintang harus berupa angka.',
            'bujur.numeric' => 'Bujur harus berupa angka.',
            'lintang.required_with' => 'Lintang wajib diisi bersama bujur.',
            'bujur.required_with' => 'Bujur wajib diisi bersama lintang.',
        ];

        foreach (self::FORMAT as $kolom => [, $kalimat]) {
            $pesan["{$kolom}.regex"] = $kalimat;
        }

        return $pesan;
    }

    /**
     * Nama isian yang tampil di pesan kesalahan.
     *
     * @return array<string, string>
     */
    public static function namaIsian(): array
    {
        return [
            'nama_lengkap' => 'nama lengkap',
            'nama_panggilan' => 'nama panggilan',
            'jenis_kelamin' => 'jenis kelamin',
            'tempat_lahir' => 'tempat lahir',
            'tanggal_lahir' => 'tanggal lahir',
            'anak_ke' => 'anak ke',
            'jumlah_saudara' => 'jumlah saudara',
            'kode_wilayah' => 'desa/kelurahan',
            'kode_pos' => 'kode pos',
            'agama' => 'agama',
            'kewarganegaraan' => 'kewarganegaraan',
            'ayah_status' => 'keadaan ayah',
            'ibu_status' => 'keadaan ibu',
            'ayah_pendidikan' => 'pendidikan ayah',
            'ibu_pendidikan' => 'pendidikan ibu',
            'ayah_pekerjaan' => 'pekerjaan ayah',
            'ibu_pekerjaan' => 'pekerjaan ibu',
            'ayah_penghasilan' => 'penghasilan ayah',
            'ibu_penghasilan' => 'penghasilan ibu',
            'riwayat_belajar' => 'riwayat belajar',
            'ukuran_baju' => 'ukuran baju',
            'kebutuhan_khusus' => 'kebutuhan khusus',
            'disabilitas' => 'disabilitas',
            'yang_membiayai' => 'yang membiayai sekolah',
            'status_tempat_tinggal' => 'status tempat tinggal',
            'transportasi' => 'transportasi',
            'jarak_ke_sekolah' => 'jarak ke sekolah',
            'waktu_tempuh' => 'waktu tempuh',
            'lintang' => 'lintang',
            'bujur' => 'bujur',
            'nama_kepala_keluarga' => 'nama kepala keluarga',
            'nomor_kip' => 'nomor KIP',
            'nomor_kks' => 'nomor KKS',
            'nomor_pkh' => 'nomor PKH',
            'cita_cita' => 'cita-cita',
            'hobi' => 'hobi',
            'imunisasi' => 'imunisasi',
            'golongan_darah' => 'golongan darah',
            'saudara_tiri' => 'jumlah saudara tiri',
            'saudara_angkat' => 'jumlah saudara angkat',
            'ciri_khusus' => 'ciri-ciri khusus',
            'asal_ra_tk' => 'asal RA atau TK',
            'sekolah_lanjutan' => 'sekolah lanjutan',
            'no_ijazah' => 'nomor ijazah',
            'tanggal_ijazah' => 'tanggal ijazah',
            'ayah_kewarganegaraan' => 'kewarganegaraan ayah',
            'ibu_kewarganegaraan' => 'kewarganegaraan ibu',
            'ayah_domisili' => 'domisili ayah',
            'ibu_domisili' => 'domisili ibu',
            'wali_nama' => 'nama wali',
            'wali_nik' => 'NIK wali',
            'wali_tempat_lahir' => 'tempat lahir wali',
            'wali_tanggal_lahir' => 'tanggal lahir wali',
            'wali_pendidikan' => 'pendidikan wali',
            'wali_pekerjaan' => 'pekerjaan wali',
            'wali_penghasilan' => 'penghasilan wali',
            'wali_no_hp' => 'nomor HP wali',
        ];
    }

    /**
     * Membakukan isian mentah: teks dipangkas, teks kosong menjadi null, dan pekerjaan lainnya hanya
     * disimpan jika pekerjaannya Lainnya. Kebutuhan khusus dan disabilitas yang dikosongkan menjadi Tidak Ada,
     * dan daftar imunisasi dibersihkan dari yang kosong dan ganda. Hanya kolom isian murid yang dibawa.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function bakukan(array $data): array
    {
        $hasil = [];

        foreach (Murid::kolomIsian() as $kolom) {
            if (! array_key_exists($kolom, $data)) {
                continue;
            }

            $nilai = $data[$kolom];
            $nilai = is_string($nilai) ? trim($nilai) : $nilai;
            $hasil[$kolom] = $nilai === '' ? null : $nilai;
        }

        foreach (['kebutuhan_khusus' => KebutuhanKhusus::TidakAda, 'disabilitas' => Disabilitas::TidakAda] as $kolom => $bawaan) {
            if (array_key_exists($kolom, $hasil) && $hasil[$kolom] === null) {
                $hasil[$kolom] = $bawaan->value;
            }
        }

        if (array_key_exists('imunisasi', $hasil)) {
            $hasil['imunisasi'] = is_array($hasil['imunisasi'])
                ? (array_values(array_unique(array_filter($hasil['imunisasi'], fn (mixed $jenis): bool => filled($jenis)))) ?: null)
                : $hasil['imunisasi'];
        }

        foreach (['ayah', 'ibu'] as $orangTua) {
            if (array_key_exists("{$orangTua}_pekerjaan", $hasil) && $hasil["{$orangTua}_pekerjaan"] !== PekerjaanOrangTua::Lainnya->value) {
                $hasil["{$orangTua}_pekerjaan_lainnya"] = null;
            }
        }

        return $hasil;
    }

    /**
     * Mengosongkan isian wali jika ayah dan ibu tidak sama-sama meninggal atau tidak diketahui (alur 5). Dalam keadaan
     * itu wali dianggap orang tua yang masih hidup, sehingga tidak ada data wali tersendiri.
     *
     * @param  array<string, mixed>  $isian  isian murid utuh, termasuk ayah_status dan ibu_status
     * @return array<string, mixed>
     */
    public static function bersihkanWali(array $isian): array
    {
        if (! self::perluWali($isian)) {
            foreach (Murid::KOLOM_WALI as $kolom) {
                $isian[$kolom] = null;
            }
        }

        return $isian;
    }

    /**
     * Apakah wali tersendiri diperlukan: ayah dan ibu sama-sama Meninggal atau Tidak diketahui.
     *
     * @param  array<string, mixed>  $isian
     */
    public static function perluWali(array $isian): bool
    {
        foreach (['ayah', 'ibu'] as $orangTua) {
            $status = StatusOrangTua::tryFrom((string) ($isian["{$orangTua}_status"] ?? ''));

            if ($status === null || $status === StatusOrangTua::Hidup) {
                return false;
            }
        }

        return true;
    }

    /**
     * Aturan format yang dilewati jika nilainya sama dengan yang sudah tersimpan (data lama).
     *
     * @param  array<string, mixed>  $isian
     * @return list<mixed>
     */
    private static function formatHanyaJikaBerubah(?Murid $murid, array $isian, string $kolom, string $pola): array
    {
        $baru = $isian[$kolom] ?? null;
        $lama = $murid?->{$kolom};

        if ($murid !== null && (string) $lama === (string) $baru) {
            return ['nullable', 'string'];
        }

        return ['nullable', 'string', $pola];
    }

    /**
     * Aturan nilai tidak boleh dipakai murid lain. Pesannya menyebut murid yang sudah memakainya.
     */
    private static function tidakGanda(string $kolom, string $nama, ?Murid $murid): Closure
    {
        return function (string $atribut, mixed $nilai, Closure $gagal) use ($kolom, $nama, $murid): void {
            if ($nilai === null || $nilai === '') {
                return;
            }

            $pemakai = Murid::query()
                ->where($kolom, $nilai)
                ->when($murid !== null, fn ($kueri) => $kueri->whereKeyNot($murid?->id))
                ->value('nama_lengkap');

            if ($pemakai !== null) {
                $gagal("{$nama} {$nilai} sudah dipakai murid {$pemakai}.");
            }
        };
    }
}
