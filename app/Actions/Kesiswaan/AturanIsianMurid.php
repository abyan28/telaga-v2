<?php

namespace App\Actions\Kesiswaan;

use App\Enums\Kesiswaan\Agama;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\Kewarganegaraan;
use App\Enums\Kesiswaan\PekerjaanOrangTua;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Kesiswaan\PenghasilanOrangTua;
use App\Enums\Kesiswaan\RiwayatBelajar;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Kesiswaan\TingkatWilayah;
use App\Enums\Kesiswaan\UkuranBaju;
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
    /** Kolom bernomor dan format yang diperiksa hanya jika diisi atau diubah. */
    private const FORMAT = [
        'nik' => ['regex:/^[0-9]{16}$/', 'NIK harus 16 angka.'],
        'no_kk' => ['regex:/^[0-9]{16}$/', 'Nomor KK harus 16 angka.'],
        'nisn' => ['regex:/^[0-9]{10}$/', 'NISN harus 10 angka.'],
        'ayah_nik' => ['regex:/^[0-9]{16}$/', 'NIK ayah harus 16 angka.'],
        'ibu_nik' => ['regex:/^[0-9]{16}$/', 'NIK ibu harus 16 angka.'],
        'ayah_no_hp' => ['regex:/^[0-9]{9,14}$/', 'Nomor HP ayah hanya boleh berisi angka, sepanjang 9 sampai 14 digit.'],
        'ibu_no_hp' => ['regex:/^[0-9]{9,14}$/', 'Nomor HP ibu hanya boleh berisi angka, sepanjang 9 sampai 14 digit.'],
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
            ];
        }

        foreach (self::FORMAT as $kolom => [$pola]) {
            $aturan[$kolom] = self::formatHanyaJikaBerubah($murid, $isian, $kolom, $pola);
        }

        $aturan['nik'][] = self::tidakGanda('nik', 'NIK', $murid);
        $aturan['nisn'][] = self::tidakGanda('nisn', 'NISN', $murid);
        $aturan['nis'] = ['nullable', 'string', 'max:20', self::tidakGanda('nis', 'NIS', $murid)];

        return $aturan;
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
        ];
    }

    /**
     * Membakukan isian mentah: teks dipangkas, teks kosong menjadi null, dan pekerjaan lainnya hanya
     * disimpan jika pekerjaannya Lainnya. Hanya kolom biodata yang dibawa.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function bakukan(array $data): array
    {
        $hasil = [];

        foreach (Murid::KOLOM_BIODATA as $kolom) {
            if (! array_key_exists($kolom, $data)) {
                continue;
            }

            $nilai = $data[$kolom];
            $nilai = is_string($nilai) ? trim($nilai) : $nilai;
            $hasil[$kolom] = $nilai === '' ? null : $nilai;
        }

        foreach (['ayah', 'ibu'] as $orangTua) {
            if (array_key_exists("{$orangTua}_pekerjaan", $hasil) && $hasil["{$orangTua}_pekerjaan"] !== PekerjaanOrangTua::Lainnya->value) {
                $hasil["{$orangTua}_pekerjaan_lainnya"] = null;
            }
        }

        return $hasil;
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
