<?php

namespace App\Actions\Ppdb;

use App\Actions\Kesiswaan\AturanIsianMurid;
use App\Enums\Kesiswaan\PekerjaanOrangTua;
use App\Enums\Kesiswaan\RiwayatBelajar;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Models\Kesiswaan\Murid;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;

/**
 * Aturan isian formulir PPDB, dipakai formulir calon wali dan formulir yang diisi Operator (arsi 2). Format isian
 * diambil dari biodata murid (AturanIsianMurid) tanpa pemeriksaan NIK ganda, karena NIK ganda pada PPDB hanya
 * peringatan (alur 5). Draf cukup berisi nama lengkap anak. Isian wajib saat dikirim mengikuti semua baris
 * formulir kertas, ditambah NIK anak (keputusan pemilik projek 2026-12-04, spec 4.2).
 */
class AturanFormulirPpdb
{
    /** Kolom yang disimpan di kolom tabel `pendaftaran`, bukan di `data_formulir`. */
    public const KOLOM_INTI = ['nama_lengkap', 'nik', 'jenis_kelamin', 'tanggal_lahir'];

    /** Isian wali di formulir, hanya dipakai jika ayah dan ibu sama-sama tidak ada (Task 12.24). */
    public const KOLOM_WALI = ['wali_nama', 'wali_no_hp'];

    /** Isian biodata murid yang tidak diisi di formulir PPDB. NIS dibuat saat diterima, foto anak adalah dokumen. */
    private const BUKAN_ISIAN = ['nis', 'nisn', 'foto'];

    /** Isian anak dan keterangan lain yang wajib saat dikirim. */
    private const WAJIB_ANAK = [
        'nama_lengkap', 'nama_panggilan', 'nik', 'jenis_kelamin', 'agama', 'tempat_lahir', 'tanggal_lahir', 'anak_ke',
        'jumlah_saudara', 'kewarganegaraan', 'bahasa_sehari_hari', 'no_kk', 'alamat_jalan', 'alamat_rt', 'alamat_rw',
        'kode_wilayah', 'sudah_mengaji', 'riwayat_belajar', 'ukuran_baju',
    ];

    /** Isian ayah atau ibu yang wajib jika masih hidup (tanpa awalan ayah_ atau ibu_). */
    private const WAJIB_ORANG_TUA = ['nama', 'nik', 'tempat_lahir', 'tanggal_lahir', 'agama', 'pendidikan', 'pekerjaan', 'penghasilan', 'no_hp'];

    /**
     * Isian yang baru diwajibkan (Task 12.5). Formulir lama yang sudah dikirim tanpa isian ini tetap dapat dibetulkan.
     */
    private const WAJIB_BARU = ['no_kk', 'alamat_rt', 'alamat_rw', 'ayah_nik', 'ibu_nik', 'tempat_mengaji', 'metode_mengaji', 'jilid_mengaji', 'tempat_belajar', 'wali_nama', 'wali_no_hp'];

    /**
     * Semua nama isian formulir PPDB, sama dengan nama kolom `murid`.
     *
     * @return list<string>
     */
    public static function kolom(): array
    {
        return [...array_values(array_diff(Murid::KOLOM_BIODATA, self::BUKAN_ISIAN)), ...self::KOLOM_WALI];
    }

    /**
     * Aturan format semua isian. Hanya nama lengkap yang wajib, sehingga dapat dipakai untuk menyimpan draf.
     *
     * @param  array<string, mixed>  $isian
     * @return array<string, list<mixed>>
     */
    public static function aturan(array $isian): array
    {
        $aturan = array_intersect_key(AturanIsianMurid::aturan(null, $isian), array_flip(self::kolom()));
        $aturan['nik'] = ['nullable', 'string', 'regex:/^[0-9]{16}$/'];

        // Biodata murid mewajibkan jenis kelamin, sedangkan draf PPDB hanya mewajibkan nama lengkap.
        $aturan['jenis_kelamin'] = ['nullable', ...self::tanpa($aturan['jenis_kelamin'], 'required')];

        return $aturan;
    }

    /**
     * Aturan saat formulir dikirim: aturan format ditambah isian wajib.
     *
     * @param  array<string, mixed>  $isian
     * @return array<string, list<mixed>>
     */
    public static function aturanKirim(array $isian): array
    {
        $aturan = self::aturan($isian);

        foreach (self::wajibSaatDikirim($isian) as $kolom) {
            $aturan[$kolom] = ['required', ...self::tanpa($aturan[$kolom], 'nullable')];
        }

        return $aturan;
    }

    /**
     * Aturan saat isian yang sudah dikirim dibetulkan: sama dengan saat dikirim, kecuali isian yang baru diwajibkan
     * dan memang belum pernah terisi.
     *
     * @param  array<string, mixed>  $isian
     * @param  array<string, mixed>  $tersimpan
     * @return array<string, list<mixed>>
     */
    public static function aturanBetulkan(array $isian, array $tersimpan): array
    {
        $aturan = self::aturanKirim($isian);
        $format = self::aturan($isian);

        foreach (self::WAJIB_BARU as $kolom) {
            if (blank($tersimpan[$kolom] ?? null)) {
                $aturan[$kolom] = $format[$kolom];
            }
        }

        return $aturan;
    }

    /**
     * Daftar aturan tanpa satu aturan teks. Aturan berupa objek dibandingkan apa adanya, tidak diubah menjadi teks.
     *
     * @param  list<mixed>  $aturan
     * @return list<mixed>
     */
    private static function tanpa(array $aturan, string $buang): array
    {
        return array_values(array_filter($aturan, fn (mixed $satu): bool => $satu !== $buang));
    }

