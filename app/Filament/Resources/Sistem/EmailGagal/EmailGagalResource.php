<?php

namespace App\Filament\Resources\Sistem\EmailGagal;

use App\Actions\Sistem\KirimUlangEmailGagal;
use App\Filament\Resources\Sistem\EmailGagal\Pages\ListEmailGagal;
use App\Filament\Support\AksiBaris;
use App\Models\Sistem\Akun;
use App\Models\Sistem\EmailGagal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Halaman Email gagal (arsi 3): email yang tetap gagal setelah tiga kali percobaan. Admin dapat
 * mengirim ulang setelah penyebabnya diperbaiki. Tanpa tombol tambah, ubah, atau hapus.
 */
class EmailGagalResource extends Resource
{
    protected static ?string $model = EmailGagal::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-mail';

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'email gagal';

    protected static ?string $pluralModelLabel = 'Email Gagal';

    protected static ?string $navigationLabel = 'Email Gagal';

    protected static ?string $slug = 'email-gagal';

    /**
     * Daftar email gagal: terbaru di atas, dengan penerima, jenis, dan alasan.
     */
    public static function table(Table $table): Table
    {
        return AksiBaris::pada(
            $table
                ->modifyQueryUsing(self::hanyaEmail(...))
                ->defaultSort('failed_at', 'desc')
                ->paginated([25, 50])
                ->columns([
                    TextColumn::make('failed_at')
                        ->label('Waktu Gagal')
                        ->dateTime('d/m/Y H:i')
                        ->sortable(),
                    TextColumn::make('penerima')
                        ->label('Penerima')
                        ->state(fn (EmailGagal $email): string => $email->penerima())
                        ->wrap(),
                    TextColumn::make('jenis')
                        ->label('Jenis Email')
                        ->state(fn (EmailGagal $email): string => $email->jenis())
                        ->badge()
                        ->color('gray'),
                    TextColumn::make('alasan')
                        ->label('Alasan Gagal')
                        ->state(fn (EmailGagal $email): string => $email->alasan())
                        ->wrap()
                        ->limit(120)
                        ->tooltip(fn (EmailGagal $email): string => $email->alasan()),
                    TextColumn::make('queue')
                        ->label('Antrean')
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->sortable(),
                ]),
            [
                Action::make('kirimUlang')
                    ->label('Kirim Ulang')
                    ->icon('lucide-refresh-cw')
                    ->requiresConfirmation()
                    ->modalHeading('Kirim Ulang Email Ini?')
                    ->modalDescription('Email dikembalikan ke antrean dan dikirim dalam sekitar satu menit. Lakukan ini setelah penyebab gagalnya diperbaiki, misalnya alamat email penerima sudah dibetulkan.')
                    ->action(function (EmailGagal $record): void {
                        /** @var Akun $akun */
                        $akun = Auth::user();

                        try {
                            app(KirimUlangEmailGagal::class)->handle($akun, $record->uuid);
                        } catch (ValidationException $e) {
                            Notification::make()->danger()->title($e->validator->errors()->first())->send();

                            return;
                        }

                        Notification::make()->success()->title('Email dikembalikan ke antrean.')->send();
                    }),
            ],
        )
            ->emptyStateHeading('Tidak ada email gagal')
            ->emptyStateDescription('Email yang tetap gagal setelah dicoba ulang akan tampil di sini.');
    }

    /**
     * Membatasi daftar pada pekerjaan gagal yang berupa email.
     *
     * @param  Builder<EmailGagal>  $query
     * @return Builder<EmailGagal>
     */
    public static function hanyaEmail(Builder $query): Builder
    {
        return $query->email();
    }

    /**
     * Hanya halaman daftar. Tidak ada halaman tambah, ubah, atau rincian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListEmailGagal::route('/'),
        ];
    }
}
