<?php

namespace App\Models\Kesiswaan;

use App\Enums\Ppdb\KodeJenisDokumen;
use App\Models\Concerns\PunyaSlugAcak;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Kartu Keluarga atau akta kelahiran satu murid yang diunggah di luar formulir PPDB (db dokumen_murid). Menggantikan
 * berkas PPDB sejenis di profil murid tanpa mengubah riwayat pendaftarannya.
 *
 * @property int $id
 * @property int $murid_id
 * @property KodeJenisDokumen $jenis
 * @property string $berkas
 * @property string $nama_berkas_asli
 * @property int $ukuran
 * @property int $diunggah_oleh_id
 * @property Carbon $updated_at
 * @property string $slug
 */
#[Table('dokumen_murid')]
#[Fillable(['murid_id', 'jenis', 'berkas', 'nama_berkas_asli', 'ukuran', 'diunggah_oleh_id'])]
class DokumenMurid extends Model
{
    use PunyaSlugAcak;

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'jenis' => KodeJenisDokumen::class,
            'ukuran' => 'integer',
        ];
    }

    /**
     * Murid pemilik dokumen.
     *
     * @return BelongsTo<Murid, $this>
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Akun pengunggah.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function diunggahOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'diunggah_oleh_id');
    }
}
