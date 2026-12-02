<?php

namespace App\Models\Sistem;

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
     * Menentukan siapa yang boleh membuka panel staf: akun yang aktif.
     * Pemeriksaan peran staf ditambahkan di Task 1.1, setelah peran dan izin ada,
     * agar akun wali tidak ikut masuk ke panel staf.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->status === self::STATUS_AKTIF;
    }
}
