<?php

namespace App\Models\Sistem;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Penghitung nomor yang berurutan dan tidak boleh ganda, misalnya `kuitansi:2027` atau `nis:2027`.
 * Nomor diambil lewat App\Actions\Sistem\AmbilNomorUrut, bukan dengan mengubah model ini langsung.
 *
 * @property int $id
 * @property string $kunci
 * @property int $nomor_terakhir
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('nomor_urut')]
#[Fillable(['kunci', 'nomor_terakhir'])]
class NomorUrut extends Model {}
