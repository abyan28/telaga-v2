<?php

namespace App\Models\Kesiswaan;

use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\LingkupData;
use App\Models\Sistem\Akun;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kelas di satu tahun ajaran (alur 4). Nama bebas dan unik per tahun ajaran.
 *
 * @property int $id
 * @property int $tahun_ajaran_id
 * @property int $tingkat_id
 * @property string $nama
 */
#[Table('kelas')]
#[Fillable(['tahun_ajaran_id', 'tingkat_id', 'nama'])]
class Kelas extends Model
{
    /**
     * Tahun ajaran kelas ini.
     *
     * @return BelongsTo<TahunAjaran, $this>
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    /**
     * Tingkat kelas ini.
     *
     * @return BelongsTo<Tingkat, $this>
     */
    public function tingkat(): BelongsTo
    {
        return $this->belongsTo(Tingkat::class, 'tingkat_id');
    }

    /**
     * Penugasan guru di kelas ini, termasuk yang sudah selesai.
     *
     * @return HasMany<PenugasanGuru, $this>
     */
    public function penugasan(): HasMany
    {
        return $this->hasMany(PenugasanGuru::class, 'kelas_id');
    }

    /**
     * Kelas ini sudah pernah dipakai, sehingga tidak boleh dihapus (db: kelas yang belum pernah berisi
     * murid atau penugasan boleh dihapus).
     */
    public function punyaRiwayat(): bool
    {
        return $this->penugasan()->exists() || $this->penempatan()->exists();
    }

    /**
     * Penempatan murid di kelas ini, termasuk yang sudah selesai.
     *
     * @return HasMany<PenempatanKelas, $this>
     */
    public function penempatan(): HasMany
    {
        return $this->hasMany(PenempatanKelas::class, 'kelas_id');
    }

    /**
     * Wali kelas yang berlaku pada satu tanggal (bawaan hari ini), atau null jika tidak ada.
     */
    public function waliKelasPada(?CarbonInterface $pada = null): ?Akun
    {
        $pada ??= now();

        return $this->penugasan()
            ->where('jenis', JenisPenugasan::WaliKelas)
            ->berlakuPada($pada)
            ->with('akun')
            ->first()?->akun;
    }

    /**
     * Guru Qiraati yang berlaku pada satu tanggal (bawaan hari ini), atau null jika belum ditandai.
     */
    public function guruQiraatiPada(?CarbonInterface $pada = null): ?Akun
    {
        $pada ??= now();

        return $this->penugasan()->where('guru_qiraati', true)->berlakuPada($pada)->with('akun')->first()?->akun;
    }

    /**
     * Kelas yang sedang diampu akun: penugasannya berlaku pada tanggal itu (bawaan hari ini).
     * Dengan `$hanyaWaliKelas`, hanya kelas tempat akun menjadi wali kelas. Dipakai untuk batas data
     * "kelas sendiri" (alur 1 dan 4).
     *
     * @param  Builder<Kelas>  $query
     * @return Builder<Kelas>
     */
    public function scopeDiampuOleh(Builder $query, Akun $akun, ?CarbonInterface $pada = null, bool $hanyaWaliKelas = false): Builder
    {
        $pada ??= now();

        return $query->whereHas('penugasan', function (Builder $penugasan) use ($akun, $pada, $hanyaWaliKelas) {
            $penugasan->where('akun_id', $akun->id)->berlakuPada($pada);

            if ($hanyaWaliKelas) {
                $penugasan->where('jenis', JenisPenugasan::WaliKelas);
            }
        });
    }

    /**
     * Kelas yang boleh dipilih akun di filter atau isian pilihan kelas, menurut lingkup izinnya: semua kelas bagi pemegang
     * izin semua kelas, kelas yang diampu bagi pemegang izin kelas sendiri (hanya wali kelas jika `$hanyaWaliKelas`,
     * dan termasuk penugasan yang sudah selesai jika `$termasukLampau`), dan tidak ada bagi akun tanpa izin itu.
     * Batas data barisnya tetap diperiksa di kueri tabel masing-masing.
     *
     * @param  Builder<Kelas>  $query
     * @return Builder<Kelas>
     */
    public function scopeDapatDipilihOleh(Builder $query, Akun $akun, Izin $izin, bool $hanyaWaliKelas = false, bool $termasukLampau = false): Builder
    {
        return match ($akun->lingkupIzin($izin)) {
            LingkupData::Semua => $query,
            LingkupData::Kelas => $termasukLampau ? $query->pernahDiampuOleh($akun) : $query->diampuOleh($akun, hanyaWaliKelas: $hanyaWaliKelas),
            null => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * Kelas yang pernah atau sedang diampu akun, termasuk penugasan yang sudah selesai. Setelah penugasan
     * selesai, guru masih dapat melihat (hanya baca) data kelas dari masa penugasannya (alur 4).
     *
     * @param  Builder<Kelas>  $query
     * @return Builder<Kelas>
     */
    public function scopePernahDiampuOleh(Builder $query, Akun $akun): Builder
    {
        return $query->whereHas('penugasan', fn (Builder $penugasan) => $penugasan->where('akun_id', $akun->id));
    }
}
