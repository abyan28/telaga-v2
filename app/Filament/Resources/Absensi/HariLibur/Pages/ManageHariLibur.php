<?php

namespace App\Filament\Resources\Absensi\HariLibur\Pages;

use App\Actions\Absensi\SimpanHariLibur;
use App\Filament\Resources\Absensi\HariLibur\HariLiburResource;
use App\Filament\Support\DenganKalenderBulan;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Absensi\HariLibur;
use App\Support\Kalender\KalenderLibur;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;

/**
 * Halaman Hari Libur: tampilan Kalender (bawaan, Task 14.19) dan Daftar, dengan tombol Tambah Hari Libur.
 * Klik tanggal kosong di kalender membuka jendela Tambah dengan tanggal terisi; Ubah dan Hapus memakai aksi tabel yang sama.
 */
class ManageHariLibur extends ManageRecords
{
    use DenganKalenderBulan;
    use DenganRuteHalaman;

    protected static string $resource = HariLiburResource::class;

    /** Tampilan yang dibuka: `kalender` atau `daftar`. */
    #[Url(as: 'tampilan')]
    public string $tampilan = 'kalender';

    /**
     * Tampilan yang berlaku; nilai selain `daftar` berarti kalender.
     */
    public function tampilanAktif(): string
    {
        return $this->tampilan === 'daftar' ? 'daftar' : 'kalender';
    }

    /**
     * Tombol Tambah Hari Libur. Tanggal yang dikirim dari kalender (`tanggal`) mengisi Tanggal Mulai dan Selesai.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Hari Libur')
                ->modalHeading('Tambah Hari Libur')
                ->schema(HariLiburResource::formulir())
                ->fillForm(function (array $arguments): array {
                    $tanggal = $arguments['tanggal'] ?? null;

                    if (! is_string($tanggal) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) !== 1 || Carbon::createFromFormat('Y-m-d', $tanggal)?->toDateString() !== $tanggal) {
                        return [];
                    }

                    return ['tanggal_mulai' => $tanggal, 'tanggal_selesai' => $tanggal];
                })
                ->using(function (array $data): HariLibur {
                    $hapus = (bool) ($data['hapus_absensi'] ?? false);
                    unset($data['hapus_absensi']);

                    return JalankanAksi::coba(fn () => app(SimpanHariLibur::class)->handle(JalankanAksi::pelaku(), $data, null, $hapus));
                })
                ->successNotificationTitle('Hari libur ditambahkan.'),
        ];
    }

    /**
     * Isi halaman: pilihan tampilan, lalu kalender atau tabel daftar.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.absensi.hari-libur-tampilan'),
            View::make('filament.absensi.hari-libur-kalender')
                ->viewData(fn (): array => $this->dataKalender())
                ->visible(fn (): bool => $this->tampilanAktif() === 'kalender'),
            EmbeddedTable::make()->visible(fn (): bool => $this->tampilanAktif() === 'daftar'),
        ]);
    }

    /**
     * Data kalender satu bulan: sel dan keterangan, serta izin akun untuk tombol di kartu keterangan.
     *
     * @return array<string, mixed>
     */
    public function dataKalender(): array
    {
        $bulan = $this->awalBulanKalender();
        $bisaTambah = HariLiburResource::canCreate();

        return [
            'bulan' => $bulan,
            'bisaTambah' => $bisaTambah,
            ...app(KalenderLibur::class)->susun($bulan, $bisaTambah),
            'bisaUbah' => fn (HariLibur $libur): bool => Gate::allows('update', $libur),
            'bisaHapus' => fn (HariLibur $libur): bool => Gate::allows('delete', $libur),
        ];
    }
}
