<?php

namespace App\Models;

use Database\Factories\PenggunaFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Akun login (DEC-028). Setiap akun wajib terkait tepat satu `orang` (BR-ID-002).
 *
 * @property int $id_pengguna
 * @property int $id_orang
 * @property string|null $email
 * @property string|null $username
 * @property string|null $no_hp
 * @property string $kata_sandi
 * @property string $status_akun
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $terakhir_login_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['id_orang', 'email', 'username', 'no_hp', 'password'])]
#[Hidden(['kata_sandi', 'remember_token'])]
class Pengguna extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<PenggunaFactory> */
    use HasFactory, Notifiable;

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_DITANGGUHKAN = 'ditangguhkan';

    public const STATUS_DINONAKTIFKAN = 'dinonaktifkan';

    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    protected $appends = ['name'];

    /** @var array<string, string>|null Peta kode izin => lingkup, dihitung sekali per instance (tidak disimpan lintas permintaan). */
    private ?array $petaIzin = null;

    /**
     * Kolom kata sandi di database bernama `kata_sandi`; Laravel dan Fortify tetap memakai `password`.
     */
    public function getAuthPasswordName(): string
    {
        return 'kata_sandi';
    }

    /**
     * @return Attribute<string|null, string>
     */
    protected function password(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->attributes['kata_sandi'] ?? null,
            set: fn (string $value) => ['kata_sandi' => Hash::isHashed($value) ? $value : Hash::make($value)],
        );
    }

    /**
     * @return Attribute<string, never>
     */
    protected function name(): Attribute
    {
        return Attribute::make(get: fn () => $this->orang->nama_lengkap ?? $this->email ?? $this->username ?? '');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terakhir_login_at' => 'datetime',
            'kata_sandi' => 'hashed',
        ];
    }

    /**
     * @return BelongsTo<Orang, $this>
     */
    public function orang(): BelongsTo
    {
        return $this->belongsTo(Orang::class, 'id_orang', 'id_orang');
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'pengguna_role', 'id_pengguna', 'id_role')
            ->withPivot(['id_pengguna_pemberi', 'diberikan_pada']);
    }

    public function aktif(): bool
    {
        return $this->status_akun === self::STATUS_AKTIF;
    }

    /**
     * @return list<string>
     */
    public function kodeRole(): array
    {
        return array_values($this->roles()->pluck('kode')->map(fn ($kode) => (string) $kode)->all());
    }

    public function punyaRole(string $kode): bool
    {
        return in_array($kode, $this->kodeRole(), true);
    }

    /**
     * Peta kode permission => lingkup terluas dari semua role. Akun tidak aktif tidak punya izin (BR-AUTH-014).
     *
     * @return array<string, string>
     */
    public function petaIzin(): array
    {
        if ($this->petaIzin !== null) {
            return $this->petaIzin;
        }

        if (! $this->aktif()) {
            return $this->petaIzin = [];
        }

        $baris = DB::table('pengguna_role')
            ->join('role_permission', 'role_permission.id_role', '=', 'pengguna_role.id_role')
            ->join('permission', 'permission.id_permission', '=', 'role_permission.id_permission')
            ->where('pengguna_role.id_pengguna', $this->getKey())
            ->get(['permission.kode as kode', 'role_permission.lingkup as lingkup']);

        $peta = [];
        foreach ($baris as $b) {
            $lama = $peta[$b->kode] ?? null;
            if ($lama === null || ($b->lingkup === 'semua')) {
                $peta[$b->kode] = $b->lingkup;
            } elseif ($lama !== 'semua' && $lama !== $b->lingkup) {
                // lingkup berbeda dari role berbeda: pakai yang lebih luas menurut urutan prioritas
                $peta[$b->kode] = $this->lebihLuas($lama, $b->lingkup);
            }
        }

        return $this->petaIzin = $peta;
    }

    private function lebihLuas(string $a, string $b): string
    {
        $urut = ['semua' => 5, 'kelas' => 4, 'anak' => 3, 'pendaftaran_sendiri' => 2, 'sendiri' => 1];

        return ($urut[$a] ?? 0) >= ($urut[$b] ?? 0) ? $a : $b;
    }

    public function punyaIzin(string $kode): bool
    {
        return array_key_exists($kode, $this->petaIzin());
    }

    public function lingkupIzin(string $kode): ?string
    {
        return $this->petaIzin()[$kode] ?? null;
    }

    /**
     * Buang cache izin pada instance ini setelah role diubah.
     */
    public function muatUlangIzin(): void
    {
        $this->petaIzin = null;
    }
}
