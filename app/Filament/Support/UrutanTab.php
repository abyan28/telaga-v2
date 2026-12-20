<?php

namespace App\Filament\Support;

use Closure;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder;

/**
 * Urutan bawaan tabel bertab status (Task 14.7, keputusan kelompok 9): satu aturan baku untuk semua tabel.
 * - Tab antrean (Menunggu Verifikasi, Dikirim, Dicatat, Menunggu Persetujuan, Draf, dan sejenisnya): paling lama di atas.
 * - Tab status akhir (Sah, Lunas, Diterima, Ditolak, Dibatalkan, Terbit, Ditarik, dan sejenisnya): menurut waktu status itu
 *   tercapai, terbaru di atas.
 * - Tab Semua: menurut waktu dibuat, terbaru di atas.
 * Baris yang waktunya sama diurutkan menurut nama. Urutan yang dipilih pengguna lewat judul kolom tetap didahulukan,
 * karena Filament menambahkan urutan bawaan setelahnya.
 */
class UrutanTab
{
    /**
     * Membuat closure untuk `Table::defaultSort()`.
     *
     * @param  array<string, array{0: string|Expression, 1: 'asc'|'desc'}>  $aturan  Kunci tab => [kolom atau ekspresi waktu, arah]; kunci `*` untuk tab lain
     * @param  (Closure(Builder<*>, string): Builder<*>)|null  $nama  Urutan nama untuk baris yang waktunya sama (closure urut kolom, lihat UrutKolom)
     * @return Closure(Builder<*>, mixed): Builder<*>
     */
    public static function bawaan(array $aturan, ?Closure $nama = null): Closure
    {
        return fn (Builder $query, mixed $livewire = null): Builder => self::terapkan(
            $query,
            is_object($livewire) && property_exists($livewire, 'activeTab') ? (is_scalar($livewire->activeTab) ? (string) $livewire->activeTab : null) : null,
            $aturan,
            $nama,
        );
    }

    /**
     * Menambahkan urutan menurut aturan tab ke kueri.
     *
     * @param  Builder<*>  $query
     * @param  array<string, array{0: string|Expression, 1: 'asc'|'desc'}>  $aturan
     * @param  (Closure(Builder<*>, string): Builder<*>)|null  $nama
     * @return Builder<*>
     */
    public static function terapkan(Builder $query, ?string $tab, array $aturan, ?Closure $nama = null): Builder
    {
        [$waktu, $arah] = $aturan[$tab ?? '*'] ?? $aturan['*'];

        $query->orderBy($waktu instanceof Expression ? $waktu : $query->qualifyColumn($waktu), $arah);

        return $nama === null ? $query : $nama($query, 'asc');
    }

    /**
     * Kolom waktu tambahan yang tersembunyi secara bawaan dan dapat dimunculkan lewat tombol kolom.
     */
    public static function kolomWaktu(string $nama, string $label): TextColumn
    {
        return TextColumn::make($nama)
            ->label($label)
            ->dateTime('d/m/Y H:i')
            ->placeholder('-')
            ->sortable()
            ->toggleable(isToggledHiddenByDefault: true);
    }
}
