<?php

namespace App\Filament\Resources\Keuangan\SaldoTabungan\Pages;

use App\Actions\Keuangan\SetoranLangsung;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Resources\Keuangan\SaldoTabungan\SaldoTabunganResource;
use App\Filament\Resources\Keuangan\Tagihan\TagihanResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Nominal;
use App\Filament\Support\ValidasiPeramban;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar saldo tabungan dengan tombol Setoran Langsung.
 */
class ManageSaldoTabungan extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = SaldoTabunganResource::class;

    /**
     * Tombol Setoran Langsung untuk pemegang `tabungan.transaksi`.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('setoranLangsung')
                ->label('Setoran Langsung')
                ->icon('lucide-plus')
                ->visible(fn (): bool => Gate::allows('tabungan.transaksi'))
                ->modalHeading('Setoran Langsung')
                ->modalDescription('Untuk wali yang menyetor ke kantor. Setoran ini langsung Diterima dan saldo bertambah.')
                ->modalSubmitActionLabel('Simpan Setoran')
                ->schema([
                    TagihanResource::pilihanMurid('murid_id', 'Murid')->required(),
                    DatePicker::make('tanggal')->label('Tanggal')->native(false)->displayFormat('d/m/Y')->default(today())->maxDate(today())->required(),
                    TextInput::make('nominal')->label('Nominal')->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)->integer()->minValue(1)->required()->extraInputAttributes(ValidasiPeramban::atribut()),
                    Select::make('akun_kas_id')->label('Akun Kas')->options(SaldoTabunganResource::pilihanAkun())->default(SaldoTabunganResource::akunBawaan())->required(),
                    TextInput::make('keterangan')->label('Keterangan')->maxLength(255),
                ])
                ->action(function (array $data): void {
                    JalankanAksi::coba(fn () => app(SetoranLangsung::class)->handle(JalankanAksi::pelaku(), $data));
                    Notification::make()->success()->title('Setoran langsung dicatat.')->send();
                }),
        ];
    }
}
