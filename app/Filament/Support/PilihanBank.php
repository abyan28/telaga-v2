<?php

namespace App\Filament\Support;

use App\Models\Keuangan\Bank;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * Isian nama bank di panel staf (spec 13.1): pilihan yang dapat dicari dari tabel `bank` dengan pilihan Lainnya yang
 * membuka isian teks bebas. Yang tersimpan tetap teks nama, jadi nama di luar daftar (data lama) tampil sebagai Lainnya.
 */
class PilihanBank
{
    /**
     * Dua komponen: pilihan (menyimpan teks nama ke kolom `$nama`) dan isian Lainnya (tidak disimpan sendiri).
     *
     * @param  bool  $denganDompet  false: hanya bank (rekening sekolah); true: bank dan dompet digital (bank asal)
     * @return array<int, mixed>
     */
    public static function isian(string $nama, string $label, bool $denganDompet = false, bool|Closure $wajib = false, bool|Closure $tampil = true): array
    {
        $lainnya = "{$nama}_lainnya";
        $dipilihLainnya = fn (Get $get): bool => $get($nama) === Bank::LAINNYA;

        return [
            Select::make($nama)
                ->label($label)
                ->options(fn (): array => [
                    ...array_map(fn (array $daftar): array => array_combine($daftar, $daftar), Bank::pilihanBertingkat($denganDompet)),
                    'Lainnya' => [Bank::LAINNYA => 'Lainnya (ketik sendiri)'],
                ])
                ->searchable()
                // Pilihan Lainnya ikut tersaring saat mengetik, jadi pengguna diberi tahu jalan keluarnya.
                ->noSearchResultsMessage('Tidak ada yang cocok. Hapus ketikan, lalu pilih Lainnya (ketik sendiri).')
                ->placeholder('Cari atau pilih bank')
                ->required($wajib)
                ->visible($tampil)
                ->live()
                // Nama di luar daftar (data lama, atau diketik lewat Lainnya) dibuka sebagai pilihan Lainnya.
                ->afterStateHydrated(function (Select $component, mixed $state, Set $set) use ($denganDompet, $lainnya): void {
                    if (filled($state) && $state !== Bank::LAINNYA && ! in_array($state, Bank::namaPilihan($denganDompet), true)) {
                        $set($lainnya, $state);
                        $component->state(Bank::LAINNYA);
                    }
                })
                ->dehydrateStateUsing(fn (mixed $state, Get $get): ?string => $state === Bank::LAINNYA ? trim((string) $get($lainnya)) : $state),
            TextInput::make($lainnya)
                ->label("{$label} (Ketik Sendiri)")
                ->maxLength(50)
                ->required(fn (Get $get): bool => $dipilihLainnya($get) && ($wajib instanceof Closure ? (bool) $wajib($get) : $wajib))
                ->visible(fn (Get $get): bool => $dipilihLainnya($get))
                ->dehydrated(false)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
        ];
    }
}
