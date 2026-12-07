<?php

namespace App\Models\Rapor;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu baris tabel acuan antropometri: nilai −3 SD sampai +3 SD untuk satu indeks, jenis kelamin, dan umur dalam bulan
 * (db standar_antropometri). Data acuan dari luar, dimuat migrasi dan tidak diubah dari aplikasi. Kunci utamanya
 * gabungan tiga kolom, sehingga baris dibaca lewat kueri, bukan `find()`.
 *
 * @property string $indeks
 * @property string $jenis_kelamin
 * @property int $umur_bulan
 * @property string $min_3sd
 * @property string $min_2sd
 * @property string $min_1sd
 * @property string $median
 * @property string $plus_1sd
 * @property string $plus_2sd
 * @property string $plus_3sd
 * @property string $sumber
 */
#[Table('standar_antropometri', key: 'indeks', keyType: 'string', incrementing: false, timestamps: false)]
class StandarAntropometri extends Model {}
