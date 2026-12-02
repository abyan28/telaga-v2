<?php

namespace App\Models\Sistem;

use App\Enums\Sistem\Izin;
use App\Enums\Sistem\PeranBawaan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Peran yang dipegang akun. Peran bawaan punya `kode`, peran buatan Admin tidak.
 *
 * @property int $id
 * @property PeranBawaan|null $kode
 * @property string $nama
 * @property bool $dikunci
 */
#[Table('peran')]
#[Fillable(['kode', 'nama', 'dikunci'])]
class Peran extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kode' => PeranBawaan::class,
            'dikunci' => 'boolean',
        ];
    }

    /**
     * Akun yang memegang peran ini.
     *
     * @return BelongsToMany<Akun, $this>
     */
    public function akun(): BelongsToMany
    {
        return $this->belongsToMany(Akun::class, 'akun_peran', 'peran_id', 'akun_id');
    }

    /**
     * Ada akun aktif lain (selain $akun) yang memegang peran ini. Dipakai untuk menjaga agar
     * minimal satu akun aktif tetap memegang peran Admin (alur 1).
     */
    public function adaAkunAktifSelain(Akun $akun): bool
    {
        return $this->akun()
            ->where('akun.status', Akun::STATUS_AKTIF)
            ->whereKeyNot($akun->id)
            ->exists();
    }

    /**
     * Baris izin peran ini di tabel peran_izin.
     *
     * @return HasMany<PeranIzin, $this>
     */
    public function barisIzin(): HasMany
    {
        return $this->hasMany(PeranIzin::class, 'peran_id');
    }

    /**
     * Izin yang dipegang peran ini. Kode yang sudah tidak ada di enum Izin diabaikan.
     * Peran yang dikunci tidak membaca tabel: Admin memegang semua izin lewat
     * pemeriksaan di Akun, dan Wali tidak memakai izin staf.
     *
     * @return list<Izin>
     */
    public function daftarIzin(): array
    {
        if ($this->dikunci) {
            return [];
        }

        return $this->barisIzin
            ->map(fn (PeranIzin $baris) => Izin::tryFrom($baris->izin))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Mencari peran bawaan dari kodenya.
     */
    public static function bawaan(PeranBawaan $kode): self
    {
        return self::query()->where('kode', $kode->value)->firstOrFail();
    }

    /**
     * Peran Admin bawaan: selalu memegang semua izin.
     */
    public function adalahAdmin(): bool
    {
        return $this->kode === PeranBawaan::Admin;
    }

    /**
     * Peran Wali bawaan: diberikan otomatis oleh sistem.
     */
    public function adalahWali(): bool
    {
        return $this->kode === PeranBawaan::Wali;
    }
}
