<?php

namespace App\Models\Keuangan;

use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu tindakan keringanan pada tagihan yang sudah terbit (spec 11.14): satu tagihan lewat BeriKeringanan, atau banyak
 * tagihan lewat RingankanTunggakan. Rincian per tagihan ada di log dengan kode kelompok yang sama. Dipakai Rekap
 * Keringanan.
 *
 * @property int $id
 * @property int|null $murid_id
 * @property string $jenis
 * @property int $sisa_sebelum
 * @property int $sisa_sesudah
 * @property string $alasan
 * @property int|null $dibuat_oleh_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Murid|null $murid
 * @property-read Akun|null $dibuatOleh
 */
#[Table('keringanan_tagihan')]
#[Fillable(['murid_id', 'jenis', 'sisa_sebelum', 'sisa_sesudah', 'alasan', 'dibuat_oleh_id'])]
class KeringananTagihan extends Model
{
    public const SATU_TAGIHAN = 'satu_tagihan';

    public const TUNGGAKAN = 'tunggakan';

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'sisa_sebelum' => 'integer',
            'sisa_sesudah' => 'integer',
        ];
    }

    /**
     * Murid yang tagihannya diringankan.
     *
     * @return BelongsTo<Murid, $this>
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Akun pencatat.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dibuat_oleh_id');
    }

    /**
     * Besar keringanan: sisa sebelum dikurangi sisa sesudah.
     */
    public function potongan(): int
    {
        return $this->sisa_sebelum - $this->sisa_sesudah;
    }

    /**
     * Nama jenis untuk dibaca pengguna.
     */
    public function labelJenis(): string
    {
        return $this->jenis === self::TUNGGAKAN ? 'Keringanan tunggakan' : 'Keringanan satu tagihan';
    }
}
