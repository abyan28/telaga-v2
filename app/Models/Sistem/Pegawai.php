<?php

namespace App\Models\Sistem;

use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Sistem\FungsiPegawai;
use App\Enums\Sistem\PeranBawaan;
use App\Enums\Sistem\StatusKepegawaian;
use App\Models\Concerns\RapikanHurufKapital;
use App\Support\Absensi\NomorKartu;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu pegawai sekolah: guru, staf, atau tenaga honor, dicatat terpisah dari akun (docs/database.md, pegawai). Nama
 * disimpan di sini, dan akun yang terhubung mengikutinya. Pegawai tanpa akun (`akun_id` kosong) hanya dicatat: tidak
 * ikut absensi karena absen lewat login.
 *
 * @property int $id
 * @property string $nama
 * @property string|null $foto
 * @property string|null $no_hp
 * @property int|null $akun_id
 * @property string|null $jabatan
 * @property FungsiPegawai|null $fungsi
 * @property string|null $gelar
 * @property string|null $nik
 * @property string|null $nuptk
 * @property JenisKelamin|null $jenis_kelamin
 * @property string|null $tempat_lahir
 * @property Carbon|null $tanggal_lahir
 * @property PendidikanOrangTua|null $pendidikan_terakhir
 * @property string|null $jurusan
 * @property StatusKepegawaian|null $status_kepegawaian
 * @property Carbon|null $mulai_mengajar
 * @property bool|null $sertifikasi_pendidik
 * @property string|null $alamat
 * @property string|null $kartu_nfc
 * @property-read Akun|null $akun
 */
#[Table('pegawai')]
#[Fillable(['nama', 'no_hp', 'akun_id', 'jabatan', 'fungsi', 'gelar', 'nik', 'nuptk', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'pendidikan_terakhir', 'jurusan', 'status_kepegawaian', 'mulai_mengajar', 'sertifikasi_pendidik', 'alamat'])]
class Pegawai extends Model
{
    use RapikanHurufKapital;

    /** Isian pegawai yang diisi dari formulir, tanpa `akun_id`. */
    public const KOLOM_ISIAN = ['nama', 'no_hp', 'jabatan', 'fungsi', 'gelar', 'nik', 'nuptk', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'pendidikan_terakhir', 'jurusan', 'status_kepegawaian', 'mulai_mengajar', 'sertifikasi_pendidik', 'alamat'];

    /** Sama dengan bawaan kolomnya, agar pegawai yang baru dibuat langsung punya fungsi. */
    protected $attributes = ['fungsi' => 'tendik'];

    /** Peran akun yang membuat fungsi pegawainya selalu Guru. */
    public const PERAN_GURU = [PeranBawaan::Guru, PeranBawaan::KepalaRa];

