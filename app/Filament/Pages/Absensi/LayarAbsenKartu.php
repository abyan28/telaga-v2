<?php

namespace App\Filament\Pages\Absensi;

use App\Actions\Absensi\CatatAbsenKartu;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Absensi\PerangkatAbsen;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Support\Absensi\KalimatSuara;
use App\Support\Absensi\PendaftaranKartu;
use App\Support\Absensi\RingkasanKehadiranHariIni;
use App\Support\Pengaturan;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Renderless;

/**
 * Layar Absen Kartu (alur 10, spec 13.3): halaman HP absensi yang membaca kartu NFC pegawai lewat Web NFC dan
 * menampilkan hasilnya. Hanya untuk akun perangkat absensi yang aktif (PerangkatAbsen::untukAkun); Admin tidak
 * otomatis boleh. Semua aturan absen di CatatAbsenKartu, halaman ini hanya meneruskan nomor kartu dan hasilnya.
 */
class LayarAbsenKartu extends Page
{
    protected static ?string $title = 'Layar Absen Kartu';

    protected static ?string $navigationLabel = 'Layar Absen Kartu';

    protected static ?string $slug = 'layar-absen-kartu';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-nfc';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.absensi.layar-absen-kartu';

    /**
     * Terbuka hanya untuk akun perangkat absensi yang aktif dan memegang izin layar kartu.
     */
    public static function canAccess(): bool
    {
        return PerangkatAbsen::untukAkun(self::akun()) !== null;
    }

    /**
     * Layar penuh tanpa judul halaman dan jalur remah roti.
     */
    public function getHeading(): string
    {
        return '';
    }

    /**
     * Tanpa judul di tab selain nama halaman.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        return [];
    }

    /**
     * Data awal untuk komponen layar.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $pembaca = app(Pengaturan::class);

        return [
            'namaSekolah' => $pembaca->namaSekolah() ?: $pembaca->namaAplikasi(),
            'konfigurasi' => [
                'waktuServer' => now()->getTimestampMs(),
                'lamaProfil' => (int) $pembaca->ambil(KunciPengaturan::LamaProfilTap),
                'ringkasan' => app(RingkasanKehadiranHariIni::class)->handle(),
            ],
            'perangkat' => PerangkatAbsen::untukAkun(self::akun()),
        ];
    }

    /**
     * Satu tap kartu: nomor seri dari peramban dikirim ke CatatAbsenKartu. Penolakan tampil di layar, bukan sebagai galat.
     *
     * @return array<string, mixed>
     */
    #[Renderless]
    public function catatKartu(string $nomor): array
    {
        try {
            $hasil = app(CatatAbsenKartu::class)->handle(self::akunWajib(), $nomor)->toArray();
        } catch (AuthorizationException) {
            return ['hasil' => 'ditolak', 'alasan' => null, 'pesan' => 'Perangkat ini tidak aktif. Hubungi Admin.', 'suara' => 'Maaf, perangkat ini tidak aktif.', 'lencana' => [], 'adaFoto' => false];
        }

        $hasil['fotoUrl'] = $hasil['adaFoto'] && $hasil['pegawaiId'] !== null
            ? URL::temporarySignedRoute('absen-kartu.foto', now()->addSeconds(60), ['pegawai' => $hasil['pegawaiId']])
            : null;

        return $hasil;
    }

    /**
     * Denyut perangkat (layar masih terbuka) dan permintaan pendaftaran kartu yang sedang menunggu, dipanggil tiap 4 detik.
     *
     * @return array<string, mixed>
     */
    #[Renderless]
    public function status(): array
    {
        $perangkat = PerangkatAbsen::untukAkun(self::akun());
        abort_if($perangkat === null, 403);

        $pendaftaran = app(PendaftaranKartu::class);
        $pendaftaran->denyut($perangkat);
        $permintaan = $pendaftaran->aktifUntuk($perangkat);
        $pegawai = $permintaan === null ? null : Pegawai::query()->find($permintaan['pegawai_id']);

        return [
            'waktu' => now()->getTimestampMs(),
            'lamaProfil' => (int) app(Pengaturan::class)->ambil(KunciPengaturan::LamaProfilTap),
            'pendaftaran' => $pegawai === null ? null : [
                'token' => $permintaan['token'],
                'nama' => KalimatSuara::sebut($pegawai),
                'sisa' => max($permintaan['sampai'] - now()->getTimestamp(), 0),
                'suara' => KalimatSuara::mulaiPendaftaran($pegawai),
            ],
        ];
    }

    /**
     * Ringkasan "x dari y pegawai sudah Masuk".
     *
     * @return array{sudah: int, dari: int}
     */
    #[Renderless]
    public function ringkasan(): array
    {
        abort_if(PerangkatAbsen::untukAkun(self::akun()) === null, 403);

        return app(RingkasanKehadiranHariIni::class)->handle();
    }

    /**
     * Akun yang sedang masuk, atau null.
     */
    private static function akun(): ?Akun
    {
        $akun = Auth::user();

        return $akun instanceof Akun ? $akun : null;
    }

    /**
     * Akun yang sedang masuk; 403 bila tidak ada.
     */
    private static function akunWajib(): Akun
    {
        $akun = self::akun();
        abort_if($akun === null, 403);

        return $akun;
    }
}
