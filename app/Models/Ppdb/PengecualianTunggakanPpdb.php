<?php

namespace App\Models\Ppdb;

use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Izin bagi akun wali yang menunggak untuk tetap mengirim formulir PPDB pada satu periode (alur 5, spec 11.14).
 *
 * @property int $id
 * @property int $akun_id
 * @property int $periode_ppdb_id
 * @property string $alasan
 * @property int|null $dibuat_oleh_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Akun $akun
 * @property-read PeriodePpdb $periode
 */
#[Table('pengecualian_tunggakan_ppdb')]
#[Fillable(['akun_id', 'periode_ppdb_id', 'alasan', 'dibuat_oleh_id'])]
class PengecualianTunggakanPpdb extends Model
{
    /**
     * Akun wali yang dikecualikan.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }

    /**
     * Periode PPDB tempat pengecualian berlaku.
     *
     * @return BelongsTo<PeriodePpdb, $this>
     */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodePpdb::class, 'periode_ppdb_id');
    }
}
