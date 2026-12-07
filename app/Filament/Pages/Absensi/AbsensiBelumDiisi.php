<?php

namespace App\Filament\Pages\Absensi;

use App\Filament\Pages\Beranda\Beranda;
use App\Models\Kesiswaan\Kelas;
use App\Models\Sistem\Akun;
use App\Support\Absensi\RekapAbsensi;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Halaman Belum Diisi (alur 8, Absensi yang belum diisi; spec 6.2): kelas dan tanggal hari efektif yang absensinya
 * belum disimpan. Operator dan Kepala RA melihat semua kelas, wali kelas hanya kelasnya sendiri.
 */
class AbsensiBelumDiisi extends Page
{
    /** Batas baris yang ditampilkan, terbaru dulu. */
    public const BATAS = 200;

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
     * Daftar Belum diisi untuk kelas yang boleh dilihat akun, dan tanda apakah akun boleh langsung mengisinya.
     *
     * @return array{daftar: list<array{kelas: Kelas, tanggal: Carbon}>, terpotong: bool, bisaMengisi: bool}
     */
    public function data(): array
    {
        $akun = Auth::user();
        $kelas = $akun instanceof Akun ? RekapAbsensi::kelasUntuk($akun, hanyaWaliKelas: true) : null;
        $daftar = $kelas === null ? [] : app(RekapAbsensi::class)->belumDiisi($kelas->pluck('id')->map(fn ($id): int => (int) $id)->all());

        return [
            'daftar' => array_slice($daftar, 0, self::BATAS),
            'terpotong' => count($daftar) > self::BATAS,
            'bisaMengisi' => $akun instanceof Akun && ($akun->can('absensi.koreksi') || $akun->can('absensi.catat_kelas')),
        ];
    }
}
