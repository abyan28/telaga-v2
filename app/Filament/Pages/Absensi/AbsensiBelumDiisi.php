<?php

namespace App\Filament\Pages\Absensi;

use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\DenganKalenderBulan;
use App\Models\Sistem\Akun;
use App\Support\Absensi\RekapAbsensi;
use App\Support\Kalender\KalenderBelumDiisi;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Halaman Belum Diisi (alur 8, Absensi yang belum diisi; spec 6.2 dan 14.19): kalender bulanan berisi jumlah kelas dan
 * tanggal hari efektif yang absensinya belum disimpan. Operator dan Kepala RA melihat semua kelas, wali kelas hanya
 * kelasnya sendiri. Satu bulan dibaca sekali, tanpa batas jumlah baris.
 */
class AbsensiBelumDiisi extends Page
{
    use DenganKalenderBulan;

    protected static string|UnitEnum|null $navigationGroup = 'Absensi';

    protected static ?string $title = 'Absensi Belum Diisi';

    protected static ?string $navigationLabel = 'Belum Diisi';

    protected static ?string $slug = 'absensi-belum-diisi';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-calendar-clock';

    protected static ?int $navigationSort = 2;

    /**
     * Terbuka untuk pemegang `absensi.lihat`, `absensi.koreksi`, atau `absensi.catat_kelas` (wali kelas).
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && RekapAbsensi::kelasUntuk($akun, hanyaWaliKelas: true) !== null;
    }

    /**
     * Rute lengkap dengan Beranda di awal.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        return [Beranda::getUrl() => 'Beranda'] + parent::getBreadcrumbs();
    }

    /**
     * Isi halaman: daftar kelas dan tanggal yang belum diisi.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.absensi.belum-diisi')->viewData(fn (): array => $this->data()),
        ]);
    }

    /**
     * Bulan paling akhir yang dapat dibuka adalah bulan ini, karena hari ke depan belum dapat dihitung Belum diisi.
     *
     * @return array{0: string|null, 1: string|null}
     */
    protected function batasBulanKalender(string $properti): array
    {
        return [null, today()->format('Y-m')];
    }

    /**
     * Data kalender satu bulan untuk kelas yang boleh dilihat akun, dan tanda apakah akun boleh langsung mengisinya.
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        $akun = Auth::user();
        $kelas = $akun instanceof Akun ? RekapAbsensi::kelasUntuk($akun, hanyaWaliKelas: true) : null;
        $bulan = $this->awalBulanKalender();
        $idKelas = $kelas === null ? [] : $kelas->pluck('id')->map(fn ($id): int => (int) $id)->all();

        return [
            'bulan' => $bulan,
            'maks' => today()->format('Y-m'),
            'bisaMengisi' => $akun instanceof Akun && ($akun->can('absensi.koreksi') || $akun->can('absensi.catat_kelas')),
            ...($idKelas === [] ? ['sel' => [], 'ket' => [], 'jumlah' => 0] : app(KalenderBelumDiisi::class)->susun($bulan, $idKelas)),
        ];
    }
}
