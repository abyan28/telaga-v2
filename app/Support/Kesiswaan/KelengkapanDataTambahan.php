<?php

namespace App\Support\Kesiswaan;

use App\Actions\Kesiswaan\AturanIsianMurid;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Models\Kesiswaan\Murid;

/**
 * Kelengkapan data tambahan untuk EMIS (alur 5, spec 4A.2). Isian wajib untuk dianggap lengkap: WAJIB, ditambah
 * kewarganegaraan dan domisili ayah dan ibu yang masih ada, dan semua data wali jika bagian wali muncul. Selebihnya
 * opsional. Kelengkapan ditandai di `murid.data_tambahan_lengkap_pada`: terisi saat semuanya terisi, dan dikosongkan lagi jika ada yang dikosongkan.
 * Kosong berarti banner pengingat tampil ke wali (spec 4A.3).
 */
class KelengkapanDataTambahan
{
    /** Isian wajib beserta namanya di pesan. Koordinat dihitung terisi hanya jika lintang dan bujur sama-sama ada. */
    public const WAJIB = [
        'yang_membiayai' => 'yang membiayai sekolah',
        'status_tempat_tinggal' => 'status tempat tinggal',
        'transportasi' => 'transportasi ke sekolah',
        'jarak_ke_sekolah' => 'jarak ke sekolah',
        'waktu_tempuh' => 'waktu tempuh',
        'koordinat' => 'koordinat rumah',
        'nama_kepala_keluarga' => 'nama kepala keluarga',
        'cita_cita' => 'cita-cita',
        'hobi' => 'hobi',
    ];

    /** Isian data wali, semuanya wajib jika bagian wali muncul. */
    public const WAJIB_WALI = [
        'wali_nama' => 'nama wali',
        'wali_nik' => 'NIK wali',
        'wali_tempat_lahir' => 'tempat lahir wali',
        'wali_tanggal_lahir' => 'tanggal lahir wali',
        'wali_pendidikan' => 'pendidikan wali',
        'wali_pekerjaan' => 'pekerjaan wali',
        'wali_penghasilan' => 'penghasilan wali',
        'wali_no_hp' => 'nomor HP wali',
    ];

    /**
     * Isian wajib yang berlaku untuk keadaan orang tua ini: kolom (atau `koordinat`) beserta namanya.
     *
     * @param  array<string, mixed>  $isian  isian murid, memuat ayah_status dan ibu_status berupa teks
     * @return array<string, string>
     */
    public static function wajib(array $isian): array
    {
        $wajib = self::WAJIB;

        foreach (['ayah', 'ibu'] as $orangTua) {
            if (self::orangTuaAda($isian["{$orangTua}_status"] ?? null)) {
                $wajib["{$orangTua}_kewarganegaraan"] = "kewarganegaraan {$orangTua}";
                $wajib["{$orangTua}_domisili"] = "domisili {$orangTua}";
            }
        }

        return AturanIsianMurid::perluWali($isian) ? $wajib + self::WAJIB_WALI : $wajib;
    }

    /**
     * Apakah orang tua dengan keadaan ini masih perlu diisi datanya. Keadaan yang belum diisi dianggap masih ada.
     */
    public static function orangTuaAda(mixed $status): bool
    {
        $status = $status instanceof StatusOrangTua ? $status : StatusOrangTua::tryFrom((string) $status);

        return $status === null || $status === StatusOrangTua::Hidup;
    }

    /**
     * Nama isian wajib yang masih kosong, berurutan seperti wajib(). Kosong berarti sudah lengkap.
     *
     * @return list<string>
     */
    public static function yangKosong(Murid $murid): array
    {
        $kosong = [];

        $isian = ['ayah_status' => $murid->ayah_status?->value, 'ibu_status' => $murid->ibu_status?->value];

        foreach (self::wajib($isian) as $kolom => $nama) {
            $terisi = $kolom === 'koordinat'
                ? filled($murid->lintang) && filled($murid->bujur)
                : filled($murid->{$kolom});

            if (! $terisi) {
                $kosong[] = $nama;
            }
        }

        return $kosong;
    }

    /**
     * Apakah semua isian wajib sudah terisi.
     */
    public static function lengkap(Murid $murid): bool
    {
        return self::yangKosong($murid) === [];
    }

    /**
     * Ringkasan murid untuk log: koordinat rumah adalah data sensitif (alur 5), jadi log hanya mencatat bahwa koordinat
     * terisi (`[tersimpan]`), tanpa nilainya.
     *
     * @param  array<string, mixed>  $ringkasan
     * @return array<string, mixed>
     */
    public static function tanpaKoordinat(array $ringkasan): array
    {
        foreach (['lintang', 'bujur'] as $kolom) {
            if (filled($ringkasan[$kolom] ?? null)) {
                $ringkasan[$kolom] = '[tersimpan]';
            }
        }

        return $ringkasan;
    }

    /**
     * Menyesuaikan `data_tambahan_lengkap_pada` dengan isian sekarang. Penanda yang sudah ada dipertahankan selama
     * data tetap lengkap. Mengembalikan true jika penandanya berubah.
     */
    public static function perbarui(Murid $murid): bool
    {
        $lengkap = self::lengkap($murid);

        if ($lengkap && $murid->data_tambahan_lengkap_pada === null) {
            $murid->forceFill(['data_tambahan_lengkap_pada' => now()])->save();

            return true;
        }

        if (! $lengkap && $murid->data_tambahan_lengkap_pada !== null) {
            $murid->forceFill(['data_tambahan_lengkap_pada' => null])->save();

            return true;
        }

        return false;
    }
}
