<?php

namespace App\Models\Sistem;

use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Sistem\StatusKepegawaian;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Data kepegawaian satu akun guru atau staf, di luar `akun` (docs/database.md, profil_pegawai). Dibuat saat pertama
 * kali diisi, bukan otomatis untuk setiap akun. Akun yang hanya berperan Wali tidak punya baris di sini.
 *
 * @property int $id
 * @property int $akun_id
 * @property string|null $nip
 * @property string|null $jabatan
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
 */
#[Table('profil_pegawai')]
#[Fillable(['akun_id', 'nip', 'jabatan', 'gelar', 'nik', 'nuptk', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'pendidikan_terakhir', 'jurusan', 'status_kepegawaian', 'mulai_mengajar', 'sertifikasi_pendidik', 'alamat'])]
class ProfilPegawai extends Model
{
    /** Isian profil yang diisi dari formulir, tanpa `akun_id`. */
    public const KOLOM_ISIAN = ['nip', 'jabatan', 'gelar', 'nik', 'nuptk', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'pendidikan_terakhir', 'jurusan', 'status_kepegawaian', 'mulai_mengajar', 'sertifikasi_pendidik', 'alamat'];

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'jenis_kelamin' => JenisKelamin::class,
            'tanggal_lahir' => 'date',
            'pendidikan_terakhir' => PendidikanOrangTua::class,
            'status_kepegawaian' => StatusKepegawaian::class,
            'mulai_mengajar' => 'date',
            'sertifikasi_pendidik' => 'boolean',
        ];
    }

    /**
     * Isian profil sebagai nilai biasa (enum menjadi kodenya, tanggal menjadi Y-m-d), untuk dibandingkan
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
     * Akun pemilik profil.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }

    /**
     * Nama dengan gelar di belakangnya, misalnya "Siti Aminah, S.Pd".
     */
    public function namaDenganGelar(): string
    {
        $nama = (string) $this->akun?->nama;

        return filled($this->gelar) ? "{$nama}, {$this->gelar}" : $nama;
    }
}
