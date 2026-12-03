<?php

namespace App\Filament\Resources\Keuangan\TutupBuku;

use App\Actions\Keuangan\BukaBulan;
use App\Filament\Clusters\MenuKas;
use App\Filament\Resources\Keuangan\TutupBuku\Pages\ManageTutupBuku;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Models\Keuangan\TutupBuku;
use App\Support\Keuangan\TutupBukuBulanan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;

/**
 * Halaman Tutup Buku (alur 7, Tutup buku bulanan; spec 3.6): daftar bulan yang sudah ditutup, tombol Tutup Buku untuk
 * bulan berikutnya beserta pemeriksaannya, dan Buka Kembali untuk bulan terakhir. Semua aturan ada di action.
 */
class TutupBukuResource extends Resource
{
    protected static ?string $model = TutupBuku::class;

    protected static ?string $cluster = MenuKas::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-book-lock';

    protected static ?string $modelLabel = 'tutup buku';

    protected static ?string $pluralModelLabel = 'Tutup Buku';

    protected static ?string $navigationLabel = 'Tutup Buku';

    protected static ?string $slug = 'tutup-buku';

    protected static ?int $navigationSort = 4;

    /**
     * Daftar bulan yang ditutup, terbaru di atas. Barisnya sedikit, jadi bilah alat hanya tombol tutup buku.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('bulan', 'desc')
                ->modifyQueryUsing(fn (Builder $query) => $query->with('ditutupOleh'))
                ->columns([
                    TextColumn::make('bulan')
                        ->label('Bulan')
                        ->weight('bold')
                        ->formatStateUsing(fn (TutupBuku $record): string => $record->bulan->translatedFormat('F Y'))
                        ->sortable(),
                    TextColumn::make('ditutupOleh.nama')->label('Ditutup Oleh')->placeholder('-')->sortable(),
                    TextColumn::make('ditutup_pada')->label('Ditutup Pada')->dateTime('d/m/Y H:i')->sortable(),
                ]),
            [
                Action::make('bukaKembali')
                    ->label('Buka Kembali')
                    ->icon('lucide-lock-open')
                    ->color('danger')
                    ->visible(fn (TutupBuku $record): bool => Gate::allows('delete', $record) && self::terakhir($record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (TutupBuku $record): string => 'Buka Kembali '.$record->bulan->translatedFormat('F Y').'?')
                    ->modalDescription('Catatan baru dapat diberi tanggal di bulan ini lagi, sehingga laporan bulan ini dapat berubah. Pembukaan dicatat di log aktivitas.')
                    ->modalSubmitActionLabel('Buka Kembali')
                    ->action(function (TutupBuku $record): void {
                        JalankanAksi::coba(fn () => app(BukaBulan::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title('Buku bulan '.$record->bulan->translatedFormat('F Y').' dibuka kembali.')->send();
                    }),
            ],
        ), Datatable::MODE_TAMBAH)
            ->emptyStateHeading('Belum ada bulan yang ditutup')
            ->emptyStateDescription('Tutup buku setiap bulan setelah semua catatan kas dan tabungan bulan itu selesai diketik.');
    }

    /**
     * Apakah baris ini bulan terakhir yang ditutup. Hanya bulan itu yang dapat dibuka kembali.
     */
    private static function terakhir(TutupBuku $record): bool
    {
        $terakhir = app(TutupBukuBulanan::class)->terakhirDitutup();

        return $terakhir !== null && $record->bulan->equalTo($terakhir);
    }

    /**
     * Isi dialog Tutup Buku: akibat penutupan dan peringatan pemeriksaan sebagai daftar.
     */
    public static function isiDialogTutup(Carbon $bulan): HtmlString
    {
        $peringatan = app(TutupBukuBulanan::class)->peringatan($bulan);
        $nama = $bulan->translatedFormat('F Y');

        $html = '<p>'.e("Setelah ditutup, catatan kas dan tabungan baru tidak dapat diberi tanggal di bulan {$nama}. Pembatalan catatan bulan ini dicatat dengan tanggal hari pembatalan.").'</p>';

        $html .= $peringatan === []
            ? '<p class="mt-2">'.e('Pemeriksaan: tidak ada bukti transfer yang menunggu verifikasi atau setoran tabungan yang belum diposting di bulan ini.').'</p>'
            : '<p class="mt-2 font-semibold">Perhatian:</p><ul class="mt-1 list-disc ps-5 text-start">'
                .implode('', array_map(fn (string $baris): string => '<li>'.e($baris).'</li>', $peringatan))
                .'</ul>';

        return new HtmlString($html);
    }

    /**
     * Satu halaman daftar.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageTutupBuku::route('/'),
        ];
    }
}
