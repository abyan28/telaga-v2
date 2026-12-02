<?php

namespace App\Models\Sistem;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Satu baris pengaturan sistem. Nilainya disimpan sebagai JSON. Daftar kunci dan nilai
 * bawaannya ada di App\Enums\Sistem\KunciPengaturan, dan pembacaannya lewat App\Support\Pengaturan.
 *
 * @property int $id
 * @property string $kunci
 * @property mixed $nilai
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('pengaturan')]
#[Fillable(['kunci', 'nilai'])]
class Pengaturan extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nilai' => 'json',
        ];
    }
}
