<?php

namespace App\Models\Keuangan;

use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu kali pembuatan tagihan secara massal (db penagihan), misalnya SPP satu bulan, Daftar ulang satu tahun,
 * atau satu kegiatan untuk satu kelas. `sasaran` berisi kelas, tingkat, atau daftar murid yang dipilih, beserta
 * label yang tampil di tabel.
 *
 * @property int $id
 * @property int $jenis_tagihan_id
 * @property string $nama
 * @property int $nominal
 * @property Carbon $jatuh_tempo
 * @property array<string, mixed> $sasaran
 * @property int|null $dibuat_oleh_id
 * @property Carbon $created_at
 */
#[Table('penagihan')]
#[Fillable(['jenis_tagihan_id', 'nama', 'nominal', 'jatuh_tempo', 'sasaran', 'dibuat_oleh_id'])]
class Penagihan extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'jatuh_tempo' => 'date',
            'sasaran' => 'array',
        ];
    }

    /**
     * Jenis tagihan penagihan ini.
     *
     * @return BelongsTo<JenisTagihan, $this>
     */
    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisTagihan::class, 'jenis_tagihan_id');
    }

    /**
     * Tagihan yang dibuat penagihan ini.
     *
     * @return HasMany<Tagihan, $this>
     */
    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class, 'penagihan_id');
    }

    /**
     * Akun pembuat. Kosong jika dibuat otomatis oleh sistem.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dibuat_oleh_id');
    }

    /**
     * Keterangan sasaran untuk tabel, misalnya "Kelas A1, A2".
     */
    public function labelSasaran(): string
    {
        return (string) ($this->sasaran['label'] ?? '-');
    }
}
