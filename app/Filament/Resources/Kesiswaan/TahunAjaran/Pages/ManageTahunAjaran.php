<?php

namespace App\Filament\Resources\Kesiswaan\TahunAjaran\Pages;

use App\Actions\Kesiswaan\SalinStrukturKelas;
use App\Actions\Kesiswaan\SimpanTahunAjaran;
use App\Actions\Kesiswaan\UsulanTahunAjaranBerikutnya;
use App\Filament\Resources\Kesiswaan\TahunAjaran\TahunAjaranResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Kesiswaan\TahunAjaran;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar tahun ajaran dengan dua tombol: Tambah (kosong) dan "Buat tahun ajaran berikutnya" (terisi usulan).
 */
class ManageTahunAjaran extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = TahunAjaranResource::class;

    /**
     * Tombol di kanan atas: tahun ajaran berikutnya dari usulan, dan tambah dari isian kosong.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('berikutnya')
                ->modalWidth(Width::TwoExtraLarge)
                ->label('Buat Tahun Ajaran Berikutnya')
                ->icon('lucide-sparkles')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('create', TahunAjaran::class) && app(UsulanTahunAjaranBerikutnya::class)->dasar() !== null)
                ->modalHeading('Buat Tahun Ajaran Berikutnya')
                ->modalDescription('Nama dan tanggal diusulkan dari tahun ajaran sebelumnya. Semuanya dapat diubah sebelum disimpan.')
                ->modalSubmitActionLabel('Simpan')
                ->schema([
                    ...TahunAjaranResource::formulir(),
                    Toggle::make('salin_kelas')
                        ->label('Salin Struktur Kelas Tahun Sebelumnya (Tanpa Murid dan Guru)')
                        ->default(true),
                ])
                ->fillForm(fn (): array => app(UsulanTahunAjaranBerikutnya::class)->handle(JalankanAksi::pelaku()) + ['salin_kelas' => true])
                ->action(function (array $data): void {
                    $pelaku = JalankanAksi::pelaku();
                    $dasar = app(UsulanTahunAjaranBerikutnya::class)->dasar();
                    $salin = (bool) ($data['salin_kelas'] ?? false);
                    unset($data['salin_kelas']);

                    $jumlah = JalankanAksi::coba(fn (): int => DB::transaction(function () use ($pelaku, $data, $dasar, $salin): int {
                        $tahun = app(SimpanTahunAjaran::class)->handle($pelaku, $data);

                        return $salin && $dasar !== null ? app(SalinStrukturKelas::class)->handle($pelaku, $dasar, $tahun) : 0;
                    }));

                    Notification::make()
                        ->success()
                        ->title('Tahun ajaran dibuat dengan status Disiapkan.')
                        ->body($salin ? "{$jumlah} kelas disalin." : null)
                        ->send();
                }),
            CreateAction::make()
                ->modalWidth(Width::TwoExtraLarge)
                ->label('Tambah Tahun Ajaran')
                ->modalHeading('Tambah Tahun Ajaran')
                ->schema(TahunAjaranResource::formulir())
                ->using(function (array $data): TahunAjaran {
                    return JalankanAksi::coba(fn () => app(SimpanTahunAjaran::class)->handle(JalankanAksi::pelaku(), $data));
                })
                ->successNotificationTitle('Tahun ajaran dibuat dengan status Disiapkan.'),
        ];
    }
}
