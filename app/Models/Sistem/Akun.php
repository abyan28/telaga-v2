<?php

namespace App\Models\Sistem;

use App\Enums\Sistem\Izin;
use App\Enums\Sistem\LingkupData;
use Database\Factories\Sistem\AkunFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Semua pengguna sistem: Admin, guru dan staf, wali, dan calon wali.
 * Akun tidak pernah dihapus, hanya diubah statusnya (docs/database.md).
 */
#[Table('akun')]
#[UseFactory(AkunFactory::class)]
#[Fillable([
    'nama', 'email', 'username', 'no_hp', 'password', 'status', 'nip', 'jabatan', 'wajib_absen',
])]
#[Hidden(['password', 'remember_token'])]
class Akun extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<AkunFactory> */
    use HasFactory, Notifiable;

    public const STATUS_BELUM_AKTIF = 'belum_aktif';

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    /**
     * Kode izin akun yang sudah dibaca, lihat kumpulanIzin().
     *
     * @var array<string, true>|null
     */
    private ?array $kumpulanIzin = null;

    /**
     * Pengubah tipe kolom: kata sandi otomatis di-hash, tanggal menjadi Carbon.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'wajib_absen' => 'boolean',
            'dinonaktifkan_pada' => 'datetime',
            'tanggal_calon_nonaktif' => 'date',
            'terakhir_login_pada' => 'datetime',
        ];
    }

    /**
     * Email selalu disimpan dalam huruf kecil dan tanpa spasi di tepi,
     * agar pencocokan login dan pengecekan ganda konsisten.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $nilai) => $nilai === null ? null : mb_strtolower(trim($nilai)),
        );
    }

    /**
     * Nama yang tampil di menu pengguna Filament (kolom `nama`, bukan `name`).
     */
    public function getFilamentName(): string
    {
        return $this->nama;
    }

    /**
     * Panel staf hanya untuk akun aktif yang memegang peran selain Wali.
     * Akun wali dan calon wali memakai portal.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->status === self::STATUS_AKTIF && $this->punyaPeranStaf();
    }

    /**
     * Peran yang dipegang akun ini.
     *
     * @return BelongsToMany<Peran, $this>
     */
    public function peran(): BelongsToMany
    {
        return $this->belongsToMany(Peran::class, 'akun_peran', 'akun_id', 'peran_id');
    }

    /**
     * Memeriksa izin akun. Admin selalu boleh, selain itu gabungan izin semua perannya.
     * Pemeriksaan ini tidak melihat status akun, karena akun yang tidak aktif
     * sudah ditolak saat login dan setiap permintaan.
     */
    public function punyaIzin(Izin $izin): bool
    {
        return $this->adalahAdmin() || isset($this->kumpulanIzin()[$izin->value]);
    }

    /**
     * Menentukan jangkauan data untuk satu tindakan yang punya izin lingkup kelas.
     * Jika akun memegang izin semua kelas untuk tindakan yang sama, itu yang berlaku.
     * Hasil null berarti akun tidak boleh melakukan tindakan itu sama sekali.
     */
    public function lingkupIzin(Izin $izin): ?LingkupData
    {
        $izinSemua = $izin->lingkupKelas() ? $izin->izinSemuaKelas() : $izin;

        if ($izinSemua !== null && $this->punyaIzin($izinSemua)) {
            return LingkupData::Semua;
        }

        if ($izin->lingkupKelas() && $this->punyaIzin($izin)) {
            return LingkupData::Kelas;
        }

        return null;
    }

    /**
     * Akun memegang peran Admin bawaan.
     */
    public function adalahAdmin(): bool
    {
        return $this->peran->contains(fn (Peran $peran) => $peran->adalahAdmin());
    }

    /**
     * Akun memegang peran Wali bawaan.
     */
    public function adalahWali(): bool
    {
        return $this->peran->contains(fn (Peran $peran) => $peran->adalahWali());
    }

    /**
     * Akun memegang setidaknya satu peran selain Wali, sehingga boleh membuka panel staf.
     */
    public function punyaPeranStaf(): bool
    {
        return $this->peran->contains(fn (Peran $peran) => ! $peran->adalahWali());
    }

    /**
     * Melupakan peran dan izin yang sudah dibaca, setelah peran akun diubah.
     */
    public function lupakanIzin(): void
    {
        $this->unsetRelation('peran');
        $this->kumpulanIzin = null;
    }

    /**
     * Kode izin dari semua peran akun, dibaca sekali per objek akun
     * agar pemeriksaan izin berulang dalam satu permintaan tidak menambah query.
     *
     * @return array<string, true>
     */
    private function kumpulanIzin(): array
    {
        if ($this->kumpulanIzin === null) {
            $this->loadMissing('peran.barisIzin');
            $this->kumpulanIzin = [];

            foreach ($this->peran as $peran) {
                foreach ($peran->daftarIzin() as $izin) {
                    $this->kumpulanIzin[$izin->value] = true;
                }
            }
        }

        return $this->kumpulanIzin;
    }
}
