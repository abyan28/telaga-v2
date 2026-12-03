<?php

namespace App\Models\Keuangan;

use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Bulan yang sudah ditutup bukunya, untuk kas dan tabungan sekaligus (alur 7, Tutup buku bulanan; db tutup_buku).
 * Dibaca lewat `App\Support\Keuangan\BukuKas::bulanDitutup()`. Penutupan dan pembukaannya dibuat Task 3.6.
 *
 * @property int $id
 * @property Carbon $bulan
 * @property int $ditutup_oleh_id
 * @property Carbon $ditutup_pada
 */
#[Table('tutup_buku')]
#[Fillable(['bulan', 'ditutup_oleh_id', 'ditutup_pada'])]
class TutupBuku extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'bulan' => 'date',
            'ditutup_pada' => 'datetime',
        ];
    }

    /**
     * Akun yang menutup bulan ini.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function ditutupOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'ditutup_oleh_id');
    }
}
