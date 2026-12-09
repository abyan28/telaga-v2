<?php

namespace App\Filament\Resources\Kesiswaan\Murid;

use App\Actions\Kesiswaan\EksporEmisMurid;
use App\Enums\Kesiswaan\StatusMurid;
use App\Filament\Support\JalankanAksi;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\TahunAjaran;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Butir "Ekspor untuk EMIS" di menu unduh tabel Murid (spec 5.4; Task 11.6): jendela memilih cakupan status dan kelas,
 * lalu mengunduh berkas Excel dua lembar. Nilai awal jendela mengikuti tab status dan saringan kelas yang sedang aktif.
 */
class AksiEksporEmis
{
    /**
     * Aksi tabel untuk pemegang `murid.ekspor`.
     */
    public static function buat(): Action
    {
        return Action::make('eksporEmis')
            ->label('Ekspor untuk EMIS')
            ->icon('lucide-graduation-cap')
            ->visible(fn (): bool => Gate::allows('murid.ekspor'))
            ->modalHeading('Ekspor EMIS Murid')
            ->modalDescription('Berkas Excel dua lembar: Layar EMIS (urutan isian di layar EMIS) dan Daftar Siswa (ringkas seperti ekspor EMIS). Berisi NIK dan data keluarga, jadi simpan dan hapus dengan hati-hati. Setiap ekspor dicatat di log.')
            ->modalSubmitActionLabel('Unduh Excel')
            ->fillForm(fn (HasTable $livewire): array => self::nilaiAwal($livewire))
            ->schema([
                Select::make('cakupan')
                    ->label('Murid yang Diekspor')
                    ->options(EksporEmisMurid::pilihanCakupan())
                    ->selectablePlaceholder(false)
                    ->required(),
                Select::make('kelas_id')
                    ->label('Kelas')
                    ->placeholder('Semua kelas')
                    ->options(fn (): array => Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()->id ?? 0)->orderBy('nama')->pluck('nama', 'id')->all())
                    ->helperText('Kelas tahun ajaran Aktif. Kosongkan untuk semua kelas.'),
            ])
            ->action(function (array $data): StreamedResponse {
                $hasil = JalankanAksi::coba(fn () => app(EksporEmisMurid::class)->handle(JalankanAksi::pelaku(), $data));

                return response()->streamDownload(function () use ($hasil): void {
                    echo $hasil['isi'];
                }, $hasil['berkas'], ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
            });
    }

    /**
     * Nilai awal jendela: cakupan dari tab status (Aktif, Calon menjadi Aktif dan Calon, selain itu Semua) dan kelas
     * dari saringan kelas bila dipilih.
     *
     * @return array{cakupan: string, kelas_id: mixed}
     */
    private static function nilaiAwal(HasTable $livewire): array
    {
        $tab = $livewire->activeTab ?? null;
        $cakupan = match ($tab) {
            StatusMurid::Aktif->value => EksporEmisMurid::CAKUPAN_AKTIF,
            StatusMurid::Calon->value => EksporEmisMurid::CAKUPAN_AKTIF_CALON,
            default => EksporEmisMurid::CAKUPAN_SEMUA,
        };

        $kelas = $livewire->tableFilters['kelas']['value'] ?? null;

        return ['cakupan' => $cakupan, 'kelas_id' => filled($kelas) ? (int) $kelas : null];
    }
}
