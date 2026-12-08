<?php

namespace App\Models\Surat;

use App\Enums\Surat\SumberDataSurat;
use App\Enums\Surat\UkuranKertas;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Jenis surat beserta templatenya (alur 11, db jenis_surat).
 *
 * @property int $id
 * @property string $nama
 * @property string $kode
 * @property SumberDataSurat $sumber_data
 * @property string $template
 * @property UkuranKertas $ukuran_kertas
 * @property bool $aktif
 */
#[Table('jenis_surat')]
#[Fillable(['nama', 'kode', 'sumber_data', 'template', 'ukuran_kertas', 'aktif'])]
class JenisSurat extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sumber_data' => SumberDataSurat::class, 'ukuran_kertas' => UkuranKertas::class, 'aktif' => 'boolean'];
    }
}
