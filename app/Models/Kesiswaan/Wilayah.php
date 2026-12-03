<?php

namespace App\Models\Kesiswaan;

use App\Enums\Kesiswaan\TingkatWilayah;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Satu wilayah administrasi resmi (Kepmendagri): provinsi, kabupaten/kota, kecamatan, atau desa/kelurahan.
 * Data acuan dari luar: dimuat dari berkas data lewat MuatWilayah, tidak diubah dari dalam aplikasi.
 *
 * @property string $kode
 * @property string|null $kode_induk
 * @property string $nama
 * @property TingkatWilayah $tingkat
 * @property string|null $kode_pos
 * @property bool $aktif
 */
#[Table('wilayah', key: 'kode', keyType: 'string', incrementing: false, timestamps: false)]
#[Fillable(['kode', 'kode_induk', 'nama', 'tingkat', 'kode_pos', 'aktif'])]
class Wilayah extends Model
{
    /** Kata cari yang lebih pendek dari ini ditolak, agar kueri tidak menyapu semua desa. */
    public const MIN_HURUF_CARI = 2;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tingkat' => TingkatWilayah::class, 'aktif' => 'boolean'];
    }

    /**
     * Hanya wilayah yang masih ada di data terbaru.
     *
     * @param  Builder<Wilayah>  $kueri
     * @return Builder<Wilayah>
     */
    public function scopeAktif(Builder $kueri): Builder
    {
        return $kueri->where('aktif', true);
    }

    /**
     * Wilayah pada satu tingkat.
     *
     * @param  Builder<Wilayah>  $kueri
     * @return Builder<Wilayah>
     */
    public function scopeTingkat(Builder $kueri, TingkatWilayah $tingkat): Builder
    {
        return $kueri->where('tingkat', $tingkat->value);
    }

    /**
     * Wilayah yang induknya satu kode tertentu (misalnya semua kecamatan di satu kabupaten).
     *
     * @param  Builder<Wilayah>  $kueri
     * @return Builder<Wilayah>
     */
    public function scopeDariInduk(Builder $kueri, string $kodeInduk): Builder
    {
        return $kueri->where('kode_induk', $kodeInduk);
    }

    /**
     * Pilihan kode => nama untuk satu tingkat, dari induk tertentu bila diberikan. Hanya yang aktif.
     *
     * @return array<string, string>
     */
    public static function pilihan(TingkatWilayah $tingkat, ?string $kodeInduk = null): array
    {
        if ($tingkat !== TingkatWilayah::Provinsi && $kodeInduk === null) {
            return [];
        }

        return self::query()
            ->aktif()
            ->tingkat($tingkat)
            ->when($kodeInduk !== null, fn (Builder $kueri) => $kueri->dariInduk((string) $kodeInduk))
            ->orderBy('nama')
            ->pluck('nama', 'kode')
            ->all();
    }

    /**
     * Kabupaten/kota dengan nama lengkapnya (misalnya "Kab. Bekasi, Jawa Barat"), untuk pilihan wilayah sekolah.
     *
     * @return array<string, string>
     */
    public static function pilihanKabupatenLengkap(?string $kata = null, int $batas = 50): array
    {
        return self::cariLengkap(TingkatWilayah::Kabupaten, $kata, null, $batas);
    }

    /**
     * Desa/kelurahan yang namanya memuat kata cari, sebagai kode => nama lengkap. Dibatasi pada wilayah
     * $dalam (kode provinsi, kabupaten/kota, atau kecamatan) bila diberikan. Kata di bawah MIN_HURUF_CARI menghasilkan daftar kosong.
     *
     * @return array<string, string>
     */
    public static function cariDesa(string $kata, ?string $dalam = null, int $batas = 50): array
    {
        return self::cariLengkap(TingkatWilayah::Desa, $kata, $dalam, $batas);
    }

    /**
     * Pencarian satu tingkat dengan nama lengkap dirakit dari satu kueri yang menggabung induknya.
     *
     * @return array<string, string>
     */
    private static function cariLengkap(TingkatWilayah $tingkat, ?string $kata, ?string $dalam, int $batas): array
    {
        $kata = trim((string) $kata);

        if ($kata !== '' && mb_strlen($kata) < self::MIN_HURUF_CARI) {
            return [];
        }

        if ($kata === '' && $tingkat === TingkatWilayah::Desa) {
            return [];
        }

        $baris = DB::table('wilayah as w')
            ->leftJoin('wilayah as kec', 'kec.kode', '=', DB::raw("IF(w.tingkat = 'desa', LEFT(w.kode, 8), NULL)"))
            ->leftJoin('wilayah as kab', 'kab.kode', '=', DB::raw("IF(w.tingkat IN ('desa', 'kecamatan'), LEFT(w.kode, 5), NULL)"))
            ->leftJoin('wilayah as prov', 'prov.kode', '=', DB::raw("IF(w.tingkat <> 'provinsi', LEFT(w.kode, 2), NULL)"))
            ->where('w.aktif', true)
            ->where('w.tingkat', $tingkat->value)
            ->when($kata !== '', fn ($kueri) => $kueri->where('w.nama', 'like', '%'.addcslashes($kata, '%_\\').'%'))
            ->when($dalam !== null && $dalam !== '', fn ($kueri) => $kueri->where('w.kode', 'like', addcslashes($dalam, '%_\\').'%'))
            ->orderBy('w.nama')
            ->orderBy('w.kode')
            ->limit($batas)
            ->get(['w.kode', 'w.nama', 'kec.nama as kecamatan', 'kab.nama as kabupaten', 'prov.nama as provinsi']);

        $hasil = [];

        foreach ($baris as $satu) {
            $hasil[$satu->kode] = self::rakitNama($tingkat, $satu->nama, $satu->kecamatan, $satu->kabupaten, $satu->provinsi);
        }

        return $hasil;
    }

    /**
     * Nama lengkap wilayah ini, misalnya "Sukamaju, Kec. Cibitung, Kab. Bekasi, Jawa Barat".
     */
    public function namaLengkap(): string
    {
        return self::namaLengkapDari($this->kode) ?? $this->nama;
    }

    /**
     * Nama lengkap dari kode wilayah (aktif atau tidak aktif, supaya alamat lama tetap terbaca), atau null bila kode tidak dikenal.
     */
    public static function namaLengkapDari(?string $kode): ?string
    {
        $tingkat = $kode === null ? null : TingkatWilayah::dariKode($kode);

        if ($kode === null || $tingkat === null) {
            return null;
        }

        $kodeInduk = array_filter([
            'desa' => $tingkat === TingkatWilayah::Desa ? $kode : null,
            'kecamatan' => in_array($tingkat, [TingkatWilayah::Desa, TingkatWilayah::Kecamatan], true) ? substr($kode, 0, 8) : null,
            'kabupaten' => $tingkat !== TingkatWilayah::Provinsi ? substr($kode, 0, 5) : null,
            'provinsi' => substr($kode, 0, 2),
        ]);

        $nama = self::query()->whereIn('kode', array_values(array_unique($kodeInduk)))->pluck('nama', 'kode');

        if (! $nama->has($kode)) {
            return null;
        }

        return self::rakitNama(
            $tingkat,
            $nama[$kode],
            $tingkat === TingkatWilayah::Desa ? $nama[substr($kode, 0, 8)] ?? null : null,
            $tingkat === TingkatWilayah::Desa || $tingkat === TingkatWilayah::Kecamatan ? $nama[substr($kode, 0, 5)] ?? null : null,
            $tingkat === TingkatWilayah::Provinsi ? null : $nama[substr($kode, 0, 2)] ?? null,
        );
    }

    /**
     * Merakit nama lengkap dari nama tiap tingkat. "Kabupaten" disingkat "Kab.", "Kota" tetap.
     * Untuk kabupaten/kota, $kabupaten kosong karena namanya sendiri.
     */
    private static function rakitNama(TingkatWilayah $tingkat, string $nama, ?string $kecamatan, ?string $kabupaten, ?string $provinsi): string
    {
        $bagian = match ($tingkat) {
            TingkatWilayah::Desa => [$nama, $kecamatan ? "Kec. {$kecamatan}" : null, self::singkatKabupaten($kabupaten), $provinsi],
            TingkatWilayah::Kecamatan => ["Kec. {$nama}", self::singkatKabupaten($kabupaten), $provinsi],
            TingkatWilayah::Kabupaten => [self::singkatKabupaten($nama), $provinsi],
            TingkatWilayah::Provinsi => [$nama],
        };

        return implode(', ', array_filter($bagian, fn (?string $isi): bool => $isi !== null && $isi !== ''));
    }

    /**
     * "Kabupaten Bekasi" menjadi "Kab. Bekasi". Nama lain (misalnya "Kota Bekasi") tidak diubah.
     */
    private static function singkatKabupaten(?string $nama): ?string
    {
        if ($nama === null) {
            return null;
        }

        return str_starts_with($nama, 'Kabupaten ') ? 'Kab. '.substr($nama, strlen('Kabupaten ')) : $nama;
    }

    /**
     * Kode provinsi, kabupaten/kota, dan kecamatan dari awalan kode desa (atau tingkat lain), tanpa kueri.
     *
     * @return array{provinsi: string|null, kabupaten: string|null, kecamatan: string|null}
     */
    public static function indukDari(?string $kode): array
    {
        $tingkat = $kode === null ? null : TingkatWilayah::dariKode($kode);

        return [
            'provinsi' => $kode !== null && $tingkat !== null ? substr($kode, 0, 2) : null,
            'kabupaten' => $kode !== null && $tingkat !== null && strlen($kode) >= 5 ? substr($kode, 0, 5) : null,
            'kecamatan' => $kode !== null && $tingkat !== null && strlen($kode) >= 8 ? substr($kode, 0, 8) : null,
        ];
    }
}
