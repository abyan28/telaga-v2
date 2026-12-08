<?php

namespace App\Filament\Resources\Beranda\FotoGaleri\Pages;

use App\Actions\Beranda\UnggahFotoGaleri;
use App\Filament\Resources\Beranda\FotoGaleri\FotoGaleriResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Beranda\FotoGaleri;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar foto galeri dengan tombol Unggah Foto.
 */
class DaftarFotoGaleri extends ListRecords
{
    use DenganRuteHalaman;

    protected static string $resource = FotoGaleriResource::class;

    /**
     * Jendela unggah satu atau beberapa foto dari satu kegiatan.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('unggah')
                ->label('Unggah Foto')
                ->icon('lucide-upload')
                ->visible(fn (): bool => Gate::allows('create', FotoGaleri::class))
                ->modalHeading('Unggah Foto Galeri')
                ->modalSubmitActionLabel('Unggah')
                ->schema([
                    FileUpload::make('berkas')->label('Foto')
                        ->helperText('JPG, PNG, atau WebP, paling besar 10 MB per foto. Boleh memilih beberapa sekaligus.')
                        ->multiple()
                        ->maxFiles(20)
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(10240)
                        ->storeFiles(false)
                        ->required(),
                    TextInput::make('nama_kegiatan')->label('Nama Kegiatan')->required()->maxLength(150)->extraInputAttributes(ValidasiPeramban::atribut()),
                    DatePicker::make('tanggal_kegiatan')->label('Tanggal Kegiatan')->native(false)->displayFormat('d/m/Y')->required()->maxDate(today())->default(today()->toDateString()),
                ])
                ->action(function (array $data): void {
                    $foto = JalankanAksi::coba(fn () => app(UnggahFotoGaleri::class)->handle(
                        JalankanAksi::pelaku(), (array) $data['berkas'], (string) $data['nama_kegiatan'], $data['tanggal_kegiatan'],
                    ));
                    Notification::make()->success()->title(count($foto).' foto diunggah.')->send();
                }),
        ];
    }
}
