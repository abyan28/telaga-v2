<?php

namespace App\Filament\Resources\Kesiswaan\Murid\RelationManagers;

use App\Actions\Kesiswaan\HapusPenempatan;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\PenempatanKelas;
use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Riwayat kelas murid di halaman Lihat: kelas, tahun ajaran, dan tanggalnya. Penempatan yang salah dihapus dari sini.
 */
class PenempatanRelationManager extends RelationManager
{
    protected static string $relationship = 'penempatan';

    protected static ?string $title = 'Riwayat Kelas';

    /**
     * Daftar riwayat bisa dibuka pemegang izin lihat, dan tombol hapus tetap diperiksa lewat izin ubah.
     */
    public function isReadOnly(): bool
    {
        return false;
    }

    /**
     * Riwayat kelas boleh dilihat siapa pun yang boleh melihat murid.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('view', $ownerRecord);
    }

    /**
     * Tabel riwayat: yang terbaru di atas.
     */
    public function table(Table $table): Table
    {
        return AksiBaris::pada(
            $table
                ->defaultSort('tanggal_mulai', 'desc')
                ->modifyQueryUsing(fn ($query) => $query->with(['murid', 'kelas.tahunAjaran']))
                ->columns([
                    TextColumn::make('kelas.nama')->label('Kelas')->weight('bold')->sortable(),
                    TextColumn::make('kelas.tahunAjaran.nama')->label('Tahun Ajaran')
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => Kelas::query()
                            ->join('tahun_ajaran', 'tahun_ajaran.id', '=', 'kelas.tahun_ajaran_id')
                            ->whereColumn('kelas.id', 'penempatan_kelas.kelas_id')
                            ->select('tahun_ajaran.tanggal_mulai'))),
                    TextColumn::make('tanggal_mulai')->label('Mulai')->date('d/m/Y')->sortable(),
                    TextColumn::make('tanggal_selesai')->label('Hari Terakhir')->date('d/m/Y')->placeholder('Masih berlaku')->sortable(),
                ])
                ->emptyStateHeading('Belum ditempatkan di kelas'),
            [
                DeleteAction::make()
                    ->visible(fn (PenempatanKelas $record): bool => Gate::allows('kelola', $record->murid) && ! $record->kelas->tahunAjaran->terkunci())
                    ->modalHeading('Hapus penempatan ini?')
                    ->modalDescription('Gunakan hanya jika penempatan kelas tercatat secara keliru. Jika murid sebelumnya dipindahkan dari kelas lain, sistem akan mengembalikannya ke kelas tersebut. Tindakan ini dicatat dalam Log Aktivitas.')
                    ->using(function (PenempatanKelas $record): bool {
                        JalankanAksi::coba(fn () => app(HapusPenempatan::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        );
    }
}
