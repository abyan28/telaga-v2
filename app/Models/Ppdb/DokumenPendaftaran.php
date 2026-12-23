<?php

namespace App\Models\Ppdb;

use App\Enums\Ppdb\StatusDokumen;
use App\Models\Concerns\PunyaSlugAcak;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu dokumen yang dilampirkan pada pendaftaran (db dokumen_pendaftaran). Berkasnya privat (arsi 5).
 *
 * @property int $id
 * @property int $pendaftaran_id
 * @property int $jenis_dokumen_id
 * @property string $berkas
 * @property string $nama_berkas_asli
 * @property int $ukuran
 * @property StatusDokumen $status
 * @property string|null $catatan
 * @property int|null $diperiksa_oleh_id
 * @property Carbon|null $diperiksa_pada
 * @property string $slug
 */
#[Table('dokumen_pendaftaran')]
#[Fillable(['pendaftaran_id', 'jenis_dokumen_id', 'berkas', 'nama_berkas_asli', 'ukuran', 'status', 'catatan', 'diperiksa_oleh_id', 'diperiksa_pada'])]
class DokumenPendaftaran extends Model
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
            'ukuran' => 'integer',
            'status' => StatusDokumen::class,
            'diperiksa_pada' => 'datetime',
        ];
    }

    /**
     * Pendaftaran pemilik dokumen ini.
     *
     * @return BelongsTo<Pendaftaran, $this>
     */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'pendaftaran_id');
    }

    /**
     * Jenis dokumen.
     *
     * @return BelongsTo<JenisDokumen, $this>
     */
    public function jenisDokumen(): BelongsTo
    {
        return $this->belongsTo(JenisDokumen::class, 'jenis_dokumen_id');
    }

    /**
     * Akun yang memeriksa dokumen ini.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function diperiksaOleh(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'diperiksa_oleh_id');
    }
}
