<?php

namespace App\Filament\Resources\Kesiswaan\Murid\Pages;

use App\Actions\Kesiswaan\EksporEmisMurid;
use App\Enums\Kesiswaan\StatusMurid;
use App\Filament\Resources\Kesiswaan\Murid\MuridResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\TahunAjaran;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Daftar murid dengan tab status dan tombol Tambah Murid.
 */
class DaftarMurid extends ListRecords
{
    use DenganRuteHalaman;

    protected static string $resource = MuridResource::class;

    /**
     * Tombol Ekspor EMIS (pemegang `murid.ekspor`) dan Tambah Murid. Tampilannya dipindah ke bilah alat kartu tabel
     * oleh Datatable.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [$this->aksiEksporEmis(), CreateAction::make()->label('Tambah Murid')];
    }

    /**
     * Jendela Ekspor EMIS (spec 5.4): memilih cakupan status dan kelas, lalu mengunduh berkas Excel dua lembar.
     */
    private function aksiEksporEmis(): Action
    {
        return Action::make('eksporEmis')
            ->label('Ekspor EMIS')
            ->icon('lucide-file-spreadsheet')
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('murid.ekspor'))
            ->modalHeading('Ekspor EMIS Murid')
            ->modalDescription('Berkas Excel dua lembar: Layar EMIS (urutan isian di layar EMIS) dan Daftar Siswa (ringkas seperti ekspor EMIS). Berisi NIK dan data keluarga, jadi simpan dan hapus dengan hati-hati. Setiap ekspor dicatat di log.')
            ->modalSubmitActionLabel('Unduh Excel')
            ->schema([
                Select::make('cakupan')
                    ->label('Murid yang Diekspor')
                    ->options(EksporEmisMurid::pilihanCakupan())
                    ->default(EksporEmisMurid::CAKUPAN_AKTIF)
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
     * Isi halaman hanya tabel. Tab status ada di bilah alat kartu tabel (lihat App\Filament\Support\Datatable).
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }

    /**
     * Tab status: Semua, Calon, Aktif, Lulus, Pindah, dan Keluar, masing-masing dengan jumlahnya
     * (hanya murid yang boleh dilihat akun).
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $jumlah = fn (?StatusMurid $status): int => MuridResource::getEloquentQuery()
            ->when($status !== null, fn (Builder $kueri) => $kueri->where('status', $status))
            ->count();

        $tab = ['semua' => Tab::make('Semua')->badge($jumlah(null))];

        foreach (StatusMurid::cases() as $status) {
            $tab[$status->value] = Tab::make($status->label())
                ->badge($jumlah($status))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tab;
    }

    /**
     * Tab awal: murid Aktif, karena itulah yang paling sering dicari.
     */
    public function getDefaultActiveTab(): string|int|null
    {
        return StatusMurid::Aktif->value;
    }
}