    /**
     * Isian yang wajib saat dikirim. Ayah atau ibu yang meninggal cukup keadaan dan namanya, yang tidak diketahui cukup
     * keadaannya. Pekerjaan lainnya wajib jika pekerjaannya Lainnya. Rincian mengaji wajib jika sudah mengaji, dan nama
     * PAUD atau tempat les wajib jika pernah belajar di sana. Alamat orang tua yang kosong berarti sama dengan alamat anak.
     *
     * @param  array<string, mixed>  $isian
     * @return list<string>
     */
    public static function wajibSaatDikirim(array $isian): array
    {
        $wajib = self::WAJIB_ANAK;

        if (filter_var($isian['sudah_mengaji'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            array_push($wajib, 'tempat_mengaji', 'metode_mengaji', 'jilid_mengaji');
        }

        if (in_array($isian['riwayat_belajar'] ?? null, [RiwayatBelajar::Paud->value, RiwayatBelajar::Les->value], true)) {
            $wajib[] = 'tempat_belajar';
        }

        foreach (['ayah', 'ibu'] as $orangTua) {
            $wajib[] = "{$orangTua}_status";
            $status = StatusOrangTua::tryFrom((string) ($isian["{$orangTua}_status"] ?? ''));

            if ($status === StatusOrangTua::Meninggal) {
                $wajib[] = "{$orangTua}_nama";
            }

            if ($status === StatusOrangTua::Hidup) {
                foreach (self::WAJIB_ORANG_TUA as $kolom) {
                    $wajib[] = "{$orangTua}_{$kolom}";
                }

                if (($isian["{$orangTua}_pekerjaan"] ?? null) === PekerjaanOrangTua::Lainnya->value) {
                    $wajib[] = "{$orangTua}_pekerjaan_lainnya";
                }
            }
        }

        if (AturanIsianMurid::perluWali($isian)) {
            array_push($wajib, ...self::KOLOM_WALI);
        }

        return $wajib;
    }

    /**
     * Pesan khusus, sama dengan biodata murid.
     *
     * @return array<string, string>
     */
    public static function pesan(): array
    {
        return ['jenis_kelamin.required' => 'Pilih jenis kelamin.', 'nama_lengkap.required' => 'Nama lengkap anak wajib diisi.']
            + AturanIsianMurid::pesan();
    }

    /**
     * Nama isian di pesan kesalahan, lengkap untuk semua isian formulir.
     *
     * @return array<string, string>
     */
    public static function namaIsian(): array
    {
        $nama = [
            'nik' => 'NIK anak',
            'no_kk' => 'Nomor KK',
            'bahasa_sehari_hari' => 'bahasa sehari-hari',
            'riwayat_penyakit' => 'kelainan jasmani atau penyakit',
            'alamat_jalan' => 'alamat',
            'alamat_rt' => 'RT',
            'alamat_rw' => 'RW',
            'sudah_mengaji' => 'sudah mengaji',
            'tempat_mengaji' => 'tempat mengaji',
            'metode_mengaji' => 'metode mengaji',
            'jilid_mengaji' => 'jilid',
            'tempat_belajar' => 'tempat belajar',
        ];

        foreach (['ayah', 'ibu'] as $orangTua) {
            $nama += [
                "{$orangTua}_nama" => "nama {$orangTua}",
                "{$orangTua}_nik" => "NIK {$orangTua}",
                "{$orangTua}_tempat_lahir" => "tempat lahir {$orangTua}",
                "{$orangTua}_tanggal_lahir" => "tanggal lahir {$orangTua}",
                "{$orangTua}_agama" => "agama {$orangTua}",
                "{$orangTua}_pekerjaan_lainnya" => "pekerjaan {$orangTua} lainnya",
                "{$orangTua}_alamat" => "alamat {$orangTua}",
                "{$orangTua}_no_hp" => "nomor HP {$orangTua}",
            ];
        }

        return $nama + AturanIsianMurid::namaIsian();
    }

    /**
     * Membakukan isian mentah seperti biodata murid, hanya untuk kolom formulir PPDB.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function bakukan(array $data): array
    {
        // Isian wali dikosongkan jika ayah atau ibu ternyata masih ada.
        return array_intersect_key(AturanIsianMurid::bersihkanWali(AturanIsianMurid::bakukan($data)), array_flip(self::kolom()));
    }

    /**
     * Seluruh isian satu pendaftaran: kolom inti dan `data_formulir`, dengan tanggal sebagai Y-m-d.
     *
     * @return array<string, mixed>
     */
    public static function isianDari(Pendaftaran $pendaftaran): array
    {
        return array_merge($pendaftaran->data_formulir ?? [], [
            'nama_lengkap' => $pendaftaran->nama_lengkap,
            'nik' => $pendaftaran->nik,
            'jenis_kelamin' => $pendaftaran->jenis_kelamin,
            'tanggal_lahir' => $pendaftaran->tanggal_lahir?->toDateString(),
        ]);
    }

    /**
     * Isian awal formulir adik: data ayah, ibu, dan alamat dari anak terbaru yang tertaut ke akun (db pendaftaran).
     * Kosong jika akun belum punya anak tertaut.
     *
     * @return array<string, mixed>
     */
    public static function isianAwalDariKakak(Akun $akun): array
    {
        $kakak = $akun->anak()->latest('murid.id')->first();

        if ($kakak === null) {
            return [];
        }

        $kolom = ['alamat_jalan', 'alamat_rt', 'alamat_rw', 'kode_wilayah', 'kode_pos', 'no_kk'];

        foreach (self::kolom() as $nama) {
            if (str_starts_with($nama, 'ayah_') || str_starts_with($nama, 'ibu_')) {
                $kolom[] = $nama;
            }
        }

        return array_intersect_key($kakak->ringkasan(), array_flip($kolom));
    }
}
