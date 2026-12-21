<?php

namespace App\Filament\Pages\Keuangan;

use App\Filament\Clusters\MenuKas;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\PilihanPeriodeLaporan;
use App\Models\Sistem\Akun;
use App\Policies\Keuangan\TransaksiKasPolicy;
use App\Support\Beranda\BerandaBendahara;
use App\Support\Beranda\ButirBeranda;
use App\Support\Keuangan\RekapTunggakan as RekapTunggakanData;
use App\Support\Keuangan\RingkasanKeuangan as Ringkasan;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman Ringkasan keuangan (alur 7, Ringkasan; Task 14.11): saldo tiap akun kas, uang milik sekolah, uang masuk dan
 * keluar periode, serta butir yang perlu ditindaklanjuti. Hanya melihat; hitungannya ada di
 * App\Support\Keuangan\RingkasanKeuangan.
 *
 * @property-read Schema $form
 */
class RingkasanKeuangan extends Page
{
    protected static ?string $cluster = MenuKas::class;

    protected static ?string $title = 'Ringkasan';

    protected static ?string $navigationLabel = 'Ringkasan';

    protected static ?string $slug = 'ringkasan';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-layout-dashboard';

    protected static ?int $navigationSort = 0;

    /**
     * Pilihan periode: `periode` dan `nilai` (PeriodeLaporan).
     *
     * @var array<string, mixed>
     */
    public ?array $data = [];

    /**
     * Terbuka untuk pemegang `laporan_keuangan.lihat`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->can('laporan_keuangan.lihat');
    }

    /**
     * Keterangan di bawah judul kartu judul.
     */
    public function getSubheading(): ?string
    {
        return 'Posisi uang sekolah per akun kas, uang masuk dan keluar, serta hal yang perlu ditindaklanjuti.';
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
     * Mengisi bulan ini.
     */
    public function mount(): void
    {
        $this->form->fill(PilihanPeriodeLaporan::bawaan());
    }

    /**
     * Pilihan periode ringkasan.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(['default' => 1, 'sm' => 2])
            ->components(PilihanPeriodeLaporan::isian());
    }

    /**
     * Isi halaman: pilihan periode, lalu ringkasannya.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('form'),
            View::make('filament.keuangan.ringkasan')->viewData(fn (): array => $this->tampilan()),
        ]);
    }

    /**
     * Bahan tampilan: angka ringkasan, kartu strip, dan butir tindak lanjut sesuai izin akun.
     *
     * @return array<string, mixed>
     */
    public function tampilan(): array
    {
        $periode = PilihanPeriodeLaporan::periode($this->data);
        $ringkasan = (new Ringkasan)->handle($periode);
        $akun = Auth::user();

        return [
            'periode' => $periode,
            'ringkasan' => $ringkasan,
            'kartu' => self::kartu($ringkasan),
            'butir' => $akun instanceof Akun ? $this->butirTindakLanjut($akun) : [],
            'bolehMutasi' => $akun instanceof Akun && TransaksiKasPolicy::bolehMelihat($akun),
        ];
    }

    /**
     * Lima kartu strip: uang milik sekolah, tabungan murid, uang masuk, uang keluar, dan arus kas bersih.
     *
     * @param  array<string, mixed>  $ringkasan
     * @return list<array<string, string>>
     */
    public static function kartu(array $ringkasan): array
    {
        $bersih = (int) $ringkasan['arusBersih'];

        return [
            ['kunci' => 'uang-sekolah', 'judul' => 'Uang Milik Sekolah', 'nilai' => Rupiah::format($ringkasan['uangSekolah']), 'ikon' => 'lucide-landmark', 'keterangan' => 'Saldo semua akun dikurangi tabungan murid'],
            ['kunci' => 'tabungan', 'judul' => 'Tabungan Murid', 'nilai' => Rupiah::format($ringkasan['saldoTabungan']), 'ikon' => 'lucide-vault', 'keterangan' => 'Titipan, bukan uang sekolah'],
            ['kunci' => 'masuk', 'judul' => 'Uang Masuk', 'nilai' => '+'.Rupiah::format($ringkasan['masuk']), 'ikon' => 'lucide-arrow-down-left', 'warna' => 'success'],
            ['kunci' => 'keluar', 'judul' => 'Uang Keluar', 'nilai' => '−'.Rupiah::format($ringkasan['keluar']), 'ikon' => 'lucide-arrow-up-right', 'warna' => 'danger'],
            ['kunci' => 'arus-bersih', 'judul' => 'Arus Kas Bersih', 'nilai' => ($bersih >= 0 ? '+' : '−').Rupiah::format(abs($bersih)), 'ikon' => 'lucide-scale', 'warna' => $bersih >= 0 ? 'success' : 'danger', 'keterangan' => 'Uang masuk dikurangi uang keluar'],
        ];
    }

    /**
     * Butir "Perlu Ditindaklanjuti": tiga butir yang sama dengan Beranda Bendahara (bukti transfer, setoran tabungan,
     * SPP belum ditagih) dan tunggakan lewat jatuh tempo. Setiap butir hanya untuk akun yang berizin atas halaman tujuannya.
     *
     * @return list<ButirBeranda>
     */
    private function butirTindakLanjut(Akun $akun): array
    {
        $dariBeranda = app(BerandaBendahara::class)->bagian($akun)->butir ?? [];
        $tunggakan = (new RekapTunggakanData)->ringkasan();

        $butirTunggakan = new ButirBeranda(
            'Tunggakan lewat jatuh tempo',
            null,
            RekapTunggakan::getUrl(),
            $tunggakan['tagihan'] === 0 ? 'Tidak ada tunggakan.' : number_format($tunggakan['anak'], 0, ',', '.').' anak dan '.number_format($tunggakan['tagihan'], 0, ',', '.').' tagihan belum lunas.',
            $tunggakan['tagihan'] === 0 ? 'Lengkap' : Rupiah::format($tunggakan['total']),
            peringatan: $tunggakan['tagihan'] > 0,
        );

        return [...$dariBeranda, $butirTunggakan];
    }
}
