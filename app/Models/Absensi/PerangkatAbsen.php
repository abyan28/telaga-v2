<?php

namespace App\Models\Absensi;

use App\Enums\Sistem\Izin;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Akun perangkat yang dipakai HP absensi kartu NFC (alur 10, db perangkat_absen). Akun ini bukan milik pegawai
 * dan terikat ke satu titik lokasi.
 *
 * @property int $id
 * @property string $nama
 * @property int $akun_id
 * @property int $titik_absen_id
 * @property bool $aktif
 * @property-read Akun $akun
 * @property-read TitikAbsen $titik
 */
#[Table('perangkat_absen')]
#[Fillable(['nama', 'akun_id', 'titik_absen_id', 'aktif'])]
class PerangkatAbsen extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    /**
     * Akun yang dipakai HP absensi.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }

    /**
     * Titik lokasi tempat HP berada.
     *
     * @return BelongsTo<TitikAbsen, $this>
     */
    public function titik(): BelongsTo
    {
        return $this->belongsTo(TitikAbsen::class, 'titik_absen_id');
    }

    /**
     * Hanya perangkat yang aktif.
     *
     * @param  Builder<PerangkatAbsen>  $query
     * @return Builder<PerangkatAbsen>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Apakah daftar peran ini memuat izin selain layar absen kartu, atau peran Admin (yang memegang semua izin), atau
     * tidak memuat izin layar absen kartu sama sekali. Akun perangkat hanya boleh berperan yang lolos syarat ini.
     *
     * @param  iterable<Peran>  $daftarPeran
     */
    public static function izinMelebihiLayarKartu(iterable $daftarPeran): bool
    {
        $izin = [];

        foreach ($daftarPeran as $peran) {
            if ($peran->adalahAdmin() || $peran->adalahWali()) {
                return true;
            }

            foreach ($peran->daftarIzin() as $satu) {
                $izin[$satu->value] = true;
            }
        }

        return array_keys($izin) !== [Izin::AbsensiPegawaiLayarKartu->value];
    }

    /**
     * Perangkat yang sah dipakai akun ini untuk menempelkan kartu: akun aktif yang berizin layar absen kartu dan
     * terdaftar sebagai perangkat aktif dengan titik lokasi yang aktif. Izin saja tidak cukup, karena Admin
     * memegang semua izin (alur 10). Syarat ini dipakai Action dan halaman layar supaya sama di semua tempat.
     */
    public static function untukAkun(?Akun $akun): ?self
    {
        if ($akun === null || $akun->status !== Akun::STATUS_AKTIF || ! $akun->punyaIzin(Izin::AbsensiPegawaiLayarKartu)) {
            return null;
        }

        $perangkat = self::query()->with('titik')->aktif()->where('akun_id', $akun->id)->first();

        return $perangkat !== null && $perangkat->titik->aktif ? $perangkat : null;
    }
}