    /**
     * Pegawai yang dibuat dari akun tanpa nama memakai nama akunnya.
     */
    protected static function booted(): void
    {
        static::creating(function (Pegawai $pegawai): void {
            if (blank($pegawai->nama) && $pegawai->akun_id !== null) {
                $pegawai->nama = (string) Akun::query()->whereKey($pegawai->akun_id)->value('nama');
            }
        });
    }

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'fungsi' => FungsiPegawai::class,
            'jenis_kelamin' => JenisKelamin::class,
            'tanggal_lahir' => 'date',
            'pendidikan_terakhir' => PendidikanOrangTua::class,
            'status_kepegawaian' => StatusKepegawaian::class,
            'mulai_mengajar' => 'date',
            'sertifikasi_pendidik' => 'boolean',
        ];
    }

    /**
     * Isian pegawai sebagai nilai biasa (enum menjadi kodenya, tanggal menjadi Y-m-d), untuk dibandingkan
     * sebelum dan sesudah diubah dan dicatat di log.
     *
     * @return array<string, scalar|null>
     */
    public function ringkasan(): array
    {
        $hasil = [];

        foreach (self::KOLOM_ISIAN as $kolom) {
            $nilai = $this->{$kolom};

            $hasil[$kolom] = match (true) {
                $nilai instanceof BackedEnum => $nilai->value,
                $nilai instanceof CarbonInterface => $nilai->toDateString(),
                default => $nilai,
            };
        }

        return $hasil;
    }

    /**
     * Nomor kartu NFC dalam bentuk yang aman ditampilkan: hanya empat karakter terakhir (alur 10).
     */
    public function kartuRingkas(): string
    {
        return NomorKartu::ringkas($this->kartu_nfc);
    }

    /**
     * Akun masuk pegawai ini. Kosong untuk pegawai yang hanya dicatat.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }

    /**
     * Pegawai yang punya akun masuk.
     *
     * @param  Builder<Pegawai>  $query
     * @return Builder<Pegawai>
     */
    public function scopeBerakun(Builder $query): Builder
    {
        return $query->whereNotNull('akun_id');
    }

    /**
     * Pegawai yang belum punya akun masuk.
     *
     * @param  Builder<Pegawai>  $query
     * @return Builder<Pegawai>
     */
    public function scopeTanpaAkun(Builder $query): Builder
    {
        return $query->whereNull('akun_id');
    }

    /**
     * Apakah fungsi akun ini selalu Guru, karena berperan Guru atau Kepala RA (di EMIS Kepala Madrasah juga guru).
     */
    public static function akunSelaluGuru(?Akun $akun): bool
    {
        return $akun?->loadMissing('peran')->peran->contains(fn (Peran $peran): bool => in_array($peran->kode, self::PERAN_GURU, true)) ?? false;
    }

    /**
     * Fungsi yang berlaku: dari peran akun jika Guru atau Kepala RA, selain itu yang dicatat di data pegawai.
     */
    public function fungsiBerlaku(): FungsiPegawai
    {
        return self::akunSelaluGuru($this->akun) ? FungsiPegawai::Guru : ($this->fungsi ?? FungsiPegawai::Tendik);
    }

    /**
     * Pegawai menurut fungsi yang berlaku.
     *
     * @param  Builder<Pegawai>  $query
     * @return Builder<Pegawai>
     */
    public function scopeBerfungsi(Builder $query, FungsiPegawai $fungsi): Builder
    {
        $guru = fn (Builder $akun) => $akun->whereIn('kode', array_map(fn (PeranBawaan $peran): string => $peran->value, self::PERAN_GURU));

        return $fungsi === FungsiPegawai::Guru
            ? $query->where(fn (Builder $q) => $q->whereHas('akun.peran', $guru)->orWhere('fungsi', $fungsi->value))
            : $query->whereDoesntHave('akun.peran', $guru)->where('fungsi', $fungsi->value);
    }

    /**
     * Nama dengan gelar di belakangnya, misalnya "Siti Aminah, S.Pd".
     */
    public function namaDenganGelar(): string
    {
        return filled($this->gelar) ? "{$this->nama}, {$this->gelar}" : $this->nama;
    }

    /**
     * Nomor HP: milik akun jika terhubung (diubah Admin di Manajemen Akun), selain itu yang dicatat di pegawai.
     */
    public function nomorHp(): ?string
    {
        return $this->akun?->no_hp ?: $this->no_hp;
    }

    /**
     * Alamat foto privat lewat rute /berkas yang memeriksa izin, atau kosong bila belum ada foto.
     */
    public function urlFoto(): ?string
    {
        return blank($this->foto) ? null : route('berkas', ['jenis' => 'foto-pegawai', 'id' => $this->id, 'v' => md5($this->foto)]);
    }

    /**
     * Nama, tempat lahir, alamat, jabatan, dan jurusan. Gelar tidak dirapikan.
     *
     * @return list<string>
     */
    protected function kolomHurufKapital(): array
    {
        return ['nama', 'tempat_lahir', 'alamat', 'jabatan', 'jurusan'];
    }
}
