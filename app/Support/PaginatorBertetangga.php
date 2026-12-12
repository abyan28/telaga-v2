<?php

namespace App\Support;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Filament memasang onEachSide(0), sehingga di tengah daftar hanya halaman aktif yang tampil.
 * Kelas ini menjaga paling sedikit satu tetangga di tiap sisi (misalnya 5, 6, 7).
 *
 * @template TKey of array-key
 * @template TValue
 *
 * @extends LengthAwarePaginator<TKey, TValue>
 */
class PaginatorBertetangga extends LengthAwarePaginator
{
    /**
     * Jumlah halaman di tiap sisi halaman aktif, tidak pernah kurang dari satu.
     *
     * @param  int  $count
     */
    public function onEachSide($count): static
    {
        return parent::onEachSide(max(1, $count));
    }
}
