<?php

namespace App\Filament\Pages\Absensi;

use App\Actions\Absensi\CatatAbsenPegawai;
use App\Enums\Sistem\KunciPengaturan;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Resources\Absensi\PengajuanKetidakhadiran\PengajuanKetidakhadiranResource;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\DenganKalenderBulan;
use App\Filament\Support\JalankanAksi;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Sistem\Akun;
use App\Support\Absensi\KalenderSekolah;
use App\Support\Absensi\RekapPegawai;
use App\Support\Kalender\KalenderPegawai;
use App\Support\Pengaturan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman Absen Saya (alur 10, arsi 7): tombol Masuk dan Pulang dengan cek lokasi dari ponsel. Hanya untuk akun yang
 * ditandai wajib absen. Lokasi dibaca peramban saat tombol ditekan, lalu diperiksa server di CatatAbsenPegawai.
 */
class AbsenSaya extends Page
{
    use DenganAksiDiKartu;
    use DenganKalenderBulan;

    protected static ?string $title = 'Absen Saya';

    protected static ?string $navigationLabel = 'Absen Saya';

    protected static ?string $slug = 'absen-saya';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-map-pin-check';

    protected static ?int $navigationSort = 1;

    /**
     * Bulan paling akhir yang dapat dibuka adalah bulan ini.
     *
     * @return array{0: string|null, 1: string|null}
     */
    protected function batasBulanKalender(string $properti): array
    {
        return [null, today()->format('Y-m')];
    }

    /**
     * Terbuka hanya untuk akun yang ditandai wajib absen.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->wajib_absen;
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
     * Isi halaman: satu tampilan berisi keadaan hari ini dan tombolnya.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.absensi.absen-saya')->viewData(fn (): array => $this->keadaan()),
            View::make('filament.absensi.absensi-saya-bulanan')->viewData(fn (): array => $this->rincianBulan()),
        ]);
    }

    /**
     * Keadaan hari ini untuk ditampilkan.
     *
     * @return array<string, mixed>
     */
    public function keadaan(): array
    {
        $kalender = app(KalenderSekolah::class);
        $catatan = AbsensiPegawai::query()->with('titikMasuk')->where('akun_id', Auth::id())->whereDate('tanggal', today())->first();
        $hariKerja = $kalender->hariKerja(today());

        return [
            'tanggal' => today()->locale('id')->translatedFormat('l, j F Y'),
            'hariKerja' => $hariKerja,
            'resmi' => $kalender->jamKerja(today()),
            'catatan' => $catatan,
            'ponselAktif' => (bool) app(Pengaturan::class)->ambil(KunciPengaturan::AbsenPonselAktif),
            'bolehMasuk' => $hariKerja && $catatan === null,
            'bolehPulang' => $hariKerja && $catatan?->jam_masuk !== null && $catatan->jam_pulang === null,
        ];
    }

    /**
     * Tombol ke halaman pengajuan ketidakhadiran.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('pengajuan')
                ->label('Pengajuan Ketidakhadiran')
                ->icon('lucide-calendar-clock')
                ->color('gray')
                ->url(fn (): string => PengajuanKetidakhadiranResource::getUrl()),
        ];
    }

    /**
     * Rekap dan kalender satu bulan milik akun sendiri (alur 10, Yang dilihat pegawai; Task 14.19).
     *
     * @return array<string, mixed>
     */
    public function rincianBulan(): array
    {
        $bulan = $this->awalBulanKalender();
        $kalender = app(KalenderPegawai::class)->susun(JalankanAksi::pelaku(), $bulan);
        $jumlah = RekapPegawai::jumlah($kalender['hari']);
        $namaJenis = JenisKetidakhadiran::query()->orderBy('id')->pluck('nama', 'id')->all();
        $angka = [
            'Hari kerja' => $jumlah['hari_kerja'],
            'Hadir' => $jumlah['hadir'],
            RekapPegawai::TERLAMBAT => $jumlah['terlambat'],
            RekapPegawai::PULANG_CEPAT => $jumlah['pulang_cepat'],
            RekapPegawai::TIDAK_PULANG => $jumlah['tidak_pulang'],
            'Tanpa keterangan' => $jumlah['tanpa_keterangan'],
        ];

        foreach ($jumlah['jenis'] as $id => $n) {
            $angka[$namaJenis[$id] ?? 'Lainnya'] = $n;
        }

        return ['bulan' => $bulan, 'maks' => today()->format('Y-m'), 'angka' => $angka, 'sel' => $kalender['sel'], 'ket' => $kalender['ket'], 'jenis' => $kalender['jenis']];
    }

    /**
     * Dipanggil peramban setelah lokasi terbaca. Penolakan tampil sebagai pemberitahuan.
     */
    public function absen(string $arah, mixed $lintang = null, mixed $bujur = null, mixed $akurasi = null): void
    {
        try {
            $catatan = JalankanAksi::coba(fn () => app(CatatAbsenPegawai::class)->handle(JalankanAksi::pelaku(), $arah, $lintang, $bujur, $akurasi));
        } catch (Halt) {
            return;
        }

        $jam = AbsensiPegawai::jam($arah === CatatAbsenPegawai::MASUK ? $catatan->jam_masuk : $catatan->jam_pulang);
        Notification::make()->success()->title('Absen '.$arah.' tercatat pukul '.$jam.'.')->send();
    }
}
