<?php

namespace App\Models\Sistem;

use App\Actions\Sistem\UsernameAkun;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\LingkupData;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Absensi\PerangkatAbsen;
use App\Models\Concerns\RapikanHurufKapital;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Notifications\Sistem\TautanAturUlangKataSandi;
use Carbon\Carbon;
use Database\Factories\Sistem\AkunFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Semua pengguna sistem: Admin, guru dan staf, wali, dan calon wali.
 * Akun tidak pernah dihapus, hanya diubah statusnya (docs/database.md).
 *
 * @property Carbon|null $tanggal_calon_nonaktif
 * @property Carbon|null $wajib_absen_sejak
 * @property Carbon|null $dinonaktifkan_pada
 * @property Carbon|null $terakhir_login_pada
 */
#[Table('akun')]
#[UseFactory(AkunFactory::class)]
#[Fillable([
    'nama', 'email', 'username', 'password', 'status', 'wajib_absen',
])]
#[Hidden(['password', 'remember_token'])]
class Akun extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<AkunFactory> */
    use HasFactory, Notifiable;

    use RapikanHurufKapital;

    public const STATUS_BELUM_AKTIF = 'belum_aktif';

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    /** Urutan status di tab dan saat kolom Status diurutkan (docs/ui-ux.md bagian 2). */
    public const URUTAN_STATUS = [self::STATUS_AKTIF, self::STATUS_BELUM_AKTIF, self::STATUS_NONAKTIF];

    /** Nonaktif karena syarat otomatis wali terpenuhi: dapat diaktifkan kembali lewat email. */
    public const NONAKTIF_OTOMATIS = 'otomatis';

    /** Nonaktif karena dinonaktifkan Admin atau Operator: hanya mereka yang dapat mengaktifkan. */
    public const NONAKTIF_MANUAL = 'manual';

    /** Lama "ingat saya" dalam menit (arsi 4): 90 hari untuk wali, 14 hari untuk staf. */
    public const INGAT_SAYA_WALI = 90 * 24 * 60;

    public const INGAT_SAYA_STAF = 14 * 24 * 60;

    /** Akun perangkat absensi dibuat tahan lama agar HP jarang keluar sendiri (alur 10): 365 hari. */
    public const INGAT_SAYA_PERANGKAT = 365 * 24 * 60;

    /**
     * Kode izin akun yang sudah dibaca, lihat kumpulanIzin().
     *
     * @var array<string, true>|null
     */
    private ?array $kumpulanIzin = null;

    /**
     * Kelas yang hari ini diwalikan akun dan murid yang hari ini ditempatkan di sana, lihat kelasWaliHariIni().
     *
     * @var array{kelas: list<int>, murid: list<int>}|null
     */
    private ?array $kelasWali = null;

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
            'wajib_absen_sejak' => 'date',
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
     * Setiap akun wajib punya username: jika tidak diisi saat dibuat, diambil dari
     * bagian depan email (alur 3, Keputusan 6 spec 1.3).
     */
    protected static function booted(): void
    {
        static::creating(function (Akun $akun) {
            if (blank($akun->username) && filled($akun->email)) {
                $akun->username = app(UsernameAkun::class)->saran($akun->email);
            }
        });
    }

    /**
     * Username disimpan dalam huruf kecil. String kosong dianggap tidak punya username.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function username(): Attribute
    {
        return Attribute::make(
            set: fn (?string $nilai) => blank($nilai) ? null : mb_strtolower(trim($nilai)),
        );
    }

    /**
     * Akun nonaktif yang dapat diaktifkan kembali sendiri oleh walinya lewat email.
     */
    public function nonaktifOtomatis(): bool
    {
        return $this->status === self::STATUS_NONAKTIF && $this->nonaktif_karena === self::NONAKTIF_OTOMATIS;
    }

    /**
     * Lama "ingat saya" dalam menit. Akun yang punya peran staf mendapat waktu lebih pendek,
     * karena aksesnya lebih luas (arsi 4). Calon wali tanpa peran diperlakukan seperti wali.
     */
    public function lamaIngatSaya(): int
    {
        if ($this->perangkatAbsen()->exists()) {
            return self::INGAT_SAYA_PERANGKAT;
        }

        return $this->punyaPeranStaf() ? self::INGAT_SAYA_STAF : self::INGAT_SAYA_WALI;
    }

    /**
     * Mengeluarkan akun dari semua perangkat lain: sesi di database dihapus dan
     * remember_token diganti, sehingga cookie "ingat saya" di perangkat lain tidak berlaku.
     * Sesi $kecualiSesiId (perangkat yang sedang dipakai) dipertahankan.
     */
    public function keluarkanDariSesiLain(?string $kecualiSesiId = null): void
    {
        DB::table('sessions')
            ->where('user_id', $this->id)
            ->when($kecualiSesiId, fn ($query) => $query->where('id', '!=', $kecualiSesiId))
            ->delete();

        $this->setRememberToken(Str::random(60));
        $this->save();
    }

    /**
     * Tautan atur ulang kata sandi memakai email dan halaman TELAGA, lewat antrean penting.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new TautanAturUlangKataSandi($token));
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
     * Data pegawai yang terhubung ke akun guru atau staf ini. Kosong jika belum dihubungkan, dan selalu kosong untuk akun wali.
     *
     * @return HasOne<Pegawai, $this>
     */
    public function pegawai(): HasOne
    {
        return $this->hasOne(Pegawai::class, 'akun_id')->chaperone('akun');
    }

    /**
     * Perangkat absensi kartu NFC yang memakai akun ini, jika akun ini akun perangkat.
     *
     * @return HasOne<PerangkatAbsen, $this>
     */
    public function perangkatAbsen(): HasOne
    {
        return $this->hasOne(PerangkatAbsen::class, 'akun_id');
    }

    /**
     * Nomor HP akun (Task 14.14, keputusan 118): akun tidak menyimpan nomor sendiri. Akun pegawai memakai nomor di data
     * pegawai. Akun wali memakai nomor orang tua anak yang tertaut: ibu, lalu ayah, lalu wali, dari anak pertama yang
     * punya nomor. Akun lain, termasuk calon wali, tidak punya nomor. Relasi `pegawai` dan `anak` sebaiknya dimuat
     * lebih dulu bila dipakai untuk banyak akun.
     */
    public function nomorHp(): ?string
    {
        $pegawai = $this->pegawai;

        if ($pegawai !== null) {
            return filled($pegawai->no_hp) ? $pegawai->no_hp : null;
        }

        foreach ($this->anak as $murid) {
            foreach ([$murid->ibu_no_hp, $murid->ayah_no_hp, $murid->wali_no_hp] as $nomor) {
                if (filled($nomor)) {
                    return (string) $nomor;
                }
            }
        }

        return null;
    }

    /**
     * Anak yang tertaut ke akun ini sebagai wali (tabel wali_murid).
     *
     * @return BelongsToMany<Murid, $this>
     */
    public function anak(): BelongsToMany
    {
        return $this->belongsToMany(Murid::class, 'wali_murid', 'akun_id', 'murid_id');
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
     * Id kelas yang hari ini diwalikan akun (penugasan wali kelas yang berlaku hari ini). Dibaca sekali per permintaan,
     * bersama muridKelasWali(), agar pemeriksaan izin per baris tabel tidak menambah kueri (Task 14.23).
     *
     * @return list<int>
     */
    public function kelasWaliHariIni(): array
    {
        return $this->bacaKelasWali()['kelas'];
    }

    /**
     * Id murid yang penempatannya hari ini ada di kelas yang diwalikan akun. Batas data izin `murid.ubah_kelas`.
     *
     * @return list<int>
     */
    public function muridKelasWali(): array
    {
        return $this->bacaKelasWali()['murid'];
    }

    /**
     * Membaca kelas yang diwalikan hari ini beserta muridnya, sekali per objek akun.
     *
     * @return array{kelas: list<int>, murid: list<int>}
     */
    private function bacaKelasWali(): array
    {
        if ($this->kelasWali !== null) {
            return $this->kelasWali;
        }

        $kelas = Kelas::query()->diampuOleh($this, hanyaWaliKelas: true)->orderBy('nama')->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $murid = $kelas === [] ? [] : PenempatanKelas::query()->berlakuPada(now())->whereIn('kelas_id', $kelas)->pluck('murid_id')->map(fn ($id): int => (int) $id)->all();

        return $this->kelasWali = ['kelas' => $kelas, 'murid' => $murid];
    }

    /**
     * Guru dan Kepala RA selalu wajib absen (alur 10), sehingga tandanya tidak dapat dimatikan.
     */
    public function selaluWajibAbsen(): bool
    {
        return $this->peran->contains(fn (Peran $peran) => in_array($peran->kode, [PeranBawaan::Guru, PeranBawaan::KepalaRa], true));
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
     * Akun dilayani portal sebagai calon wali: tidak punya anak berstatus Aktif, termasuk wali yang anaknya masih Calon
     * (ui 6). Calon wali melihat menu Pendaftaran sebagai pengganti Tagihan, Absensi, dan Rapor.
     */
    public function adalahCalonWali(): bool
    {
        return ! $this->adalahWali() || $this->anak()->where('murid.status', StatusMurid::Aktif)->doesntExist();
    }

    /**
     * Akun memegang setidaknya satu peran selain Wali, sehingga boleh membuka panel staf.
     */
    public function punyaPeranStaf(): bool
    {
        return $this->peran->contains(fn (Peran $peran) => ! $peran->adalahWali());
    }

    /**
     * Akun guru dan staf: memegang minimal satu peran selain Wali. Sama artinya dengan punyaPeranStaf(),
     * tetapi untuk daftar. Peran buatan Admin (tanpa kode) juga dihitung peran staf.
     *
     * @param  Builder<Akun>  $query
     * @return Builder<Akun>
     */
    public function scopeStaf(Builder $query): Builder
    {
        return $query->whereHas('peran', fn (Builder $peran) => $peran->where(
            fn (Builder $kode) => $kode->whereNull('peran.kode')->orWhere('peran.kode', '!=', PeranBawaan::Wali->value),
        ));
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

    /**
     * Nama pemilik akun.
     *
     * @return list<string>
     */
    protected function kolomHurufKapital(): array
    {
        return ['nama'];
    }
}
