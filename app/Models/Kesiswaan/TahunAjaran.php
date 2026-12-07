<?php

namespace App\Models\Kesiswaan;

use App\Enums\Kesiswaan\JenisSemester;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Rapor\BagianCapaian;
use App\Models\Rapor\DaftarRapor;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Tahun ajaran, misalnya 2027/2028 (alur 4). Dibagi dua semester. Hanya satu yang boleh Aktif,
 * dijaga di App\Actions\Kesiswaan\AktifkanTahunAjaran. Setelah Selesai, datanya dikunci.
 *
 * @property int $id
 * @property string $nama
 * @property Carbon $tanggal_mulai
 * @property Carbon $tanggal_selesai
 * @property StatusTahunAjaran $status
 */
#[Table('tahun_ajaran')]
#[Fillable(['nama', 'tanggal_mulai', 'tanggal_selesai', 'status'])]
class TahunAjaran extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'status' => StatusTahunAjaran::class,
        ];
    }

    /**
     * Semester Ganjil dan Genap tahun ini.
     *
     * @return HasMany<Semester, $this>
     */
    public function semester(): HasMany
    {
        return $this->hasMany(Semester::class, 'tahun_ajaran_id');
    }

    /**
     * Kelas yang dibuka di tahun ajaran ini.
     *
     * @return HasMany<Kelas, $this>
     */
    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'tahun_ajaran_id');
    }

    /**
     * Bagian A, B, dan C template rapor tahun ini (alur 9).
     *
     * @return HasMany<BagianCapaian, $this>
     */
    public function bagianCapaian(): HasMany
    {
        return $this->hasMany(BagianCapaian::class, 'tahun_ajaran_id')->orderBy('urutan');
    }

    /**
     * Aspek Panca Cinta, predikat, dan dimensi profil rapor tahun ini (alur 9).
     *
     * @return HasMany<DaftarRapor, $this>
     */
    public function daftarRapor(): HasMany
    {
        return $this->hasMany(DaftarRapor::class, 'tahun_ajaran_id');
    }

    /**
     * Periode PPDB yang menuju tahun ajaran ini, jika ada (alur 5).
     *
     * @return HasOne<PeriodePpdb, $this>
     */
    public function periodePpdb(): HasOne
    {
        return $this->hasOne(PeriodePpdb::class, 'tahun_ajaran_id');
    }

    /**
     * Semester tertentu (Ganjil atau Genap) dari tahun ini, atau null jika belum ada.
     */
    public function semesterJenis(JenisSemester $jenis): ?Semester
    {
        return $this->semester->firstWhere('jenis', $jenis);
    }

    /**
     * Tahun ajaran yang sedang Aktif, atau null jika belum ada.
     */
    public static function aktif(): ?self
    {
        return self::query()->where('status', StatusTahunAjaran::Aktif)->first();
    }

    /**
     * Tahun ajaran berikutnya yang menunggu diaktifkan: tahun Disiapkan terdekat yang mulai setelah tahun Aktif.
     * Jika belum ada tahun Aktif, tahun Disiapkan yang mulai paling awal. Null jika tidak ada.
     */
    public static function berikutnya(): ?self
    {
        $aktif = self::aktif();

        return self::query()
            ->where('status', StatusTahunAjaran::Disiapkan)
            ->when($aktif !== null, fn ($q) => $q->where('tanggal_mulai', '>', $aktif?->tanggal_mulai->toDateString()))
            ->orderBy('tanggal_mulai')
            ->first();
    }

    /**
     * Tahun tujuan alat kenaikan kelas: tahun berikutnya, hanya jika ada tahun Aktif sebagai tahun asal.
     */
    public static function tujuanKenaikan(): ?self
    {
        return self::aktif() === null ? null : self::berikutnya();
    }

    /**
     * Tahun yang Selesai dikunci: kelas, penempatan, penugasan guru, dan data akademik lain tidak dapat diubah.
     */
    public function terkunci(): bool
    {
        return $this->status === StatusTahunAjaran::Selesai;
    }
}
