<?php

namespace App\Filament\Support;

use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use Filament\Actions\Action;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Gate;

/**
 * Tombol "Lihat Contoh Rapor" di halaman pengaturan template rapor: daftar tahun ajaran, masing-masing membuka contoh
 * PDF di tab baru.
 */
class AksiContohRapor
{
    /**
     * Tombol beserta jendela pilihannya. Contoh hafalan juga memilih kelompok.
     */
    public static function buat(bool $hafalan = false): Action
    {
        return Action::make('lihatContoh')
            ->label('Lihat Contoh Rapor')
            ->icon('lucide-eye')
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('rapor.atur'))
            ->modalHeading($hafalan ? 'Lihat Contoh Rapor Hafalan' : 'Lihat Contoh Rapor')
            ->modalDescription('Memakai template, latar, dan logo yang sedang berlaku, dengan anak karangan. Terbuka di tab baru.')
            ->modalWidth(Width::Large)
            ->modalContent(fn () => view('filament.rapor.pilih-contoh', [
                'tahun' => TahunAjaran::query()->orderByDesc('tanggal_mulai')->get(),
                'tingkat' => $hafalan ? Tingkat::query()->orderBy('urutan')->get() : null,
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }
}
