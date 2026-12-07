<?php

namespace App\Models\Rapor;

use App\Enums\Rapor\KondisiKesehatan;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\Semester;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pemeriksaan kesehatan satu anak pada satu semester (alur 9, Buku induk; spec 7.9).
 *
 * @property int $id
 * @property int $murid_id
 * @property int $semester_id
 * @property int $kelas_id
 * @property KondisiKesehatan $mata
 * @property KondisiKesehatan $telinga
 * @property KondisiKesehatan $mulut
 * @property KondisiKesehatan $gigi
 * @property KondisiKesehatan $hidung
 * @property KondisiKesehatan $kulit
 * @property KondisiKesehatan $anggota_badan
 * @property string|null $catatan
 * @property int|null $diperiksa_oleh
 */
#[Table('pemeriksaan_kesehatan')]
#[Fillable(['murid_id', 'semester_id', 'kelas_id', 'mata', 'telinga', 'mulut', 'gigi', 'hidung', 'kulit', 'anggota_badan', 'catatan', 'diperiksa_oleh'])]
class PemeriksaanKesehatan extends Model
{
    /** Bagian badan yang diperiksa, urut seperti lembar buku induk. */
    public const BAGIAN = [
        'mata' => 'Mata',
        'telinga' => 'Telinga / Pendengaran',
        'mulut' => 'Mulut (Tanpa Halitosis)',
        'gigi' => 'Gigi / Geligi',
        'hidung' => 'Hidung / Penciuman',
        'kulit' => 'Kulit',
        'anggota_badan' => 'Anggota Badan',
    ];

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return array_fill_keys(array_keys(self::BAGIAN), KondisiKesehatan::class);
    }

    /**
     * Anak yang diperiksa.
     *
     * @return BelongsTo<Murid, $this>
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class);
    }

    /**
     * Semester pemeriksaan.
     *
     * @return BelongsTo<Semester, $this>
     */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}
