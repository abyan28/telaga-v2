<?php

namespace App\Filament\Resources\Keuangan\KeringananMurid;

use App\Actions\Keuangan\AjukanKeringananMurid;
use App\Actions\Keuangan\CabutKeringananMurid;
use App\Actions\Keuangan\PutuskanKeringananMurid;
use App\Actions\Keuangan\RingankanTunggakan;
use App\Actions\Keuangan\TerapkanKeringananMurid;
use App\Enums\Keuangan\KategoriKeringanan;
use App\Enums\Keuangan\SasaranKeringanan;
use App\Enums\Keuangan\StatusKeringanan;
use App\Filament\Forms\Select;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Nominal;
use App\Filament\Support\PoinDialog;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\KeringananMurid;
use App\Models\Keuangan\Tagihan;
use App\Policies\Keuangan\KeringananMuridPolicy;
use App\Support\Rupiah;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Kolom dan aksi keringanan per murid (spec 11.14) yang dipakai bersama halaman Keringanan dan tab Keringanan di halaman
 * murid, serta aksi Ringankan Tunggakan. Aturannya di AjukanKeringananMurid, PutuskanKeringananMurid,
 * CabutKeringananMurid, dan RingankanTunggakan.
 */
class AksiKeringanan
{
    /**
     * Kolom tabel keringanan. `$denganMurid` menambah kolom nama murid (halaman Keringanan).
     *
     * @return array<int, TextColumn>
     */
    public static function kolom(bool $denganMurid): array
    {
        return [
            ...($denganMurid ? [TextColumn::make('murid.nama_lengkap')->label('Murid')->weight('bold')->searchable()->sortable()] : []),
            TextColumn::make('sasaran')->label('Berlaku Untuk')->badge()->color('info')
                ->formatStateUsing(fn (SasaranKeringanan $state): string => $state->label())
                ->sortable(query: UrutKolom::menurutEnum('keringanan_murid.sasaran', SasaranKeringanan::class)),
            TextColumn::make('persen')->label('Persen')->suffix('%')->alignEnd()->sortable(),
            TextColumn::make('kategori')->label('Kategori')
                ->formatStateUsing(fn (KategoriKeringanan $state): string => $state->label())
                ->sortable(query: UrutKolom::menurutEnum('keringanan_murid.kategori', KategoriKeringanan::class)),
            TextColumn::make('berlaku_mulai')->label('Masa Berlaku')
                ->state(fn (KeringananMurid $record): string => $record->masaBerlaku())
                ->sortable(),
            TextColumn::make('status')->label('Status')->badge()
                ->state(fn (KeringananMurid $record): string => $record->pencabutanMenunggu() ? 'Pencabutan menunggu' : $record->status->label())
                ->color(fn (KeringananMurid $record): string => $record->pencabutanMenunggu() ? 'warning' : $record->status->warna())
                ->sortable(query: UrutKolom::menurutEnum('keringanan_murid.status', StatusKeringanan::class)),
            TextColumn::make('keterangan')->label('Alasan')->limit(40)->tooltip(fn (KeringananMurid $record): string => $record->keterangan)->searchable()->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('diajukanOleh.nama')->label('Diajukan Oleh')->placeholder('-')->sortable()->toggleable(),
            TextColumn::make('diajukan_pada')->label('Diajukan')->dateTime('d/m/Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('diputuskanOleh.nama')->label('Diputuskan Oleh')->placeholder('-')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    /**
     * Tombol Ajukan Keringanan untuk murid dari `$murid` (dipanggil saat tombol dipakai).
     *
     * @param  Closure(): Murid  $murid
     */
    public static function ajukan(Closure $murid): Action
    {
        return Action::make('ajukanKeringanan')
            ->label(fn (): string => Auth::user()?->can('keringanan.setujui') ? 'Tetapkan Keringanan' : 'Ajukan Keringanan')
            ->icon('lucide-badge-percent')
            ->visible(function () use ($murid): bool {
                $akun = Auth::user();

                return $akun !== null && KeringananMuridPolicy::ajukanUntuk(JalankanAksi::pelaku(), $murid());
            })
            ->modalHeading(fn (): string => "Keringanan untuk {$murid()->nama_lengkap}")
            ->modalDescription(fn (): string => Auth::user()?->can('keringanan.setujui')
                ? 'Keringanan langsung berlaku. Tagihan belum lunas yang termasuk ikut disesuaikan.'
                : 'Keringanan berlaku setelah disetujui Kepala RA. Alasan hanya terlihat staf, wali melihat "Keringanan N%".')
            ->modalSubmitActionLabel(fn (): string => Auth::user()?->can('keringanan.setujui') ? 'Tetapkan' : 'Ajukan')
            ->schema([
                Select::make('sasaran')->label('Berlaku Untuk')->options(SasaranKeringanan::pilihan())->required()->live()
                    ->helperText('Biaya Masuk: uang pangkal, baju seragam, mutu pendidikan, dan SPP Juli. SPP: SPP bulanan.'),
                TextInput::make('persen')->label('Persen Keringanan')->suffix('%')->integer()->minValue(1)->maxValue(99)->required()
                    ->helperText('1 sampai 99. Untuk membebaskan satu tagihan, batalkan tagihannya.')
                    ->extraInputAttributes(ValidasiPeramban::atribut()),
                Select::make('kategori')->label('Kategori')->options(KategoriKeringanan::pilihan())->required(),
                Textarea::make('keterangan')->label('Alasan')->required()->maxLength(500)->extraInputAttributes(ValidasiPeramban::atribut()),
                TextInput::make('berlaku_mulai')->label('Mulai Berlaku (Bulan SPP)')->type('month')
                    ->default(fn (): string => now()->format('Y-m'))
                    ->visible(fn (Get $get): bool => $get('sasaran') === SasaranKeringanan::Spp->value)
                    ->required(fn (Get $get): bool => $get('sasaran') === SasaranKeringanan::Spp->value)
                    ->extraInputAttributes(ValidasiPeramban::atribut()),
                TextInput::make('berlaku_sampai')->label('Berlaku Sampai (Boleh Kosong)')->type('month')
                    ->visible(fn (Get $get): bool => $get('sasaran') === SasaranKeringanan::Spp->value),
            ])
            ->action(function (array $data) use ($murid): void {
                $hasil = JalankanAksi::coba(fn () => app(AjukanKeringananMurid::class)->handle(JalankanAksi::pelaku(), $murid(), $data));
                Notification::make()->success()
                    ->title($hasil->status === StatusKeringanan::Berlaku ? 'Keringanan berlaku.' : 'Pengajuan terkirim ke Kepala RA.')
                    ->send();
            });
    }

    /**
     * Aksi baris keringanan: Setujui, Tolak, Tarik, Ajukan Pencabutan, Setujui Pencabutan, dan Tolak Pencabutan.
     *
     * @return array<int, Action>
     */
    public static function baris(): array
    {
        return [
            Action::make('setujui')
                ->label('Setujui')
                ->icon('lucide-circle-check')
                ->color('success')
                ->visible(fn (KeringananMurid $record): bool => Gate::allows('putuskan', $record))
                ->modalHeading(fn (KeringananMurid $record): string => "Setujui keringanan {$record->label()} untuk {$record->murid->nama_lengkap}?")
                ->modalContent(fn (KeringananMurid $record): View => self::pratinjau($record))
                ->modalWidth(Width::TwoExtraLarge)
                ->schema([Textarea::make('catatan')->label('Catatan (Boleh Kosong)')->maxLength(500)])
                ->modalSubmitActionLabel('Setujui')
                ->modalCancelActionLabel('Kembali')
                ->action(function (KeringananMurid $record, array $data): void {
                    JalankanAksi::coba(fn () => app(PutuskanKeringananMurid::class)->setujui(JalankanAksi::pelaku(), $record, $data['catatan'] ?? null));
                    Notification::make()->success()->title('Keringanan disetujui dan berlaku.')->send();
                }),
            Action::make('tolak')
                ->label('Tolak')
                ->icon('lucide-circle-x')
                ->color('danger')
                ->visible(fn (KeringananMurid $record): bool => Gate::allows('putuskan', $record))
                ->modalHeading(fn (KeringananMurid $record): string => "Tolak keringanan {$record->label()} untuk {$record->murid->nama_lengkap}?")
                ->modalDescription('Pengaju menerima notifikasi portal beserta catatannya.')
                ->schema([Textarea::make('catatan')->label('Catatan Penolakan')->required()->maxLength(500)->extraInputAttributes(ValidasiPeramban::atribut())])
                ->modalSubmitActionLabel('Tolak')
                ->modalCancelActionLabel('Kembali')
                ->action(function (KeringananMurid $record, array $data): void {
                    JalankanAksi::coba(fn () => app(PutuskanKeringananMurid::class)->tolak(JalankanAksi::pelaku(), $record, $data['catatan'] ?? null));
                    Notification::make()->success()->title('Pengajuan ditolak.')->send();
                }),
            Action::make('tarik')
                ->label('Tarik Pengajuan')
                ->icon('lucide-undo-2')
                ->visible(fn (KeringananMurid $record): bool => Gate::allows('tarik', $record))
                ->requiresConfirmation()
                ->modalHeading('Tarik pengajuan ini?')
                ->modalDescription(fn (KeringananMurid $record): string => "Keringanan {$record->label()} untuk {$record->murid->nama_lengkap} tidak jadi diajukan.")
                ->modalSubmitActionLabel('Tarik')
                ->modalCancelActionLabel('Kembali')
                ->action(function (KeringananMurid $record): void {
                    JalankanAksi::coba(fn () => app(AjukanKeringananMurid::class)->tarik(JalankanAksi::pelaku(), $record));
                    Notification::make()->success()->title('Pengajuan ditarik.')->send();
                }),
            Action::make('ajukanCabut')
                ->label(fn (): string => Auth::user()?->can('keringanan.setujui') ? 'Cabut' : 'Ajukan Pencabutan')
                ->icon('lucide-ban')
                ->color('danger')
                ->visible(fn (KeringananMurid $record): bool => Gate::allows('ajukanCabut', $record))
                ->modalHeading(fn (KeringananMurid $record): string => "Cabut keringanan {$record->label()} untuk {$record->murid->nama_lengkap}?")
                ->modalDescription(fn (KeringananMurid $record): string => ($record->sasaran === SasaranKeringanan::Spp
                    ? 'SPP kembali normal mulai bulan berikutnya. '
                    : 'Tagihan Biaya Masuk yang dibuat sesudahnya tidak lagi dipotong. ')
                    .'Tagihan yang sudah disesuaikan tidak berubah.'.(Auth::user()?->can('keringanan.setujui') ? '' : ' Pencabutan berlaku setelah disetujui Kepala RA.'))
                ->schema([Textarea::make('alasan')->label('Alasan Pencabutan')->required()->maxLength(500)->extraInputAttributes(ValidasiPeramban::atribut())])
                ->modalSubmitActionLabel(fn (): string => Auth::user()?->can('keringanan.setujui') ? 'Cabut' : 'Ajukan Pencabutan')
                ->modalCancelActionLabel('Kembali')
                ->action(function (KeringananMurid $record, array $data): void {
                    $hasil = JalankanAksi::coba(fn () => app(CabutKeringananMurid::class)->ajukan(JalankanAksi::pelaku(), $record, $data['alasan'] ?? null));
                    Notification::make()->success()
                        ->title($hasil->status === StatusKeringanan::Berakhir ? 'Keringanan dicabut.' : 'Pengajuan pencabutan terkirim ke Kepala RA.')
                        ->send();
                }),
            Action::make('setujuiCabut')
                ->label('Setujui Pencabutan')
                ->icon('lucide-circle-check')
                ->color('success')
                ->visible(fn (KeringananMurid $record): bool => Gate::allows('putuskanCabut', $record))
                ->requiresConfirmation()
                ->modalHeading(fn (KeringananMurid $record): string => "Cabut keringanan {$record->label()} untuk {$record->murid->nama_lengkap}?")
                ->modalDescription(fn (KeringananMurid $record): string => "Alasan: {$record->alasan_pencabutan}")
                ->modalSubmitActionLabel('Cabut')
                ->modalCancelActionLabel('Kembali')
                ->action(function (KeringananMurid $record): void {
                    JalankanAksi::coba(fn () => app(CabutKeringananMurid::class)->setujui(JalankanAksi::pelaku(), $record));
                    Notification::make()->success()->title('Keringanan dicabut.')->send();
                }),
            Action::make('tolakCabut')
                ->label('Tolak Pencabutan')
                ->icon('lucide-circle-x')
                ->visible(fn (KeringananMurid $record): bool => Gate::allows('putuskanCabut', $record))
                ->modalHeading('Tolak pencabutan ini?')
                ->modalDescription('Keringanan tetap berlaku. Pengaju menerima notifikasi portal beserta catatannya.')
                ->schema([Textarea::make('catatan')->label('Catatan Penolakan')->required()->maxLength(500)->extraInputAttributes(ValidasiPeramban::atribut())])
                ->modalSubmitActionLabel('Tolak Pencabutan')
                ->modalCancelActionLabel('Kembali')
                ->action(function (KeringananMurid $record, array $data): void {
                    JalankanAksi::coba(fn () => app(CabutKeringananMurid::class)->tolak(JalankanAksi::pelaku(), $record, $data['catatan'] ?? null));
                    Notification::make()->success()->title('Pencabutan ditolak. Keringanan tetap berlaku.')->send();
                }),
        ];
    }

    /**
     * Tombol Ringankan Tunggakan untuk murid dari `$murid`: isian sisa yang harus dibayar, alasan, dan pembagian per
     * tagihan yang terisi otomatis dari tagihan terbaru.
     *
     * @param  Closure(): Murid  $murid
     */
    public static function ringankanTunggakan(Closure $murid): Action
    {
        return Action::make('ringankanTunggakan')
            ->label('Ringankan Tunggakan')
            ->icon('lucide-hand-coins')
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('tagihan.keringanan') && app(RingankanTunggakan::class)->tagihan($murid())['ikut']->isNotEmpty())
            ->modalHeading(fn (): string => "Ringankan Tunggakan {$murid()->nama_lengkap}")
            ->modalDescription(PoinDialog::buat([
                'Potongan akan diterapkan mulai dari tagihan terbaru.',
                'Besarnya potongan dapat disesuaikan untuk setiap tagihan.',
                'Jika sisa tagihan menjadi nol, tagihan yang belum pernah dibayar akan dibatalkan, sedangkan tagihan yang sudah dicicil akan berstatus Lunas.',
                'Jumlah pembayaran yang sudah diterima tidak berubah.',
            ]))
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitActionLabel('Simpan Keringanan')
            ->schema(function () use ($murid): array {
                ['ikut' => $ikut, 'tertahan' => $tertahan] = app(RingankanTunggakan::class)->tagihan($murid());
                $total = (int) $ikut->sum(fn (Tagihan $t): int => $t->sisa());
                $isiPembagian = function (Set $set, mixed $sisa) use ($ikut, $total): void {
                    $pengurangan = filter_var($sisa, FILTER_VALIDATE_INT) === false ? 0 : max(0, $total - (int) $sisa);

                    foreach (RingankanTunggakan::bagi($ikut, $pengurangan) as $id => $bagian) {
                        $set("pembagian.{$id}", $bagian);
                    }
                };

                return [
                    TextEntry::make('total')->label('Total Sisa Sekarang')->state(Rupiah::format($total)),
                    ...($tertahan->isEmpty() ? [] : [TextEntry::make('tertahan')->label('Tidak Diikutkan (bukti transfer menunggu verifikasi)')
                        ->state($tertahan->map(fn (Tagihan $t): string => "{$t->nama} ".Rupiah::format($t->sisa()))->implode(', '))]),
                    TextInput::make('sisa')->label('Sisa yang Harus Dibayar')->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)->integer()->minValue(1)->maxValue(max(1, $total - 1))->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Set $set, mixed $state) => $isiPembagian($set, $state))
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
                    Fieldset::make('Pengurangan per Tagihan')->columns(1)->schema($ikut->map(fn (Tagihan $t) => TextInput::make("pembagian.{$t->id}")
                        ->label("{$t->nama} (sisa ".Rupiah::format($t->sisa()).", jatuh tempo {$t->jatuh_tempo->format('d/m/Y')})")
                        ->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)->integer()->minValue(0)->maxValue($t->sisa())->default(0)
                        ->extraInputAttributes(ValidasiPeramban::atribut()))->all()),
                ];
            })
            ->action(function (array $data) use ($murid): void {
                JalankanAksi::coba(fn () => app(RingankanTunggakan::class)->handle(
                    JalankanAksi::pelaku(),
                    $murid(),
                    $data['sisa'] ?? null,
                    $data['alasan'] ?? null,
                    is_array($data['pembagian'] ?? null) ? $data['pembagian'] : null,
                ));
                Notification::make()->success()->title('Tunggakan diringankan.')->send();
            });
    }

    /**
     * Pratinjau tagihan yang disesuaikan dan yang dilewati saat keringanan disetujui.
     */
    private static function pratinjau(KeringananMurid $keringanan): View
    {
        return view('filament.keuangan.pratinjau-keringanan', [
            'keringanan' => $keringanan,
            'rencana' => app(TerapkanKeringananMurid::class)->rencana($keringanan),
        ]);
    }
}
