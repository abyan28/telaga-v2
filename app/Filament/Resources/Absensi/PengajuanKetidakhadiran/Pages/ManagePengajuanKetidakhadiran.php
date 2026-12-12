<?php

namespace App\Filament\Resources\Absensi\PengajuanKetidakhadiran\Pages;

use App\Actions\Absensi\AjukanKetidakhadiran;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Filament\Resources\Absensi\PengajuanKetidakhadiran\PengajuanKetidakhadiranResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Absensi\PengajuanKetidakhadiran;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar pengajuan ketidakhadiran dengan tab status dan tombol Ajukan Ketidakhadiran.
 */
class ManagePengajuanKetidakhadiran extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PengajuanKetidakhadiranResource::class;

    /**
     * Pemroses mulai dari tab Menunggu, pegawai lain mulai dari Semua.
     */
    public function getTabs(): array
    {
        $dasar = fn (): Builder => PengajuanKetidakhadiranResource::getEloquentQuery();
        $menunggu = Tab::make('Menunggu')->badge($dasar()->menunggu()->count())->modifyQueryUsing(fn (Builder $query) => $query->where('status', StatusPengajuanIzin::Diajukan));
        $tab = Auth::user()?->can('absensi_pegawai.proses_pengajuan') ? ['menunggu' => $menunggu] : ['semua' => Tab::make('Semua'), 'menunggu' => $menunggu];

        foreach ([StatusPengajuanIzin::Diterima, StatusPengajuanIzin::Ditolak, StatusPengajuanIzin::Dibatalkan] as $status) {
            $tab[$status->value] = Tab::make($status->label())->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        $tab['semua'] ??= Tab::make('Semua');

        return $tab;
    }

    /**
     * Tombol Ajukan Ketidakhadiran untuk pegawai wajib absen.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('ajukan')
                ->label('Ajukan Ketidakhadiran')
                ->icon('lucide-calendar-plus')
                ->visible(fn (): bool => Gate::allows('create', PengajuanKetidakhadiran::class))
                ->modalHeading('Ajukan Ketidakhadiran')
                ->modalDescription(fn (): string => Auth::user()?->can('absensi_pegawai.proses_pengajuan')
                    ? 'Pengajuan Anda langsung diterima dan dicatat.'
                    : 'Diproses Kepala RA. Anda menerima notifikasi portal.')
                ->modalSubmitActionLabel('Ajukan')
                ->schema([
                    Select::make('jenis_ketidakhadiran_id')->label('Jenis')->required()->options(fn (): array => JenisKetidakhadiran::pilihan()),
                    DatePicker::make('tanggal_mulai')->label('Tanggal Mulai')->native(false)->displayFormat('d/m/Y')->required()
                        ->minDate(fn () => today()->subDays(AjukanKetidakhadiran::BATAS_MUNDUR))->default(fn (): string => today()->toDateString()),
                    DatePicker::make('tanggal_selesai')->label('Tanggal Selesai')->native(false)->displayFormat('d/m/Y')->required()->afterOrEqual('tanggal_mulai')
                        ->validationMessages(['after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.'])
                        ->default(fn (): string => today()->toDateString()),
                    Textarea::make('keterangan')->label('Keterangan')->placeholder('Demam')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
                    PengajuanKetidakhadiranResource::isianBukti()->helperText('Wajib untuk Sakit lebih dari 3 hari kerja, dan boleh diunggah menyusul. Foto atau PDF, paling besar 5 MB.'),
                ])
                ->action(function (array $data): void {
                    $berkas = PengajuanKetidakhadiranResource::berkasDari($data['lampiran'] ?? null);
                    unset($data['lampiran']);

                    $pengajuan = JalankanAksi::coba(fn () => app(AjukanKetidakhadiran::class)->handle(JalankanAksi::pelaku(), $data, $berkas));
                    Notification::make()->success()
                        ->title($pengajuan->status === StatusPengajuanIzin::Diterima ? 'Ketidakhadiran dicatat.' : 'Pengajuan terkirim.')
                        ->send();
                }),
        ];
    }

    /**
     * Isi halaman hanya tabel.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }
}
