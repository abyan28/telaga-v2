<?php

namespace App\Filament\Support;

use BackedEnum;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Cara mengurutkan kolom tabel panel staf yang isinya bukan kolom database biasa (docs/ui-ux.md bagian 2,
 * Urutan kolom). Setiap method mengembalikan closure untuk `TextColumn::sortable(query: ...)`.
 *
 * - `menurutDaftar`: nilai diurutkan menurut daftar tetap, misalnya urutan alur status atau id hasil hitungan PHP.
 * - `menurutSubkueri`: nilai diambil dari tabel lain lewat subkueri satu nilai per baris.
 * - `menurutRumus`: nilai dihitung dengan ekspresi SQL, misalnya keadaan dari tanggal.
 */
class UrutKolom
{
    /**
     * Urut menurut daftar nilai yang ditentukan. Nilai yang tidak ada di daftar ditaruh paling akhir.
     *
     * @param  list<string|int>|Closure(): list<string|int>  $nilai
     */
    public static function menurutDaftar(string $kolom, array|Closure $nilai): Closure
    {
        return function (Builder $query, string $direction) use ($kolom, $nilai): Builder {
            $daftar = $nilai instanceof Closure ? $nilai() : $nilai;

            if ($daftar === []) {
                return $query;
            }

            $tanda = implode(', ', array_fill(0, count($daftar), '?'));
            $arah = self::arah($direction);

            // FIELD() bernilai 0 untuk nilai di luar daftar, jadi nilai itu dipisah dulu agar selalu di akhir.
            return $query
                ->orderByRaw("FIELD({$kolom}, {$tanda}) = 0", $daftar)
                ->orderByRaw("FIELD({$kolom}, {$tanda}) {$arah}", $daftar);
        };
    }

    /**
     * Urut menurut urutan kasus enum (urutan alur sesuai deklarasi enum).
     *
     * @param  class-string<BackedEnum>  $enum
     */
    public static function menurutEnum(string $kolom, string $enum): Closure
    {
        return self::menurutDaftar($kolom, array_map(fn (BackedEnum $kasus): string|int => $kasus->value, $enum::cases()));
    }

    /**
     * Urut menurut satu nilai dari subkueri (misalnya nama wali kelas). Baris tanpa nilai ditaruh paling akhir.
     *
     * @param  Closure(): (Builder<covariant Model>|QueryBuilder)  $subkueri
     */
    public static function menurutSubkueri(Closure $subkueri): Closure
    {
        return function (Builder $query, string $direction) use ($subkueri): Builder {
            $sub = $subkueri();

            return $query
                ->orderByRaw('('.$sub->toSql().') IS NULL', $sub->getBindings())
                ->orderBy($sub, self::arah($direction));
        };
    }

    /**
     * Urut menurut ekspresi SQL dengan nilai terikat.
     *
     * @param  list<mixed>  $nilai
     */
    public static function menurutRumus(string $rumus, array $nilai = []): Closure
    {
        return fn (Builder $query, string $direction): Builder => $query->orderByRaw("{$rumus} ".self::arah($direction), $nilai);
    }

    /**
     * Arah urut yang aman untuk SQL mentah: hanya asc atau desc.
     */
    private static function arah(string $direction): string
    {
        return strtolower($direction) === 'desc' ? 'desc' : 'asc';
    }
}
