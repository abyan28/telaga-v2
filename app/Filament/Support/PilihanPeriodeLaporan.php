<?php

namespace App\Filament\Support;

use App\Filament\Forms\Select;
use App\Support\Keuangan\PeriodeLaporan;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * Isian pilihan periode laporan keuangan (keputusan 191, Task 14.8): Periode (Bulan, Semester, Tahun Ajaran, Tahun)
 * dan Pilihan nilainya. Dipakai Laporan Kas, Laporan Tabungan, dan nanti Ringkasan. Kunci isian `periode` dan `nilai`.
 */
final class PilihanPeriodeLaporan
{
    /**
     * Isi awal: bulan ini.
     *
     * @return array{periode: string, nilai: string}
     */
    public static function bawaan(): array
    {
        return PeriodeLaporan::bulanIni()->parameter();
    }

    /**
     * Dua isian pilihan. Mengganti jenis periode memilih nilai terbaru jenis itu.
     *
     * @return list<Select>
     */
    public static function isian(): array
    {
        return [
            Select::make('periode')
                ->label('Periode')
                ->options(PeriodeLaporan::JENIS)
                ->required()
                ->live()
                ->afterStateUpdated(fn (Get $get, Set $set) => $set('nilai', array_key_first(PeriodeLaporan::pilihan((string) $get('periode'))))),
            Select::make('nilai')
                ->label('Pilihan')
                ->options(fn (Get $get): array => PeriodeLaporan::pilihan((string) $get('periode')))
                ->required()
                ->live(),
        ];
    }

    /**
     * Periode dari isian halaman. Pilihan yang tidak sah kembali ke bulan ini.
     *
     * @param  array<string, mixed>|null  $data
     */
    public static function periode(?array $data): PeriodeLaporan
    {
        return PeriodeLaporan::dari($data['periode'] ?? null, $data['nilai'] ?? null);
    }
}
